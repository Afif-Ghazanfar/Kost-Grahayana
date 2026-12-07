<?php

namespace Tests\Feature;

use App\Mail\EmailOtpVerificationMail;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailOtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_sends_otp_email_and_redirects_to_verification_page(): void
    {
        Mail::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Calon Penghuni Baru',
            'email' => 'calon.baru@gmail.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('verification.otp.notice'));

        $user = User::where('email', 'calon.baru@gmail.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->email_otp_code);
        $this->assertNotNull($user->email_otp_expires_at);

        Mail::assertSent(EmailOtpVerificationMail::class, function (EmailOtpVerificationMail $mail) {
            return $mail->hasTo('calon.baru@gmail.com') && preg_match('/^\d{6}$/', $mail->otpCode) === 1;
        });
    }

    public function test_unverified_user_cannot_create_reservation_until_otp_is_verified(): void
    {
        Mail::fake();

        $room = Room::factory()->create();
        $capturedOtp = null;

        $this->post(route('register.store'), [
            'name' => 'Raka Pratama',
            'email' => 'raka.pratama@gmail.com',
            'phone' => '081234567891',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.otp.notice'));

        Mail::assertSent(EmailOtpVerificationMail::class, function (EmailOtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return true;
        });

        $this->get(route('reservations.create', $room))
            ->assertRedirect(route('verification.otp.notice'));

        $this->post(route('reservations.store'), [
            'room_id' => $room->id,
            'name' => 'Raka Pratama',
            'phone' => '081234567891',
            'start_date' => now()->addDays(2)->toDateString(),
            'duration_months' => 3,
        ])->assertRedirect(route('verification.otp.notice'));

        $this->assertDatabaseCount('reservations', 0);

        $this->post(route('verification.otp.verify'), ['otp' => $capturedOtp])
            ->assertRedirect(route('reservations.create', $room))
            ->assertSessionHas('success');

        $this->assertNotNull(User::where('email', 'raka.pratama@gmail.com')->firstOrFail()->email_verified_at);

        $this->post(route('reservations.store'), [
            'room_id' => $room->id,
            'name' => 'Raka Pratama',
            'phone' => '081234567891',
            'start_date' => now()->addDays(2)->toDateString(),
            'duration_months' => 3,
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_user_who_mistyped_email_can_update_email_and_receive_new_otp(): void
    {
        Mail::fake();

        $user = User::factory()->tamu()->unverified()->create([
            'email' => 'salahketik@gmial.com',
        ]);

        $newOtp = null;

        $this->actingAs($user)
            ->patch(route('verification.otp.email'), [
                'email' => 'benar.asli@gmail.com',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('benar.asli@gmail.com', $user->email);
        $this->assertNull($user->email_verified_at);

        Mail::assertSent(EmailOtpVerificationMail::class, function (EmailOtpVerificationMail $mail) use (&$newOtp) {
            $newOtp = $mail->otpCode;

            return $mail->hasTo('benar.asli@gmail.com');
        });

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['otp' => $newOtp])
            ->assertRedirect(route('rooms.index'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_otp_increments_attempts_and_locks_code_after_five_failures(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'name' => 'Dina Sari',
            'email' => 'dina.sari@gmail.com',
            'phone' => '081234567892',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $user = User::where('email', 'dina.sari@gmail.com')->firstOrFail();

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('verification.otp.verify'), ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }

        $user->refresh();
        $this->assertNull($user->email_otp_code);
        $this->assertSame(5, $user->email_otp_attempts);
        $this->assertNull($user->email_verified_at);

        // Cooldown 60 detik sebelum kirim ulang
        $this->post(route('verification.otp.resend'))
            ->assertSessionHas('error');

        $this->travel(61)->seconds();

        $this->post(route('verification.otp.resend'))
            ->assertSessionHas('success');

        $this->assertNotNull($user->fresh()->email_otp_code);
    }
}
