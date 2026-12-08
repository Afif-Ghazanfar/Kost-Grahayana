@extends('layouts.public')

@section('title', 'Buat Kata Sandi Baru')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">Reset Kata Sandi</span>
        <h1>Buat kata sandi baru</h1>
        <p class="muted">
            Masukkan kode OTP 6 angka yang dikirim ke email Anda{{ $email ? ' ('.$email.')' : '' }}, lalu tentukan kata sandi baru. Kode berlaku 10 menit.
        </p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <div class="field">
                <label for="email">Email akun</label>
                <input type="email" id="email" name="email" value="{{ $email }}" required>
                @error('email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="otp">Kode OTP (6 angka)</label>
                <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}"
                       maxlength="6" autocomplete="one-time-code" placeholder="Contoh: 482910" required autofocus>
                @error('otp')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi baru</label>
                <input type="password" id="password" name="password" minlength="6" required>
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" required>
            </div>
            <button class="btn btn-gold btn-block btn-lg" type="submit">Simpan Kata Sandi Baru</button>
        </form>

        @if ($email)
            <form method="POST" action="{{ route('password.email') }}" style="margin-top:10px">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <button class="btn btn-outline btn-block" type="submit">
                    Kirim Ulang Kode OTP{{ $cooldownSeconds > 0 ? ' (Tunggu '.$cooldownSeconds.' dtk)' : '' }}
                </button>
            </form>
        @endif

        <p class="auth-alt">
            <a href="{{ route('password.request', $email ? ['email' => $email] : []) }}">Ganti email</a>
            &middot;
            <a href="{{ route('login') }}">Kembali ke Masuk</a>
        </p>
    </div>
</section>
@endsection
