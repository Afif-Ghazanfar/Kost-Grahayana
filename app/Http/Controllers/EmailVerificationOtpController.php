<?php

namespace App\Http\Controllers;

use App\Mail\EmailOtpVerificationMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class EmailVerificationOtpController extends Controller
{
    public function issueAndSendOtp(User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        if (User::hasOtpColumns()) {
            $user->update([
                'email_otp_code' => Hash::make($code),
                'email_otp_expires_at' => now()->addMinutes(10),
                'email_otp_attempts' => 0,
                'email_otp_sent_at' => now(),
            ]);
        }

        try {
            Mail::to($user->email)->send(new EmailOtpVerificationMail($user, $code, 10));

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP verifikasi', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function show(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmailOtp()) {
            return redirect()->intended($this->homeFor($user));
        }

        $cooldownSeconds = ($user->email_otp_sent_at && $user->email_otp_sent_at->gt(now()->subSeconds(60)))
            ? max(0, 60 - (int) abs(now()->diffInSeconds($user->email_otp_sent_at)))
            : 0;

        return view('auth.verify-otp', [
            'user' => $user,
            'cooldownSeconds' => $cooldownSeconds,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmailOtp()) {
            return redirect()->intended($this->homeFor($user));
        }

        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Masukkan kode OTP 6 angka dari email Anda.',
            'otp.digits' => 'Kode OTP harus terdiri dari tepat 6 angka.',
        ]);

        if (! $user->email_otp_code || ! $user->email_otp_expires_at || $user->email_otp_expires_at->isPast()) {
            return back()->withErrors([
                'otp' => 'Kode OTP sudah kedaluwarsa atau belum tersedia. Silakan klik Kirim Ulang Kode OTP.',
            ]);
        }

        if ($user->email_otp_attempts >= 5) {
            $user->update(['email_otp_code' => null]);

            return back()->withErrors([
                'otp' => 'Batas 5 percobaan salah sudah habis. Silakan klik Kirim Ulang Kode OTP untuk mendapat kode baru.',
            ]);
        }

        if (! Hash::check($data['otp'], $user->email_otp_code)) {
            $attempts = $user->email_otp_attempts + 1;
            $updates = ['email_otp_attempts' => $attempts];
            if ($attempts >= 5) {
                $updates['email_otp_code'] = null;
            }
            $user->update($updates);

            return back()->withErrors([
                'otp' => $attempts >= 5
                    ? 'Kode OTP salah 5 kali. Silakan minta kode OTP baru.'
                    : 'Kode OTP tidak sesuai. Sisa percobaan: '.(5 - $attempts).' kali.',
            ]);
        }

        $user->update([
            'email_verified_at' => now(),
            'email_otp_code' => null,
            'email_otp_expires_at' => null,
            'email_otp_attempts' => 0,
        ]);

        return redirect()->intended($this->homeFor($user))
            ->with('success', 'Alamat email berhasil diverifikasi. Sekarang Anda dapat mengajukan reservasi kamar.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmailOtp()) {
            return redirect()->intended($this->homeFor($user));
        }

        if ($user->email_otp_sent_at && $user->email_otp_sent_at->gt(now()->subSeconds(60))) {
            $wait = max(1, 60 - (int) abs(now()->diffInSeconds($user->email_otp_sent_at)));

            return back()->with('error', 'Tunggu '.$wait.' detik lagi sebelum meminta kode OTP baru.');
        }

        $sent = $this->issueAndSendOtp($user);

        return $sent
            ? back()->with('success', 'Kode OTP 6 angka baru telah dikirim ke '.$user->email.'.')
            : back()->with('error', 'Gagal mengirim email OTP ke '.$user->email.'. Pastikan alamat email benar atau coba sesaat lagi.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmailOtp()) {
            return redirect()->intended($this->homeFor($user));
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'email.required' => 'Masukkan alamat email yang benar.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah dipakai akun lain.',
        ]);

        $user->update([
            'email' => $data['email'],
            'email_verified_at' => null,
        ]);

        $sent = $this->issueAndSendOtp($user);

        return $sent
            ? back()->with('success', 'Alamat email berhasil diperbarui menjadi '.$user->email.' dan kode OTP baru telah dikirim.')
            : back()->with('error', 'Email diperbarui menjadi '.$user->email.', tetapi pengiriman OTP gagal. Silakan klik Kirim Ulang Kode OTP.');
    }

    private function homeFor(User $user): string
    {
        return match ($user->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_PENGHUNI => route('tenant.dashboard'),
            default => route('rooms.index'),
        };
    }
}
