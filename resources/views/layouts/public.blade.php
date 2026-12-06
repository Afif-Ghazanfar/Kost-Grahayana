<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <script>document.documentElement.classList.add('js');</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('kos.name') }}@hasSection('title') | @yield('title')@endif</title>
    @php
        $cssVer = substr(@md5_file(public_path('css/app.css')) ?: '1', 0, 10);
        $jsVer = substr(@md5_file(public_path('js/app.js')) ?: '1', 0, 10);
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssVer }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="256x256" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

</head>
<body class="public">

<div class="util-bar">
    <div class="util-bar-inner container">
        <span class="util-left">{{ config('kos.address') }}</span>
        <span class="util-right">
            <a href="{{ config('kos.maps') }}" target="_blank" rel="noopener">Lihat lokasi</a>
            <a href="https://wa.me/{{ config('kos.whatsapp') }}" target="_blank" rel="noopener">
                WhatsApp {{ config('kos.whatsapp_display') }}
            </a>
        </span>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}">
            <img class="brand-mark-img" src="{{ asset('images/logo-mark.png') }}" alt="Kos Grahayana" width="46" height="46">
            <span class="brand-text">
                <strong>KOS</strong>
                <em>GRAHAYANA</em>
            </span>
        </a>
        <nav class="site-nav">
            <a href="{{ route('rooms.index') }}" class="{{ request()->routeIs('rooms.*') ? 'active' : '' }}">Kamar</a>
            <a href="{{ route('home') }}#fasilitas">Fasilitas</a>
            <a href="{{ route('home') }}#lokasi">Lokasi</a>
            <a href="{{ route('home') }}#cara-sewa">Cara Sewa</a>
            <a href="{{ route('reservations.track') }}" class="{{ request()->routeIs('reservations.track*') ? 'active' : '' }}">Lacak Reservasi</a>
        </nav>
        <div class="header-actions">
            @auth
                @if (auth()->user()->isAdmin())
                    <a class="btn btn-soft" href="{{ route('admin.dashboard') }}">Panel Admin</a>
                @elseif (auth()->user()->isPenghuni())
                    <a class="btn btn-soft" href="{{ route('tenant.dashboard') }}">Area Penghuni</a>
                @else
                    <a class="btn btn-soft" href="{{ route('reservations.index') }}">Reservasi Saya</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-outline" type="submit">Keluar</button>
                </form>
            @else
                <a class="btn btn-outline" href="{{ route('login') }}">Masuk</a>
                <a class="btn btn-soft" href="{{ route('register') }}">Daftar</a>
                <a class="btn btn-gold" href="{{ route('rooms.index') }}">Pilih Kamar</a>
            @endauth
        </div>
        <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-menu">
            <span class="nav-toggle-bars" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </span>
            <span class="nav-toggle-label">Menu</span>
        </button>
    </div>

    <div class="mobile-menu" id="mobile-menu" hidden>
        <div class="container">
            <nav class="mobile-menu-nav" aria-label="Menu navigasi seluler">
                <a href="{{ route('rooms.index') }}" class="{{ request()->routeIs('rooms.*') ? 'active' : '' }}">Kamar</a>
                <a href="{{ route('home') }}#fasilitas">Fasilitas</a>
                <a href="{{ route('home') }}#lokasi">Lokasi</a>
                <a href="{{ route('home') }}#cara-sewa">Cara Sewa</a>
                <a href="{{ route('reservations.track') }}" class="{{ request()->routeIs('reservations.track*') ? 'active' : '' }}">Lacak Reservasi</a>
            </nav>
            <div class="mobile-menu-actions">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a class="btn btn-soft btn-block" href="{{ route('admin.dashboard') }}">Panel Admin</a>
                    @elseif (auth()->user()->isPenghuni())
                        <a class="btn btn-soft btn-block" href="{{ route('tenant.dashboard') }}">Area Penghuni</a>
                    @else
                        <a class="btn btn-soft btn-block" href="{{ route('reservations.index') }}">Reservasi Saya</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline btn-block" type="submit">Keluar</button>
                    </form>
                @else
                    <a class="btn btn-outline btn-block" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-soft btn-block" href="{{ route('register') }}">Daftar</a>
                    <a class="btn btn-gold btn-block" href="{{ route('rooms.index') }}">Pilih Kamar</a>
                @endauth
            </div>
        </div>
    </div>
</header>

<main>
    @include('partials.flash')
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-cols">
        <div>
            <img class="footer-logo" src="{{ asset('images/logo-grahayana.png') }}" alt="Kos Grahayana" width="196" height="116">
            <p>{{ config('kos.tagline') }}</p>
            <p class="muted">{{ config('kos.address') }}</p>
            <p class="muted">Dua tipe kamar: Kamar Mandi Luar dan Kamar Mandi Dalam.</p>
        </div>
        <div>
            <h2 class="footer-heading">Kamar</h2>
            <a href="{{ route('rooms.index') }}">Semua kamar</a>
            <a href="{{ route('rooms.index', ['type' => 'Kamar Mandi Luar']) }}">Kamar Mandi Luar</a>
            <a href="{{ route('rooms.index', ['type' => 'Kamar Mandi Dalam']) }}">Kamar Mandi Dalam</a>
            <a href="{{ route('rooms.index', ['status' => 'tersedia']) }}">Yang masih tersedia</a>
        </div>
        <div>
            <h2 class="footer-heading">Penghuni</h2>
            <a href="{{ route('login') }}">Masuk area penghuni</a>
            <a href="{{ route('reservations.track') }}">Lacak reservasi</a>
            <a href="{{ route('register') }}">Daftar akun calon penyewa</a>
        </div>
        <div>
            <h2 class="footer-heading">Kontak Pengelola</h2>
            <a href="https://wa.me/{{ config('kos.whatsapp') }}" target="_blank" rel="noopener">WhatsApp {{ config('kos.whatsapp_display') }}</a>
            <a href="mailto:{{ config('kos.email') }}">{{ config('kos.email') }}</a>
            <p class="muted">Kunjungan kamar dengan janji lewat WhatsApp, setiap hari 08.00–20.00.</p>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; {{ date('Y') }} {{ config('kos.name') }} &middot; Sistem Informasi Manajemen Kos</span>
    </div>
</footer>
    <script src="{{ asset('js/app.js') }}?v={{ $jsVer }}" defer></script>
</body>
</html>
