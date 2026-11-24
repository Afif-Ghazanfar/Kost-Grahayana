@extends('layouts.public')

@section('title', 'Daftar Akun')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">Registrasi Akun</span>
        <h1>Buat akun calon penyewa</h1>
        <p class="muted">Akun diperlukan untuk mengajukan reservasi dan memantau statusnya.</p>

        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="field">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="field">
                <label for="phone">Nomor WhatsApp</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required>
            </div>
            <button class="btn btn-primary btn-block btn-lg" type="submit">Daftar</button>
        </form>

        <p class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
    </div>
</section>
@endsection
