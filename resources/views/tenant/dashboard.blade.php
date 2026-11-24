@extends('layouts.panel')

@section('title', 'Ringkasan Sewa')
@section('heading', 'Ringkasan Sewa')
@section('subheading', 'Sisa masa sewa, tagihan yang belum lunas, dan status laporan terakhir Anda.')

@section('content')
@if (! $tenancy)
    <div class="card">
        <h2>Belum ada kontrak sewa aktif</h2>
        <p class="muted">Kontrak akan muncul setelah pengajuan reservasi Anda disetujui pengelola.</p>
        <a class="btn btn-primary" href="{{ route('rooms.index') }}">Lihat Katalog Kamar</a>
    </div>
@else
    @php
        $daysLeft = $tenancy->daysLeft();
        // Selisih hari; positif berarti jatuh tempo sudah lewat.
        $dueDays = fn ($payment) => (int) $payment->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);
        $unpaid = $payments->where('status', '!=', 'lunas')
            ->sortBy(fn ($payment) => $payment->due_date->timestamp)
            ->values();
        $overdue = $unpaid->filter(fn ($payment) => $payment->isOverdue())->values();
        $unpaidTotal = $unpaid->sum(fn ($payment) => (float) $payment->amount);
    @endphp

    @if ($overdue->isNotEmpty())
        <div class="card alert-card">
            <div class="card-head">
                <h2>Tagihan terlambat</h2>
                <span class="badge badge-warning">{{ $overdue->count() }} periode</span>
            </div>
            <p class="notice">Lewat jatuh tempo berarti pembayaran belum tercatat pengelola. Transfer ke rekening pengelola, unggah bukti di halaman Tagihan, lalu tunggu verifikasi.</p>
            @foreach ($overdue as $payment)
                <div class="list-row">
                    <div>
                        <strong>Periode {{ $payment->periodLabel() }}</strong>
                        <small>Jatuh tempo {{ $payment->due_date->translatedFormat('d F Y') }} &middot; Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</small>
                    </div>
                    <span class="badge badge-warning">Terlambat {{ $dueDays($payment) }} hari</span>
                </div>
            @endforeach
            <p class="mt-8"><a class="btn btn-gold btn-sm" href="{{ route('tenant.payments') }}">Buka Tagihan &amp; Pembayaran</a></p>
        </div>
    @endif

    <div class="stat-grid">
        <div class="stat-card">
            <span>Sisa masa sewa</span>
            <strong>{{ $daysLeft >= 0 ? $daysLeft.' hari' : 'Berakhir' }}</strong>
            <small>
                Selesai {{ $tenancy->end_date->translatedFormat('d M Y') }}
                @if ($daysLeft < 0)
                    <span class="badge badge-warning">Melewati tanggal akhir</span>
                @elseif ($daysLeft <= 7)
                    <span class="badge badge-warning">Ajukan perpanjangan</span>
                @endif
            </small>
        </div>
        <div class="stat-card">
            <span>Tagihan belum lunas</span>
            <strong>{{ $unpaid->count() }}</strong>
            <small>Total Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</small>
        </div>
        <div class="stat-card">
            <span>Kamar</span>
            <strong>{{ $tenancy->room->code }}</strong>
            <small>{{ $tenancy->room->type }}</small>
        </div>
        <div class="stat-card">
            <span>Laporan kerusakan</span>
            <strong>{{ $tickets->count() }}</strong>
            <small>{{ $tickets->where('status', 'selesai')->count() }} selesai</small>
        </div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <h2>Tagihan belum dibayar</h2>
                <a class="link-gold" href="{{ route('tenant.payments') }}">Semua tagihan &rarr;</a>
            </div>
            @forelse ($unpaid->take(4) as $payment)
                <div class="list-row">
                    <div>
                        <strong>Periode {{ $payment->periodLabel() }}</strong>
                        <small>
                            Jatuh tempo {{ $payment->due_date->translatedFormat('d M Y') }}
                            @if ($payment->isOverdue())
                                &middot; terlambat {{ $dueDays($payment) }} hari
                            @else
                                &middot; {{ $dueDays($payment) * -1 }} hari lagi
                            @endif
                        </small>
                    </div>
                    <div class="list-actions">
                        <span class="price-sm">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                        @if ($payment->isOverdue())
                            <span class="badge badge-warning">Terlambat</span>
                        @endif
                        <span class="badge badge-payment-{{ $payment->status }}">{{ $payment->statusLabel() }}</span>
                    </div>
                </div>
            @empty
                <p class="empty-state">Tidak ada tagihan tertunggak. Semua periode sudah lunas.</p>
            @endforelse
        </div>

        <div class="card">
            <div class="card-head">
                <h2>Laporan terakhir</h2>
                <a class="link-gold" href="{{ route('tenant.tickets') }}">Kelola laporan &rarr;</a>
            </div>
            @forelse ($tickets as $ticket)
                <div class="list-row">
                    <div>
                        <strong>{{ $ticket->title }}</strong>
                        <small>{{ $ticket->code }} &middot; {{ $ticket->category }} &middot; {{ $ticket->created_at->translatedFormat('d M Y') }}</small>
                    </div>
                    <span class="badge badge-ticket-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                </div>
            @empty
                <p class="empty-state">Belum ada laporan kerusakan.</p>
            @endforelse
        </div>
    </div>
@endif
@endsection
