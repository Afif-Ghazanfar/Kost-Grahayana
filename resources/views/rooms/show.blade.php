@extends('layouts.public')

@section('title', $room->name.' | '.$room->type)

@section('content')
<section class="band">
    <div class="container detail-grid reveal">
        <div>
            <div class="split-media">
                <img src="{{ $room->photoUrl() }}" alt="{{ $room->name }}, {{ $room->type }} di Kos Grahayana"
                     width="800" height="600" fetchpriority="high" decoding="async">
            </div>
            <div class="type-list" style="margin-top:22px">
                <span class="section-label">Detail Kamar</span>
                <h1 class="band-title">{{ $room->type }}</h1>
                <p class="muted">{{ $room->name }} &middot; blok {{ substr($room->code, 0, 1) }} &middot; Kos Grahayana, {{ config('kos.address') }}</p>
                <p>{{ $room->description }}</p>
            </div>

            <h3 style="margin-top:24px">Isi Kamar</h3>
            <ul class="type-list">
                @foreach ($room->facilityList() as $facility)
                    <li>{{ $facility }}</li>
                @endforeach
            </ul>

            <h3 style="margin-top:24px">Termasuk Tanpa Biaya Tambahan</h3>
            <ul class="type-list">
                @foreach (config('kos.facilities') as $facility)
                    <li>{{ $facility['name'] }}: {{ $facility['note'] }}</li>
                @endforeach
            </ul>
        </div>

        <aside class="detail-side">
            <div class="type-card" style="padding:22px">
                <span class="section-label">{{ $room->code }}</span>
                <h2 class="type-name">{{ $room->type }}</h2>
                <p class="type-price">Rp {{ number_format((float) $room->price, 0, ',', '.') }}<small>/bulan</small></p>
                <p><span class="{{ $room->statusClass() }}">{{ $room->statusLabel() }}</span></p>
                <ul class="type-list" style="margin:14px 0">
                    <li>Sewa minimum 1 bulan, diperpanjang per bulan.</li>
                    <li>Transfer manual, diverifikasi pengelola lewat area penghuni.</li>
                    <li>Biaya sudah termasuk air minum, gas, dapur, kulkas, dan WiFi.</li>
                </ul>

                @if ($room->status === 'tersedia')
                    <a class="btn btn-gold btn-lg btn-block"
                       href="{{ auth()->check() ? route('reservations.create', $room) : route('login') }}">
                        Ajukan Reservasi
                    </a>
                @else
                    <button class="btn btn-block btn-lg" disabled>Kamar {{ $room->statusLabel() }}</button>
                @endif

                <a class="btn btn-outline btn-block mt-8" target="_blank" rel="noopener"
                   href="https://wa.me/{{ config('kos.whatsapp') }}?text={{ rawurlencode('Halo, saya ingin menanyakan '.$room->code.' ('.$room->type.') di Kos Grahayana.') }}">
                    Tanya via WhatsApp
                </a>
            </div>

            @if ($others->isNotEmpty())
                <div class="type-card" style="padding:18px; margin-top:18px">
                    <span class="section-label">Kamar lain yang tersedia</span>
                    @foreach ($others as $other)
                        <a class="mini-room" href="{{ route('rooms.show', $other) }}">
                            <span>{{ $other->code }} &middot; {{ $other->type }}</span>
                            <strong>Rp {{ number_format((float) $other->price, 0, ',', '.') }}</strong>
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
