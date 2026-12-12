<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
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
<body class="panel">
@php
    // Aksen identitas: kamar penghuni ditampilkan pada chip pengguna.
    $panelTenancy = auth()->user()->isPenghuni() ? auth()->user()->activeTenancy() : null;
@endphp
<div class="panel-shell">
    <aside class="panel-side">
        <a class="brand brand-side" href="{{ route('home') }}">
            <img class="brand-mark-img" src="{{ asset('images/logo-mark.png') }}" alt="Kos Grahayana" width="46" height="46">
            <span class="brand-text">
                <strong>KOS</strong>
                <em>GRAHAYANA</em>
            </span>
        </a>

        <nav class="panel-nav">
            @if (auth()->user()->isAdmin())
                <span class="nav-group">Pengelolaan</span>
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.rooms.index') }}" class="{{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}">Data Kamar</a>
                <a href="{{ route('admin.reservations.index') }}" class="{{ request()->routeIs('admin.reservations.*') ? 'active' : '' }}">Validasi Reservasi</a>
                <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">Pembayaran &amp; Tagihan</a>
                <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">Laporan Periode</a>
                <span class="nav-group">Penghuni &amp; Akun</span>
                <a href="{{ route('admin.tenants.index') }}" class="{{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">Penghuni &amp; Kontrak</a>
                <a href="{{ route('admin.tickets.index') }}" class="{{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">Tiket Keluhan</a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Kelola Pengguna</a>
            @else
                <span class="nav-group">Area Penghuni</span>
                <a href="{{ route('tenant.dashboard') }}" class="{{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}">Ringkasan Sewa</a>
                <a href="{{ route('tenant.payments') }}" class="{{ request()->routeIs('tenant.payments') ? 'active' : '' }}">Tagihan &amp; Pembayaran</a>
                <a href="{{ route('tenant.tickets') }}" class="{{ request()->routeIs('tenant.tickets') ? 'active' : '' }}">Laporan Kerusakan</a>
            @endif
            <span class="nav-group">Publik</span>
            <a href="{{ route('rooms.index') }}">Katalog Kamar</a>
            <a href="{{ route('home') }}">Halaman Beranda</a>
        </nav>
    </aside>

    <main class="panel-main">
        <header class="panel-top">
            <div>
                <h1>@yield('heading', 'Panel')</h1>
                <p class="muted">@yield('subheading', config('kos.name'))</p>
                <p class="muted">Pengelola: {{ config('kos.whatsapp_display') }} &middot; {{ config('kos.address') }}</p>
            </div>
            <div class="panel-user">
                <div class="user-chip">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->roleLabel() }}</span>
                    @if ($panelTenancy)
                        <span>Kamar {{ $panelTenancy->room->code }}</span>
                    @endif
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-outline" type="submit">Keluar</button>
                </form>
            </div>
        </header>

        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/app.js') }}?v={{ $jsVer }}" defer></script>
</body>
</html>
