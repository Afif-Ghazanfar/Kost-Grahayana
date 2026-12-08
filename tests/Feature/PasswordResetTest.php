<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_forgot_password_link_and_pages_render(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Kirim Kode OTP Reset');

        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('Simpan Kata Sandi Baru');
    }

    public function test_user_can_request_and_complete_password_reset_with_valid_otp(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'penghuni@example.test',
            'password' => 'password-lama',
            'email_verified_at' => now(),
        ]);

        $capturedOtp = null;

        $this->post(route('password.email'), ['email' => 'penghuni@example.test'])
            ->assertRedirect(route('password.reset', ['email' => 'penghuni@example.test']));

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('penghuni@example.test') && preg_match('/^\d{6}$/', $mail->otpCode) === 1;
        });

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'penghuni@example.test']);

        $this->post(route('password.update'), [
            'email' => 'penghuni@example.test',
            'otp' => $capturedOtp,
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'penghuni@example.test']);
        $this->assertTrue(Hash::check('password-baru123', $user->fresh()->password));
    }

    public function test_wrong_otp_or_expired_otp_cannot_reset_password(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'penghuni@example.test',
            'password' => 'password-lama',
        ]);

        $this->post(route('password.email'), ['email' => 'penghuni@example.test']);

        $this->post(route('password.update'), [
            'email' => 'penghuni@example.test',
            'otp' => '000000',
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ])->assertSessionHasErrors('otp');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));

        DB::table('password_reset_tokens')
            ->where('email', 'penghuni@example.test')
            ->update([
                'token' => Hash::make('123456'),
                'created_at' => now()->subMinutes(15),
            ]);

        $this->post(route('password.update'), [
            'email' => 'penghuni@example.test',
            'otp' => '123456',
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ])->assertSessionHasErrors('otp');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_resend_reset_otp_respects_60_second_cooldown(): void
    {
        Mail::fake();

        User::factory()->create(['email' => 'penghuni@example.test']);

        $this->post(route('password.email'), ['email' => 'penghuni@example.test'])
            ->assertSessionHas('success');

        $this->post(route('password.email'), ['email' => 'penghuni@example.test'])
            ->assertSessionHas('error');

        Mail::assertSentTimes(PasswordResetOtpMail::class, 1);
    }
}
