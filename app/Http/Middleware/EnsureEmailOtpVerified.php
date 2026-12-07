<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasVerifiedEmailOtp()) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()
                ->route('verification.otp.notice')
                ->with('error', 'Verifikasi alamat email Anda terlebih dahulu menggunakan kode OTP 6 angka yang dikirim ke Gmail.');
        }

        return $next($request);
    }
}
