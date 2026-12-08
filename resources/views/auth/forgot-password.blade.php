@extends('layouts.public')

@section('title', 'Lupa Kata Sandi')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">Reset Kata Sandi</span>
        <h1>Lupa kata sandi?</h1>
        <p class="muted">
            Masukkan alamat email yang terdaftar pada akun Kos Grahayana Anda. Kami akan mengirimkan kode OTP 6 angka untuk membuat kata sandi baru.
        </p>

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Email terdaftar</label>
                <input type="email" id="email" name="email" value="{{ $prefillEmail }}" required autofocus>
                @error('email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-gold btn-block btn-lg" type="submit">Kirim Kode OTP Reset</button>
        </form>

        <p class="auth-alt">
            Sudah ingat kata sandi? <a href="{{ route('login') }}">Kembali ke halaman Masuk</a>
        </p>
    </div>
</section>
@endsection
