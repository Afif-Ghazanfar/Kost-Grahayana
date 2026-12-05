@extends('layouts.public')

@section('title', 'Ajukan Reservasi')

@section('content')
<section class="section">
    <div class="container two-col">
        <div>
            <span class="eyebrow">Formulir Reservasi</span>
            <h1>Ajukan sewa {{ $room->name }}</h1>
            <p class="muted">Lengkapi data berikut. Pengajuan akan diverifikasi pengelola, dan statusnya dapat dipantau melalui halaman lacak reservasi.</p>

            <form method="POST" action="{{ route('reservations.store') }}">
                @csrf
                <input type="hidden" name="room_id" value="{{ $room->id }}">

                <div class="field">
                    <label for="name">Nama calon penyewa</label>
                    <input type="text" id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required>
                </div>
                <div class="field">
                    <label for="phone">Nomor WhatsApp aktif</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required>
                </div>
                <div class="row-2">
                    <div class="field">
                        <label for="start_date">Tanggal mulai sewa</label>
                        <input type="date" id="start_date" name="start_date" value="{{ old('start_date', now()->addDays(3)->toDateString()) }}" required>
                    </div>
                    <div class="field">
                        <label for="duration_months">Durasi (bulan)</label>
                        <input type="number" id="duration_months" name="duration_months" min="1" max="24" value="{{ old('duration_months', 6) }}" required>
                    </div>
                </div>
                <div class="field">
                    <label for="note">Catatan tambahan (opsional)</label>
                    <textarea id="note" name="note" rows="3" placeholder="Contoh: mohon kamar yang tidak menghadap jalan utama.">{{ old('note') }}</textarea>
                </div>
                <button class="btn btn-gold btn-lg" type="submit">Kirim Pengajuan</button>
            </form>
        </div>

        <aside class="detail-side">
            <div class="price-card">
                <span class="eyebrow">Ringkasan Kamar</span>
                <h3>{{ $room->name }}</h3>
                <p class="muted">{{ $room->type }}@if ($room->size_m2) &middot; {{ $room->size_m2 }} m&sup2;@endif</p>
                <p class="price">Rp {{ number_format((float) $room->price, 0, ',', '.') }}<small>/bulan</small></p>
                <ul class="price-meta">
                    @foreach ($room->facilityList() as $facility)
                        <li>{{ $facility }}</li>
                    @endforeach
                </ul>
            </div>
                    <div class="card" style="margin-top:16px">
                <span class="section-label">Setelah pengajuan disetujui</span>
                <ul class="type-list">
                    <li>Pengelola menghubungi Anda lewat WhatsApp untuk konfirmasi tanggal masuk.</li>
                    <li>Tagihan bulan pertama terbit pada area penghuni dan dibayar dengan transfer manual.</li>
                    <li>Pembayaran online lewat payment gateway masih {{ strtolower(config('kos.gateway.note')) }} dan belum dapat dipakai.</li>
                </ul>
            </div>
        </aside>
    </div>
</section>
@endsection
