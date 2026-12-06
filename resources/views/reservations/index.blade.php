@extends('layouts.public')

@section('title', 'Reservasi Saya')

@section('content')
<section class="section">
    <div class="container">
        <span class="eyebrow">Reservasi Saya</span>
        <h1>Daftar pengajuan sewa</h1>
        <p class="muted">Seluruh pengajuan reservasi yang Anda kirim beserta status validasinya.</p>

        @if ($reservations->isEmpty())
            <p class="empty-state">Belum ada pengajuan. <a class="link-gold" href="{{ route('rooms.index') }}">Lihat katalog kamar</a>.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kamar</th>
                        <th>Mulai</th>
                        <th>Durasi</th>
                        <th>Status</th>
                        <th>Catatan Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td><strong>{{ $reservation->code }}</strong></td>
                            <td>{{ $reservation->room->code }} &middot; {{ $reservation->room->type }}</td>
                            <td>{{ $reservation->start_date->translatedFormat('d M Y') }}</td>
                            <td>{{ $reservation->duration_months }} bulan</td>
                            <td><span class="badge badge-reservation-{{ $reservation->status }}">{{ $reservation->statusLabel() }}</span></td>
                            <td>{{ $reservation->admin_note ?: 'Belum ada catatan' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</section>
@endsection
