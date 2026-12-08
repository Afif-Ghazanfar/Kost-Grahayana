<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function showForgotForm(Request $request)
    {
        return view('auth.forgot-password', [
            'prefillEmail' => old('email', (string) $request->query('email', '')),
        ]);
    }

    public function sendResetOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:120'],
        ], [
            'email.required' => 'Masukkan alamat email yang terdaftar.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = $data['email'];
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withErrors(['email' => 'Alamat email tersebut belum terdaftar di sistem.'])
                ->onlyInput('email');
        }

        $existing = DB::table('password_reset_tokens')->where('email', $email)->first();
        if ($existing && $existing->created_at) {
            $sentAt = Carbon::parse($existing->created_at);
            if ($sentAt->gt(now()->subSeconds(60))) {
                $wait = max(1, 60 - (int) abs(now()->diffInSeconds($sentAt)));

                return redirect()->route('password.reset', ['email' => $email])
                    ->with('error', 'Tunggu '.$wait.' detik lagi sebelum meminta kode OTP reset baru.');
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        RateLimiter::clear($this->throttleKey($email));

        try {
            Mail::to($user->email)->send(new PasswordResetOtpMail($user, $code, 10));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP reset kata sandi', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('password.reset', ['email' => $email])
                ->with('error', 'Gagal mengirim email kode OTP ke '.$user->email.'. Coba kirim ulang sesaat lagi.');
        }

        return redirect()->route('password.reset', ['email' => $email])
            ->with('success', 'Kode OTP reset kata sandi 6 angka telah dikirim ke '.$user->email.'.');
    }

    public function showResetForm(Request $request)
    {
        $email = strtolower(trim((string) old('email', $request->query('email', ''))));
        $cooldownSeconds = 0;

        if ($email !== '') {
            $existing = DB::table('password_reset_tokens')->where('email', $email)->first();
            if ($existing && $existing->created_at) {
                $sentAt = Carbon::parse($existing->created_at);
                if ($sentAt->gt(now()->subSeconds(60))) {
                    $cooldownSeconds = max(0, 60 - (int) abs(now()->diffInSeconds($sentAt)));
                }
            }
        }

        return view('auth.reset-password', [
            'email' => $email,
            'cooldownSeconds' => $cooldownSeconds,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:120'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'email.required' => 'Masukkan alamat email akun Anda.',
            'email.email' => 'Format alamat email tidak valid.',
            'otp.required' => 'Masukkan kode OTP 6 angka dari email Anda.',
            'otp.digits' => 'Kode OTP harus terdiri dari tepat 6 angka.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = $data['email'];
        $throttleKey = $this->throttleKey($email);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'otp' => 'Terlalu banyak percobaan OTP salah. Tunggu '.$seconds.' detik atau minta kode OTP baru.',
                ]);
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! $record->created_at || Carbon::parse($record->created_at)->lt(now()->subMinutes(10))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'otp' => 'Kode OTP sudah kedaluwarsa atau belum diminta. Silakan kirim ulang kode OTP.',
                ]);
        }

        if (! Hash::check($data['otp'], $record->token)) {
            RateLimiter::hit($throttleKey, 600);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'otp' => 'Kode OTP tidak sesuai. Periksa kembali email Anda.',
                ]);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun dengan email tersebut tidak ditemukan.']);
        }

        $updates = ['password' => $data['password']];
        if (! $user->email_verified_at) {
            $updates['email_verified_at'] = now();
        }
        $user->update($updates);

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        RateLimiter::clear($throttleKey);

        return redirect()->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    private function throttleKey(string $email): string
    {
        return 'password-reset-otp:'.strtolower($email);
    }
}
