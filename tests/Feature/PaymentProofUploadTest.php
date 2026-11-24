<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PaymentProofUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_upload_valid_proof(): void
    {
        $payment = Payment::factory()->create(['status' => 'belum_bayar']);
        $tenant = $payment->user;

        $this->actingAs($tenant)
            ->post(route('tenant.payments.proof', $payment), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('menunggu_verifikasi', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->proof);
        $this->assertFileExists(public_path('uploads/'.$payment->proof));

        @unlink(public_path('uploads/'.$payment->proof));
    }

    public function test_proof_cannot_be_uploaded_for_paid_invoice(): void
    {
        $payment = Payment::factory()->create(['status' => 'lunas', 'proof' => 'bukti/lama.pdf']);

        $this->actingAs($payment->user)
            ->post(route('tenant.payments.proof', $payment), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHas('error');

        $payment->refresh();
        $this->assertSame('lunas', $payment->status);
        $this->assertSame('bukti/lama.pdf', $payment->proof);
    }

    public function test_proof_cannot_replace_one_awaiting_verification(): void
    {
        $payment = Payment::factory()->create([
            'status' => 'menunggu_verifikasi',
            'proof' => 'bukti/lama.pdf',
        ]);

        $this->actingAs($payment->user)
            ->post(route('tenant.payments.proof', $payment), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHas('error');

        $this->assertSame('bukti/lama.pdf', $payment->fresh()->proof);
    }

    public function test_tenant_cannot_upload_proof_for_another_tenant(): void
    {
        $payment = Payment::factory()->create(['status' => 'belum_bayar']);
        $other = User::factory()->penghuni()->create();

        $this->actingAs($other)
            ->post(route('tenant.payments.proof', $payment), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertSame('belum_bayar', $payment->fresh()->status);
    }
}
