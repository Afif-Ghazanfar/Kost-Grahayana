@extends('layouts.panel')

@section('title', 'Tagihan & Pembayaran')
@section('heading', 'Tagihan & Pembayaran')
@section('subheading', 'Unggah bukti transfer sebelum tanggal jatuh tempo; pengelola memverifikasi dalam 1x24 jam.')

@section('content')
@php
    $lateDays = fn ($payment) => (int) $payment->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);
    $unpaid = $payments->where('status', '!=', 'lunas');
    $overdue = $unpaid->filter(fn ($payment) => $payment->isOverdue());
    $dokuReady = app(\App\Services\DokuService::class)->isConfigured();
@endphp
<div class="card gateway-card">
    <div>
        @if ($dokuReady)
            <span class="badge badge-lunas">Aktif &middot; QRIS &amp; Virtual Account</span>
            <h2>Pembayaran Online (DOKU Checkout)</h2>
            <p class="muted">Bayar langsung menggunakan QRIS, Virtual Account bank, minimarket, atau PayLater dengan verifikasi otomatis.</p>
        @else
            <span class="badge badge-maintenance">{{ config('kos.gateway.note') }}</span>
            <h2>{{ config('kos.gateway.label') }}</h2>
            <p class="muted">{{ config('kos.gateway.detail') }}</p>
        @endif
    </div>
    <div class="list-actions">
        @if ($unpaid->isNotEmpty())
            <a class="btn {{ $dokuReady ? 'btn-gold' : 'btn-outline' }}" href="{{ route('tenant.payments.online', $unpaid->first()) }}">
                {{ $dokuReady ? 'Bayar Online Sekarang' : 'Lihat Opsi Bayar Online' }}
            </a>
        @else
            <button class="btn btn-disabled" type="button" disabled>Tidak ada tagihan terbuka</button>
        @endif
    </div>
</div>

@if ($overdue->isNotEmpty())
    <div class="card alert-card">
        <div class="card-head">
            <h2>Tagihan terlambat</h2>
            <span class="badge badge-warning">{{ $overdue->count() }} periode</span>
        </div>
        <p class="notice">Transfer ke rekening pengelola di bawah, lalu unggah bukti pada blok tagihan yang sesuai. Pembayaran tercatat setelah pengelola memverifikasi.</p>
    </div>
@endif

<div class="card">
    <div class="card-head">
        <h2>Rekening transfer manual</h2>
    </div>
    <dl class="detail-list">
        <div><dt>Bank</dt><dd>{{ config('kos.bank.name') }}</dd></div>
        <div><dt>Nomor rekening</dt><dd>{{ config('kos.bank.account') }}</dd></div>
        <div><dt>Atas nama</dt><dd>{{ config('kos.bank.holder') }}</dd></div>
    </dl>
    <p class="notice">Cantumkan nama dan nomor kamar {{ $tenancy?->room?->code ?? 'Anda' }} pada berita transfer. Konfirmasi ke pengelola {{ config('kos.whatsapp_display') }} bila bukti belum diverifikasi lebih dari 1x24 jam.</p>
</div>

<div class="card">
    <div class="card-head">
        <h2>Daftar tagihan</h2>
        <span class="muted">{{ $payments->count() }} periode</span>
    </div>

    @if (! $tenancy)
        <p class="empty-state">Belum ada kontrak sewa aktif pada akun ini.</p>
    @elseif ($payments->isEmpty())
        <p class="empty-state">Belum ada tagihan yang diterbitkan pengelola.</p>
    @else
        @foreach ($payments as $payment)
            <div class="ticket-block">
                <div class="ticket-head">
                    <div>
                        <h3>Periode {{ $payment->periodLabel() }}</h3>
                        <small class="muted">
                            Jatuh tempo {{ $payment->due_date->translatedFormat('d M Y') }}
                            @if ($payment->isOverdue())
                                &middot; terlambat {{ $lateDays($payment) }} hari
                            @elseif (! $payment->isPaid())
                                &middot; {{ $lateDays($payment) * -1 }} hari lagi
                            @endif
                        </small>
                    </div>
                    <div class="list-actions">
                        <span class="price-sm">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                        <span class="badge badge-payment-{{ $payment->status }}">{{ $payment->statusLabel() }}</span>
                    </div>
                </div>

                @if ($payment->isOverdue())
                    <p class="notice">Lewat jatuh tempo {{ $lateDays($payment) }} hari. Unggah bukti transfer agar pengelola dapat memverifikasi.</p>
                @endif

                @if ($payment->admin_note)
                    <p class="notice">Catatan pengelola: {{ $payment->admin_note }}</p>
                @endif

                <p>
                    @if ($payment->proof)
                        <a class="link-gold" target="_blank" href="{{ asset('uploads/'.$payment->proof) }}">Lihat bukti transfer</a>
                    @else
                        <span class="muted">Belum ada bukti transfer.</span>
                    @endif
                </p>

                @if ($payment->status === 'lunas')
                    <span class="badge badge-lunas">
                        {{ $payment->isGatewayPaid() ? 'Lunas otomatis (DOKU)' : 'Terverifikasi pengelola' }}
                    </span>
                @else
                    @if ($payment->status === 'menunggu_verifikasi')
                        <p class="muted">Bukti sudah dikirim dan sedang diperiksa pengelola. Unggah ulang hanya jika berkas sebelumnya salah.</p>
                    @elseif ($dokuReady)
                        <div class="form-actions" style="margin-bottom:12px">
                            <a class="btn btn-primary btn-sm" href="{{ route('tenant.payments.online', $payment) }}">
                                Bayar Online via DOKU (QRIS / VA)
                            </a>
                        </div>
                    @endif
                    <form class="upload-form" method="POST" action="{{ route('tenant.payments.proof', $payment) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="field">
                            <label for="proof-{{ $payment->id }}">Bukti transfer (JPG, PNG, atau PDF, maks 4 MB)</label>
                            <input type="file" id="proof-{{ $payment->id }}" name="proof" accept=".jpg,.jpeg,.png,.pdf" required>
                        </div>
                        <button class="btn btn-gold btn-sm" type="submit">Unggah Bukti</button>
                    </form>
                    @if (! $dokuReady)
                        <p style="margin-top:10px">
                            <a class="link-gold" href="{{ route('tenant.payments.online', $payment) }}">Bayar online ({{ config('kos.gateway.note') }})</a>
                        </p>
                    @endif
                @endif
            </div>
        @endforeach
    @endif
</div>
@endsection
