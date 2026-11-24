@extends('layouts.panel')

@section('title', 'Opsi Pembayaran Online')
@section('heading', 'Opsi Pembayaran Online')
@section('subheading', 'Pembayaran daring belum aktif; tagihan tetap dibayar lewat transfer manual.')

@section('content')
<div class="card gateway-card">
    <div>
        <span class="badge badge-maintenance">{{ config('kos.gateway.note') }}</span>
        <h2>{{ config('kos.gateway.label') }}</h2>
        <p class="muted">{{ config('kos.gateway.detail') }}</p>
        <p class="muted">{{ config('kos.gateway.provider') }}.</p>
    </div>
    <button class="btn btn-disabled" type="button" disabled>Bayar Sekarang</button>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <h2>Tagihan yang dituju</h2>
            <span class="badge badge-payment-{{ $payment->status }}">{{ $payment->statusLabel() }}</span>
        </div>
        <dl class="detail-list">
            <div><dt>Periode</dt><dd>{{ $payment->periodLabel() }}</dd></div>
            <div><dt>Nominal</dt><dd>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</dd></div>
            <div><dt>Jatuh tempo</dt><dd>{{ $payment->due_date->translatedFormat('d F Y') }}</dd></div>
            <div><dt>Kamar</dt><dd>{{ $tenancy?->room?->code ?? '—' }}</dd></div>
        </dl>
        <p class="notice">Halaman ini hanya menampilkan opsi pembayaran daring yang belum tersedia. Tidak ada transaksi yang dijalankan di sini.</p>
    </div>

    <div class="card">
        <div class="card-head"><h2>Yang akan tersedia</h2></div>
        <ul class="type-list">
            @foreach (config('kos.gateway.plan') as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
        <p class="muted" style="margin-top:12px">
            Selama gateway belum aktif, tidak ada biaya tambahan maupun potongan dari kanal pembayaran daring.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Cara membayar sekarang</h2></div>
    <ol class="plain-list ordered">
        <li>Transfer ke rekening {{ config('kos.bank.name') }} {{ config('kos.bank.account') }} atas nama {{ config('kos.bank.holder') }}.</li>
        <li>Cantumkan nomor kamar {{ $tenancy?->room?->code ?? 'Anda' }} pada berita transfer.</li>
        <li>Unggah bukti transfer pada halaman tagihan, lalu tunggu verifikasi pengelola.</li>
    </ol>
    <p style="margin-top:18px">
        <a class="btn btn-gold" href="{{ route('tenant.payments') }}">Kembali ke halaman tagihan</a>
        <a class="btn btn-outline" style="margin-left:8px" target="_blank" rel="noopener"
           href="https://wa.me/{{ config('kos.whatsapp') }}?text={{ rawurlencode('Halo, saya ingin menanyakan pembayaran tagihan '.$payment->periodLabel().' di Kos Grahayana.') }}">
            Tanya pengelola
        </a>
    </p>
</div>
@endsection
