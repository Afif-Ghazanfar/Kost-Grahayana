<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        if (! $request->user()->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh pengelola. Hubungi admin jika memerlukan akses kembali.'])
                ->onlyInput('email');
        }

        if (! $request->user()->hasVerifiedEmailOtp()) {
            $user = $request->user();
            if (! $user->email_otp_expires_at || $user->email_otp_expires_at->isPast()) {
                app(EmailVerificationOtpController::class)->issueAndSendOtp($user);
            }

            return redirect()->route('verification.otp.notice')
                ->with('success', 'Silakan masukkan kode OTP 6 angka yang dikirim ke '.$user->email.' untuk menyelesaikan aktivasi akun.');
        }

        return redirect()->intended($this->homeFor($request->user()))
            ->with('success', 'Selamat datang, '.$request->user()->name.'.');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user = User::create($data + [
            'role' => User::ROLE_TAMU,
            'email_verified_at' => null,
        ]);

        Auth::login($user);

        $sent = app(EmailVerificationOtpController::class)->issueAndSendOtp($user);

        return redirect()->route('verification.otp.notice')->with(
            $sent ? 'success' : 'error',
            $sent
                ? 'Akun dibuat. Masukkan kode OTP 6 angka yang baru dikirim ke '.$user->email.'.'
                : 'Akun dibuat, tetapi pengiriman kode OTP ke '.$user->email.' gagal. Periksa atau perbaiki alamat email Anda di bawah ini.'
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah keluar.');
    }

    private function homeFor(?User $user): string
    {
        return match ($user?->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_PENGHUNI => route('tenant.dashboard'),
            default => route('rooms.index'),
        };
    }
}
