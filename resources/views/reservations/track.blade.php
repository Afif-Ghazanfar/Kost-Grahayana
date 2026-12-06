@extends('layouts.public')

@section('title', 'Lacak Reservasi')

@section('content')
<section class="section">
    <div class="container narrow">
        <span class="eyebrow">Lacak Reservasi</span>
        <h1>Pantau status pengajuan sewa</h1>
        <p class="muted">Masukkan kode reservasi yang Anda terima saat mengirim pengajuan, contoh: RSV-AB12CD.</p>

        <form class="inline-form" method="POST" action="{{ route('reservations.track.lookup') }}">
            @csrf
            <label class="sr-only" for="code">Kode reservasi</label>
            <input type="text" id="code" name="code" value="{{ $code }}" placeholder="RSV-XXXXXX" required>
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>

        @if ($reservation)
            <div class="track-card">
                <div class="track-head">
                    <div>
                        <span class="eyebrow">Kode {{ $reservation->code }}</span>
                        <h2>{{ $reservation->room->name }}</h2>
                        <p class="muted">{{ $reservation->room->type }} &middot; Rp {{ number_format((float) $reservation->room->price, 0, ',', '.') }}/bulan</p>
                    </div>
                    <span class="badge badge-reservation-{{ $reservation->status }}">{{ $reservation->statusLabel() }}</span>
                </div>
                <dl class="detail-list">
                    <div><dt>Nama calon penyewa</dt><dd>{{ $reservation->name }}</dd></div>
                    <div><dt>Tanggal mulai sewa</dt><dd>{{ $reservation->start_date->translatedFormat('d F Y') }}</dd></div>
                    <div><dt>Durasi sewa</dt><dd>{{ $reservation->duration_months }} bulan</dd></div>
                    <div><dt>Diajukan pada</dt><dd>{{ $reservation->created_at->translatedFormat('d F Y H:i') }}</dd></div>
                    <div><dt>Catatan pengelola</dt><dd>{{ $reservation->admin_note ?: 'Belum ada catatan.' }}</dd></div>
                </dl>
                @if ($reservation->status === 'menunggu')
                    <p class="notice">Pengajuan sedang menunggu validasi pengelola. Status kamar sementara ditandai <span class="badge badge-booking">Booking</span>.</p>
                @elseif ($reservation->status === 'disetujui')
                    <p class="notice">Pengajuan disetujui. Silakan masuk ke area penghuni untuk melihat tagihan sewa pertama.</p>
                @else
                    <p class="notice">Pengajuan tidak dapat diproses. Silakan pilih kamar lain pada katalog.</p>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
