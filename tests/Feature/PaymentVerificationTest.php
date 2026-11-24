<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_verify_payment_awaiting_verification(): void
    {
        $payment = Payment::factory()->create(['status' => 'menunggu_verifikasi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.payments.verify', $payment), ['decision' => 'lunas'])
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('lunas', $payment->status);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
    }

    public function test_payment_outside_awaiting_verification_cannot_be_verified(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['belum_bayar', 'ditolak', 'lunas'] as $status) {
            $payment = Payment::factory()->create(['status' => $status]);

            $this->actingAs($admin)
                ->patch(route('admin.payments.verify', $payment), ['decision' => 'lunas'])
                ->assertSessionHas('error');

            $this->assertSame($status, $payment->fresh()->status);
        }
    }

    public function test_double_verification_is_rejected(): void
    {
        $payment = Payment::factory()->create(['status' => 'menunggu_verifikasi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.payments.verify', $payment), ['decision' => 'lunas']);
        $verifiedAt = $payment->fresh()->verified_at;

        $this->actingAs($admin)
            ->patch(route('admin.payments.verify', $payment), ['decision' => 'ditolak'])
            ->assertSessionHas('error');

        $this->assertSame('lunas', $payment->fresh()->status);
        $this->assertEquals($verifiedAt, $payment->fresh()->verified_at);
    }

    public function test_payment_belongs_to_active_tenancy(): void
    {
        $payment = Payment::factory()->create();

        $this->assertInstanceOf(Tenancy::class, $payment->tenancy);
        $this->assertSame($payment->tenancy->user_id, $payment->user_id);
    }
}
