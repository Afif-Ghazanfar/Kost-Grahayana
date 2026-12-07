@extends('layouts.public')

@section('title', 'Verifikasi Email')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">Verifikasi Email</span>
        <h1>Masukkan kode OTP</h1>
        <p class="muted">
            Kami telah mengirim kode OTP 6 angka ke <strong>{{ $user->email }}</strong>.
            Kode berlaku selama 10 menit. Bila belum terlihat, periksa folder Spam atau gulir ke pesan paling baru di Gmail.
        </p>

        <form method="POST" action="{{ route('verification.otp.verify') }}">
            @csrf
            <div class="field">
                <label for="otp">Kode OTP (6 angka)</label>
                <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}"
                       maxlength="6" autocomplete="one-time-code" placeholder="Contoh: 482910" required autofocus>
                @error('otp')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-gold btn-block btn-lg" type="submit">Verifikasi Email</button>
        </form>

        <form method="POST" action="{{ route('verification.otp.resend') }}" style="margin-top:10px">
            @csrf
            <button class="btn btn-outline btn-block" type="submit">
                Kirim Ulang Kode OTP{{ $cooldownSeconds > 0 ? ' (Tunggu '.$cooldownSeconds.' dtk)' : '' }}
            </button>
        </form>

        <div class="side-block" style="margin-top:22px">
            <h2 style="font-size:17px; margin-bottom:6px">Salah ketik alamat email?</h2>
            <p class="muted" style="font-size:13.5px; margin-bottom:12px">
                Ubah alamat email Anda di bawah ini agar kode OTP baru dan pengingat masa sewa terkirim ke Gmail yang benar.
            </p>
            <form method="POST" action="{{ route('verification.otp.email') }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="new-email">Alamat email yang benar</label>
                    <input type="email" id="new-email" name="email" value="{{ old('email', $user->email) }}" required>
                    @error('email')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
                <button class="btn btn-primary btn-block" type="submit">Simpan Email &amp; Kirim OTP Baru</button>
            </form>
        </div>
    </div>
</section>
@endsection
