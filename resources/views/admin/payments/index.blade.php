@extends('layouts.panel')

@section('title', 'Pembayaran & Tagihan')
@section('heading', 'Pembayaran & Tagihan')
@section('subheading', 'Verifikasi bukti transfer dan terbitkan tagihan bulanan.')

@section('content')
@php
    $dokuReady = app(\App\Services\DokuService::class)->isConfigured();
@endphp
<div class="card gateway-card">
    <div>
        @if ($dokuReady)
            <span class="badge badge-lunas">Aktif &middot; QRIS &amp; Virtual Account</span>
            <h2>Pembayaran Online (DOKU Checkout)</h2>
            <p class="muted">Penghuni dapat membayar tagihan langsung via DOKU (QRIS, Virtual Account, Minimarket, PayLater) dan status otomatis tercatat Lunas di riwayat bawah.</p>
        @else
            <span class="badge badge-maintenance">{{ config('kos.gateway.note') }}</span>
            <h2>{{ config('kos.gateway.label') }}</h2>
            <p class="muted">{{ config('kos.gateway.detail') }} Penghuni melihat keterangan yang sama pada halaman tagihan mereka.</p>
        @endif
    </div>
    <span class="muted">{{ $dokuReady ? 'DOKU Payment Gateway (Aktif)' : config('kos.gateway.provider') }}</span>
</div>

<div class="card">
    <div class="card-head">
        <h2>Terbitkan tagihan bulanan</h2>
    </div>
    <p class="notice">Membuat satu tagihan untuk setiap kontrak aktif pada periode yang dipilih. Periode yang sudah pernah diterbitkan dilewati, jadi tombol ini aman ditekan ulang.</p>
    <form method="POST" action="{{ route('admin.payments.invoice') }}" class="inline-form">
        @csrf
        <label for="period" class="muted">Periode tagihan</label>
        <input type="month" id="period" name="period" value="{{ now()->format('Y-m') }}" required>
        <button class="btn btn-primary" type="submit">Terbitkan Tagihan</button>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <h2>Menunggu verifikasi ({{ $pending->count() }})</h2>
        <span class="muted">Terisi setelah penghuni mengunggah bukti transfer</span>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Nominal</th><th>Bukti</th></tr>
            </thead>
            <tbody>
                @forelse ($pending as $payment)
                    <tr>
                        <td>
                            {{ $payment->user->name }}
                            <small class="muted">{{ $payment->user->phone }}</small>
                        </td>
                        <td>{{ $payment->tenancy->room->code }}</td>
                        <td class="nowrap">{{ $payment->periodLabel() }}</td>
                        <td class="nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td>
                            @if ($payment->proof)
                                <a class="link-gold" target="_blank" href="{{ asset('uploads/'.$payment->proof) }}">Lihat bukti</a>
                            @else
                                <span class="muted">tanpa berkas</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="note-row">
                        <td colspan="5">
                            <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="decision-form"
                                  onsubmit="return event.submitter && event.submitter.value === 'ditolak' ? confirm('Tolak bukti pembayaran {{ $payment->periodLabel() }} dari {{ $payment->user->name }}? Penghuni harus mengunggah ulang bukti.') : true;">
                                @csrf @method('PATCH')
                                <div class="field">
                                    <label for="note-{{ $payment->id }}">Verifikasi pembayaran {{ $payment->periodLabel() }}</label>
                                    <input type="text" id="note-{{ $payment->id }}" name="admin_note" maxlength="255"
                                           placeholder="Catatan verifikasi untuk penghuni (opsional)">
                                </div>
                                <div class="inline-actions">
                                    <button class="btn btn-gold btn-sm" name="decision" value="lunas" type="submit">Tandai lunas</button>
                                    <button class="btn btn-danger btn-sm" name="decision" value="ditolak" type="submit">Tolak bukti</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <p class="empty-state">Tidak ada bukti pembayaran menunggu. Bukti yang diunggah penghuni dari halaman Tagihan &amp; Pembayaran muncul di sini untuk diverifikasi.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Riwayat verifikasi terakhir</h2>
        <span class="muted">20 keputusan terbaru</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Status</th><th>Diverifikasi</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @forelse ($history as $payment)
                    <tr>
                        <td>{{ $payment->user->name }}</td>
                        <td>{{ $payment->tenancy->room->code }}</td>
                        <td class="nowrap">{{ $payment->periodLabel() }}</td>
                        <td><span class="badge badge-payment-{{ $payment->status }}">{{ $payment->statusLabel() }}</span></td>
                        <td class="nowrap">{{ $payment->verified_at?->translatedFormat('d M Y H:i') ?? 'Belum diverifikasi' }}</td>
                        <td class="wrap">{{ $payment->admin_note ?: 'Belum ada catatan' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <p class="empty-state">Belum ada pembayaran terverifikasi. Setelah Anda menandai lunas atau menolak sebuah bukti, hasilnya tercatat di sini sebagai jejak audit.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
