<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Services\DokuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DokuPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.doku.base_url' => 'https://api.doku.com',
            'services.doku.client_id' => 'BRN-0292-1796409318020',
            'services.doku.secret_key' => 'SK-TEST-SECRET-KEY-12345',
            'services.doku.due_minutes' => 60,
        ]);
    }

    public function test_tenant_can_create_doku_checkout_and_redirect_to_payment_url(): void
    {
        Http::fake([
            'https://api.doku.com/checkout/v1/payment' => Http::response([
                'message' => ['SUCCESS'],
                'response' => [
                    'order' => [
                        'amount' => '1600000',
                        'invoice_number' => 'KOS-1-2026120611300099',
                    ],
                    'payment' => [
                        'token_id' => 'TOK-123',
                        'url' => 'https://checkout.doku.com/link/TOK-123',
                        'expired_date' => now()->addHour()->setTimezone('Asia/Jakarta')->format('YmdHis'),
                    ],
                ],
            ], 200),
        ]);

        $payment = Payment::factory()->create([
            'amount' => 1600000,
            'status' => 'belum_bayar',
        ]);

        $response = $this->actingAs($payment->user)
            ->post(route('tenant.payments.doku.checkout', $payment));

        $response->assertRedirect('https://checkout.doku.com/link/TOK-123');

        Http::assertSent(function (ClientRequest $request) use ($payment): bool {
            $this->assertSame('https://api.doku.com/checkout/v1/payment', $request->url());
            $this->assertTrue($request->hasHeader('Client-Id', 'BRN-0292-1796409318020'));
            $this->assertStringStartsWith('HMACSHA256=', $request->header('Signature')[0] ?? '');

            $data = json_decode($request->body(), true);
            $this->assertSame(1600000, $data['order']['amount']);
            $this->assertStringStartsWith('KOS-'.$payment->id.'-', $data['order']['invoice_number']);

            return true;
        });

        $payment->refresh();
        $this->assertNotNull($payment->gateway_invoice);
        $this->assertSame('https://checkout.doku.com/link/TOK-123', $payment->gateway_url);
        $this->assertNotNull($payment->gateway_expired_at);
    }

    public function test_other_tenant_cannot_initiate_checkout_for_someone_elses_invoice(): void
    {
        $payment = Payment::factory()->create(['status' => 'belum_bayar']);
        $otherTenant = User::factory()->penghuni()->create();

        $this->actingAs($otherTenant)
            ->post(route('tenant.payments.doku.checkout', $payment))
            ->assertForbidden();
    }

    public function test_valid_doku_webhook_notification_marks_payment_paid_without_csrf(): void
    {
        $payment = Payment::factory()->create([
            'amount' => 1600000,
            'status' => 'belum_bayar',
        ]);

        $invoice = 'KOS-'.$payment->id.'-2026120611400011';
        $payment->update(['gateway_invoice' => $invoice]);

        $payload = json_encode([
            'order' => [
                'invoice_number' => $invoice,
                'amount' => 1600000,
                'currency' => 'IDR',
            ],
            'transaction' => [
                'status' => 'SUCCESS',
                'date' => '2026-12-06T04:40:00Z',
            ],
            'channel' => [
                'id' => 'QRIS',
            ],
        ], JSON_UNESCAPED_SLASHES);

        $requestId = 'req-webhook-001';
        $timestamp = '2026-12-06T04:40:01Z';
        $doku = app(DokuService::class);
        $signature = $doku->generatePostSignature($requestId, $timestamp, '/api/doku/notification', $payload);

        $response = $this->call(
            method: 'POST',
            uri: '/api/doku/notification',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_CLIENT_ID' => 'BRN-0292-1796409318020',
                'HTTP_REQUEST_ID' => $requestId,
                'HTTP_REQUEST_TIMESTAMP' => $timestamp,
                'HTTP_SIGNATURE' => $signature,
            ],
            content: $payload,
        );

        $response->assertOk()->assertJson(['status' => 'ok']);

        $payment->refresh();
        $this->assertSame('lunas', $payment->status);
        $this->assertSame('doku_qris', $payment->method);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->verified_at);
        $this->assertStringContainsString('DOKU', (string) $payment->admin_note);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $payment = Payment::factory()->create([
            'amount' => 1600000,
            'status' => 'belum_bayar',
        ]);

        $payload = json_encode([
            'order' => [
                'invoice_number' => 'KOS-'.$payment->id.'-2026120611400011',
                'amount' => 1600000,
            ],
            'transaction' => [
                'status' => 'SUCCESS',
            ],
        ]);

        $this->call(
            method: 'POST',
            uri: '/api/doku/notification',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_CLIENT_ID' => 'BRN-0292-1796409318020',
                'HTTP_REQUEST_ID' => 'req-invalid',
                'HTTP_REQUEST_TIMESTAMP' => '2026-12-06T04:40:01Z',
                'HTTP_SIGNATURE' => 'HMACSHA256=invalid-forged-signature',
            ],
            content: $payload,
        )->assertStatus(401);

        $this->assertSame('belum_bayar', $payment->fresh()->status);
    }

    public function test_finish_callback_syncs_status_and_blocks_cross_invoice_spoofing(): void
    {
        $payment = Payment::factory()->create([
            'amount' => 1600000,
            'status' => 'belum_bayar',
        ]);
        $otherPayment = Payment::factory()->create([
            'amount' => 1600000,
            'status' => 'lunas',
        ]);

        $validInvoice = 'KOS-'.$payment->id.'-2026120611450022';
        $foreignInvoice = 'KOS-'.$otherPayment->id.'-2026120611450033';

        Http::fake([
            'https://api.doku.com/orders/v1/status/*' => Http::response([
                'order' => [
                    'invoice_number' => $validInvoice,
                    'amount' => 1600000,
                ],
                'transaction' => [
                    'status' => 'SUCCESS',
                ],
                'channel' => [
                    'id' => 'VIRTUAL_ACCOUNT_BRI',
                ],
            ], 200),
        ]);

        // Upaya memakai invoice milik tagihan lain harus diabaikan
        $this->actingAs($payment->user)
            ->get(route('tenant.payments.doku.finish', [
                'payment' => $payment->id,
                'invoice' => $foreignInvoice,
            ]));

        $this->assertSame('belum_bayar', $payment->fresh()->status);

        // Callback dengan invoice sah milik tagihan tersebut berhasil melunasi
        $this->actingAs($payment->user)
            ->get(route('tenant.payments.doku.finish', [
                'payment' => $payment->id,
                'invoice' => $validInvoice,
            ]))
            ->assertRedirect(route('tenant.payments'));

        $this->assertSame('lunas', $payment->fresh()->status);
    }
}
