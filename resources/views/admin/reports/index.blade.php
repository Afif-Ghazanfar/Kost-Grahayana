@extends('layouts.panel')

@section('title', 'Laporan Periode')
@section('heading', 'Laporan Rekap Per Periode')
@section('subheading', 'Rekap pembayaran, reservasi, kontrak, dan keluhan berdasarkan rentang tanggal dengan cetak PDF dan ekspor Excel.')

@section('content')
<div class="stat-grid">
    <div class="stat-card">
        <span>Pendapatan lunas</span>
        <strong>Rp {{ number_format($summary['lunas_amount'], 0, ',', '.') }}</strong>
        <small>{{ $summary['lunas_count'] }} transaksi terverifikasi lunas</small>
    </div>
    <div class="stat-card">
        <span>Menunggu verifikasi</span>
        <strong>Rp {{ number_format($summary['menunggu_amount'], 0, ',', '.') }}</strong>
        <small>{{ $summary['menunggu_count'] }} bukti menunggu cek admin</small>
    </div>
    <div class="stat-card">
        <span>Belum lunas / ditolak</span>
        <strong>Rp {{ number_format($summary['belum_lunas_amount'], 0, ',', '.') }}</strong>
        <small>{{ $summary['belum_lunas_count'] }} tagihan jatuh tempo di periode ini</small>
    </div>
    <div class="stat-card">
        <span>Aktivitas sewa</span>
        <strong>{{ $summary['reservasi_total'] }} ajuan</strong>
        <small>{{ $summary['kontrak_baru'] }} kontrak baru &middot; {{ $summary['keluhan_masuk'] }} keluhan ({{ $summary['keluhan_selesai'] }} selesai)</small>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Filter periode laporan</h2>
        <span class="muted">{{ $startDate->translatedFormat('d M Y') }} &ndash; {{ $endDate->translatedFormat('d M Y') }}</span>
    </div>
    <form method="GET" action="{{ route('admin.reports.index') }}">
        <div class="row-3">
            <div class="field">
                <label for="start_date">Tanggal awal</label>
                <input type="date" id="start_date" name="start_date" value="{{ old('start_date', $startDate->toDateString()) }}">
                @error('start_date')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="end_date">Tanggal akhir</label>
                <input type="date" id="end_date" name="end_date" value="{{ old('end_date', $endDate->toDateString()) }}">
                @error('end_date')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="payment_status">Status pembayaran</label>
                <select id="payment_status" name="payment_status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(($paymentStatus ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_status')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary btn-sm" type="submit">Terapkan Periode</button>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.reports.index') }}">Bulan Ini</a>
            <a class="btn btn-gold btn-sm" href="{{ route('admin.reports.print', $queryParams) }}" target="_blank" rel="noopener">Cetak / Simpan PDF</a>
            <a class="btn btn-outline btn-sm" href="{{ route('admin.reports.excel', $queryParams) }}">Ekspor Excel (.xlsx)</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <h2>Rekap pembayaran ({{ $payments->count() }})</h2>
        <span class="muted">Total nominal: Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}</span>
    </div>
    <p class="notice">Pembayaran yang sudah dibayar disaring berdasarkan tanggal bayar; tagihan yang belum dibayar disaring berdasarkan tanggal jatuh tempo pada rentang periode.</p>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Jatuh Tempo</th>
                    <th>Tanggal Bayar</th>
                    <th>Periode</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Verifikator</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $index => $payment)
                    @php
                        $methodLabel = $payment->method
                            ? strtoupper((string) $payment->method)
                            : ($payment->proof ? 'Transfer Manual' : '-');
                    @endphp
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="nowrap">{{ $payment->due_date?->translatedFormat('d M Y') ?? '-' }}</td>
                        <td class="nowrap">{{ $payment->paid_at?->translatedFormat('d M Y H:i') ?? 'Belum bayar' }}</td>
                        <td class="nowrap">{{ $payment->periodLabel() }}</td>
                        <td>{{ $payment->user?->name ?? '-' }}</td>
                        <td class="nowrap">{{ $payment->tenancy?->room?->code ?? '-' }}</td>
                        <td class="nowrap">{{ $methodLabel }}</td>
                        <td class="nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td><span class="badge badge-payment-{{ $payment->status }}">{{ $payment->statusLabel() }}</span></td>
                        <td class="wrap">{{ $payment->verifier?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">
                            <p class="empty-state">Tidak ada transaksi pembayaran pada rentang tanggal dan filter yang dipilih.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($payments->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="7" style="text-align: right;">Total Nominal Periode Ini</th>
                        <th class="nowrap">Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}</th>
                        <th colspan="2">{{ $summary['lunas_count'] }} Lunas (Rp {{ number_format($summary['lunas_amount'], 0, ',', '.') }})</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Rekap pengajuan reservasi ({{ $reservations->count() }})</h2>
        <span class="muted">
            {{ $summary['reservasi_disetujui'] }} disetujui &middot;
            {{ $summary['reservasi_menunggu'] }} menunggu &middot;
            {{ $summary['reservasi_ditolak'] }} ditolak
        </span>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Ajuan</th>
                    <th>Kode</th>
                    <th>Calon Penyewa</th>
                    <th>Kamar</th>
                    <th>Mulai Sewa</th>
                    <th>Durasi</th>
                    <th>Status</th>
                    <th>Catatan Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $index => $reservation)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="nowrap">{{ $reservation->created_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                        <td class="nowrap"><strong>{{ $reservation->code }}</strong></td>
                        <td>
                            {{ $reservation->name }}
                            <small class="muted">{{ $reservation->phone }}</small>
                        </td>
                        <td class="nowrap">{{ $reservation->room?->code ?? '-' }}</td>
                        <td class="nowrap">{{ $reservation->start_date?->translatedFormat('d M Y') ?? '-' }}</td>
                        <td class="nowrap">{{ $reservation->duration_months }} bulan</td>
                        <td><span class="badge badge-reservation-{{ $reservation->status }}">{{ $reservation->statusLabel() }}</span></td>
                        <td class="wrap">{{ $reservation->admin_note ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <p class="empty-state">Tidak ada pengajuan reservasi yang masuk pada rentang tanggal ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
