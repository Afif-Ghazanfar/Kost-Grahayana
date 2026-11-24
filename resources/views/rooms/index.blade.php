@extends('layouts.public')

@section('title', 'Katalog Kamar')

@section('content')
<section class="page-head">
    <div class="container">
        <span class="section-label">Katalog Kamar</span>
        <h1 class="band-title">Semua kamar di Kos Grahayana</h1>
        <p class="band-lead">
            {{ $rooms->count() }} kamar ditampilkan. Dua tipe tersedia: Kamar Mandi Luar Rp 1.500.000 dan
            Kamar Mandi Dalam Rp 1.600.000 per bulan, keduanya sudah termasuk fasilitas bersama.
        </p>
    </div>
</section>

<section class="band">
    <div class="container">
        <form class="filter-bar reveal" method="GET" action="{{ route('rooms.index') }}">
            <div class="field">
                <label for="type">Tipe kamar</label>
                <select id="type" name="type">
                    <option value="">Semua tipe</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="q">Kata kunci</label>
                <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nomor kamar atau fasilitas">
            </div>
            <div class="field field-actions">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                <a class="btn btn-ghost" href="{{ route('rooms.index') }}">Reset</a>
            </div>
        </form>

        <p class="result-count">{{ $rooms->count() }} kamar sesuai pilihan Anda</p>

        <div class="type-grid reveal-stagger">
            @forelse ($rooms as $room)
                @include('partials.room-card', ['room' => $room])
            @empty
                <p class="empty-state">
                    Tidak ada kamar yang cocok. Longgarkan filter, atau hubungi pengelola lewat WhatsApp
                    {{ config('kos.whatsapp_display') }} untuk menanyakan kamar berikutnya yang kosong.
                </p>
            @endforelse
        </div>
    </div>
</section>
@endsection
