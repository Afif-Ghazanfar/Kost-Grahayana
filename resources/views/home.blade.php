@extends('layouts.public')

@section('title', $stats['total'].' kamar sewa bulanan di Cluster Grahayana, Karawang')

@section('content')

{{-- HERO --}}
<section class="hero-media">
    <img class="hero-photo" src="{{ asset(config('kos.images.wide')) }}"
         alt="Bangunan Kos Grahayana dua lantai dengan balkon dan rooftop"
         width="1448" height="814" fetchpriority="high" decoding="async">
    <div class="hero-media-inner">
        <span class="hero-kicker">{{ $stats['total'] }} kamar &middot; sewa bulanan</span>
        <h1 class="hero-title">Kos di cluster Grahayana</h1>
        <p class="hero-sub">
            Dua tipe kamar dengan harga tetap. Air minum, gas memasak, dapur, kulkas, dan WiFi
            included.
        </p>
        <div class="hero-price">
            @foreach (config('kos.room_types') as $type)
                <div class="price-item">
                    <span>{{ $type['name'] }}</span>
                    <strong>Rp {{ number_format((float) $type['price'], 0, ',', '.') }}</strong>
                    <em>per bulan</em>
                </div>
            @endforeach
        </div>
        <div class="hero-actions">
            <a class="btn btn-gold btn-lg" href="{{ route('rooms.index') }}">Lihat Kamar Tersedia</a>
            <a class="btn btn-light btn-lg" target="_blank" rel="noopener"
               href="https://wa.me/{{ config('kos.whatsapp') }}?text={{ rawurlencode('Halo, saya ingin bertanya soal kamar di Kos Grahayana.') }}">
                WhatsApp {{ config('kos.whatsapp_display') }}
            </a>
        </div>
        <div class="hero-facts">
            <div><strong>{{ $stats['tersedia'] }}</strong><span>Kamar tersedia</span></div>
            <div><strong>{{ $stats['booking'] }}</strong><span>Sedang booking</span></div>
            <div><strong>{{ $stats['terisi'] }}</strong><span>Sudah terisi</span></div>
            <div><strong>2</strong><span>Tipe kamar</span></div>
        </div>
    </div>
</section>

{{-- TIPE KAMAR --}}
<section class="band" id="kamar">
    <div class="container reveal">
        <div class="band-head">
            <div>
                <span class="section-label">Pilih Tipe Kamar</span>
                <h2 class="band-title">Dua tipe, satu harga tetap</h2>
                <p class="band-lead">Tidak ada biaya tersembunyi. Harga sewa sudah mencakup seluruh fasilitas bersama.</p>
            </div>
            <a class="link-gold" href="{{ route('rooms.index') }}">Seluruh katalog kamar &rarr;</a>
        </div>

        <div class="type-grid reveal-stagger">
            @foreach (config('kos.room_types') as $type)
                @php
                    $available = $rooms->where('type', $type['name'])->where('status', 'tersedia')->count();
                    $typePhoto = $typePhotos[$type['name']] ?? asset(config('kos.images.card'));
                @endphp
                <article class="type-card">
                    <div class="type-media">
                        <img src="{{ $typePhoto }}" alt="{{ $type['name'] }} di Kos Grahayana"
                             width="1448" height="965" loading="lazy" decoding="async">
                        <span class="badge {{ $available > 0 ? 'badge-tersedia' : 'badge-terisi' }}">
                            {{ $available > 0 ? $available.' kamar tersedia' : 'Penuh' }}
                        </span>
                    </div>
                    <div class="type-body">
                        <span class="section-label">Tipe</span>
                        <h3 class="type-name">{{ $type['name'] }}</h3>
                        <p class="type-price">Rp {{ number_format($type['price'], 0, ',', '.') }}<small>/bulan</small></p>
                        <p class="muted">{{ $type['short'] }}</p>
                        <ul class="type-list">
                            @foreach ($type['highlights'] as $highlight)
                                <li>{{ $highlight }}</li>
                            @endforeach
                        </ul>
                        <div class="type-actions">
                            <a class="btn btn-outline btn-sm" href="{{ route('rooms.index', ['type' => $type['name']]) }}">Lihat Kamar</a>
                            <a class="btn btn-gold btn-sm" href="{{ route('rooms.index', ['type' => $type['name'], 'status' => 'tersedia']) }}">Yang Tersedia</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- FASILITAS BERSAMA --}}
