@extends('layouts.public')

@section('title', 'Masuk')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">Area Akun</span>
        <h1>Masuk ke akun Anda</h1>
        <p class="muted">Gunakan email dan kata sandi yang terdaftar sebagai calon penyewa, penghuni, atau pengelola.</p>

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                <label class="checkbox" style="margin-bottom:0;">
                    <input type="checkbox" name="remember" value="1"> Ingat saya
                </label>
                <a class="link-gold" style="font-size:13.5px;" href="{{ route('password.request', old('email') ? ['email' => old('email')] : []) }}">
                    Lupa kata sandi?
                </a>
            </div>
            <button class="btn btn-primary btn-block btn-lg" type="submit">Masuk</button>
        </form>

        <p class="auth-alt">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai calon penyewa</a></p>
    </div>
</section>
@endsection