<section class="band band-dark" id="fasilitas">
    <div class="container reveal">
        <div class="band-head">
            <div>
                <span class="section-label">Include dengan kamar</span>
                <h2 class="band-title">Fasilitas Bersama</h2>
                <p class="band-lead">Semua penghuni memakai fasilitas berikut tanpa biaya tambahan bulanan.</p>
            </div>
        </div>
        <div class="amenity-grid reveal-stagger">
            @foreach (config('kos.facilities') as $facility)
                <div class="amenity">
                    <h3>{{ $facility['name'] }}</h3>
                    <p>{{ $facility['note'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- LOKASI DAN GEDUNG --}}
<section class="band band-beige" id="lokasi">
    <div class="container split reveal">
        <div class="split-media">
            <img src="{{ asset(config('kos.images.wide')) }}" alt="Bangunan Kos Grahayana di Cluster Grahayana"
                 width="1448" height="814" loading="lazy" decoding="async">
        </div>
        <div>
            <span class="section-label">Lokasi &amp; Bangunan</span>
            <h2 class="band-title">Di dalam cluster, bukan di pinggir jalan</h2>
            <p class="band-lead">
                Kos berada di {{ config('kos.address') }}, lingkungan perumahan dengan satu gerbang dan
                penjagaan. Bangunan dua lantai, lantai bawah untuk kamar dan lantai atas untuk kamar
                bersama balkon.
            </p>
            <ul class="env-list" style="margin-top:18px">
                @foreach (config('kos.environment') as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
            <div class="btn-group" style="margin-top:22px">
                <a class="btn btn-primary btn-lg" target="_blank" rel="noopener"
                   href="https://wa.me/{{ config('kos.whatsapp') }}?text={{ rawurlencode('Halo, saya ingin melihat lokasi Kos Grahayana. Apakah bisa atur waktu kunjungan?') }}">
                    Atur Waktu Kunjungan
                </a>
                <a class="btn btn-outline btn-lg" target="_blank" rel="noopener" href="{{ config('kos.maps') }}">
                    Buka di Google Maps
                </a>
            </div>
        </div>
    </div>
</section>

{{-- KAMAR TERSEDIA --}}
<section class="band">
    <div class="container reveal">
        <div class="band-head">
            <div>
                <span class="section-label">Siap Diisi</span>
                <h2 class="band-title">Kamar yang masih tersedia</h2>
                <p class="band-lead">Status diperbarui dari data pengelola, jadi yang tertulis tersedia memang belum terisi.</p>
            </div>
        </div>
        <div class="card-row reveal-stagger">
            @forelse ($featured as $room)
                @include('partials.room-card', ['room' => $room])
            @empty
                <p class="empty-state">Seluruh kamar sedang terisi. Hubungi pengelola lewat WhatsApp untuk daftar tunggu.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- CARA SEWA --}}
<section class="band band-beige" id="cara-sewa">
    <div class="container reveal">
        <div class="band-head">
            <div>
                <span class="section-label">Cara Sewa</span>
                <h2 class="band-title">Empat langkah, tanpa datang dulu</h2>
            </div>
            <a class="link-gold" href="{{ route('reservations.track') }}">Lacak pengajuan &rarr;</a>
        </div>
        <div class="steps reveal-stagger">
            @foreach (config('kos.steps') as $index => $step)
                <div class="step-item">
                    <span class="step-num">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $step['title'] }}</h3>
                    <p>{{ $step['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- PENJELASAN PANJANG --}}
<section class="band">
    <div class="container longform reveal">
        <h2>Tentang Kos Grahayana</h2>
        <p>
            Kos Grahayana adalah rumah sewa dua lantai berisi {{ $stats['total'] }} kamar di dalam
            Cluster Grahayana, Karawang. Semua kamar disewakan bulanan dengan dua pilihan: Kamar Mandi Luar
            dan Kamar Mandi Dalam, keduanya seharga Rp 1.600.000 per bulan. Harga tersebut tetap, tanpa
            tambahan untuk air minum, gas memasak, dapur bersama, kulkas bersama, maupun WiFi.
        </p>
        <p>
            Penghuni memasak di dapur bersama yang sudah dilengkapi kompor dan tabung gas, mengambil air
            minum isi ulang tanpa batas, dan menyimpan bahan makanan di kulkas bersama dengan rak bertanda
            per kamar. Sekali dalam sebulan pengelola mengadakan deep cleaning area bersama, termasuk kamar
            mandi bersama untuk penghuni tipe Kamar Mandi Luar. Lantai dua memiliki balkon, dan lantai tiga
            memiliki rooftop kecil yang biasa dipakai sore hari.
        </p>
        <p>
            Karena berada di dalam cluster dengan satu gerbang dan penjagaan, area parkir beratap kanopi di
            depan bangunan terasa lebih tenang. Jarak ke jalan lingkungan hanya beberapa meter dan mobil
            dapat mencapai depan kos untuk mengantar barang saat pindahan.
        </p>
    </div>
</section>

{{-- AJAKAN --}}
<section class="band band-dark">
    <div class="container band-head reveal" style="margin-bottom:0">
        <div>
            <span class="section-label">Langkah Berikutnya</span>
            <h2 class="band-title" style="max-width:24ch">Pilih kamar hari ini, tempati sesuai tanggal yang Anda mau</h2>
            <p class="band-lead">Pengajuan diperiksa pengelola pada jam kerja, lalu Anda dihubungi lewat WhatsApp.</p>
        </div>
        <div class="hero-actions">
            <a class="btn btn-gold btn-lg" href="{{ route('rooms.index') }}">Lihat Kamar</a>
            <a class="btn btn-light btn-lg" href="{{ route('reservations.track') }}">Lacak Reservasi</a>
        </div>
    </div>
</section>

@endsection
