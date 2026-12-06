@extends('layouts.panel')

@php
    $dokuReady = $dokuReady ?? app(\App\Services\DokuService::class)->isConfigured();
    $activeInvoice = $activeInvoice ?? $payment->gateway_invoice;
@endphp

@section('title', 'Pembayaran Online DOKU')
@section('heading', 'Pembayaran Online DOKU')
@section('subheading', $dokuReady
    ? 'Bayar tagihan sewa langsung melalui QRIS, Virtual Account bank, minimarket, atau PayLater.'
    : 'Kredensial pembayaran online belum diaktifkan pada server; tagihan dibayar lewat transfer manual.')

@section('content')
<div class="card gateway-card">
    <div>
        @if ($dokuReady)
            <span class="badge badge-lunas">Aktif &middot; QRIS &amp; Virtual Account</span>
            <h2>Pembayaran Online DOKU Checkout</h2>
            <p class="muted">
                Setelah memilih metode bayar (QRIS, Virtual Account, Indomaret/Alfamart, atau PayLater) dan menyelesaikan pembayaran,
                status tagihan akan berubah menjadi <strong>Lunas</strong> secara otomatis.
            </p>
        @else
            <span class="badge badge-maintenance">{{ config('kos.gateway.note') }}</span>
            <h2>{{ config('kos.gateway.label') }}</h2>
            <p class="muted">{{ config('kos.gateway.detail') }}</p>
        @endif
    </div>

    <div class="list-actions">
        @if ($payment->isPaid())
            <span class="badge badge-lunas">Tagihan Sudah Lunas</span>
        @elseif (! $dokuReady)
            <button class="btn btn-disabled" type="button" disabled>Bayar Sekarang</button>
        @elseif ($payment->status === 'menunggu_verifikasi')
            <button class="btn btn-disabled" type="button" disabled>Menunggu Verifikasi Manual</button>
        @else
            <form method="POST" action="{{ route('tenant.payments.doku.checkout', $payment) }}">
                @csrf
                <button class="btn btn-gold btn-lg" type="submit">
                    {{ $payment->hasActiveGatewayLink() ? 'Lanjutkan Pembayaran DOKU' : 'Bayar Sekarang via DOKU' }}
                </button>
            </form>
        @endif
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <h2>Rincian tagihan</h2>
            <span class="badge badge-payment-{{ $payment->status }}">{{ $payment->statusLabel() }}</span>
        </div>
        <dl class="detail-list">
            <div><dt>Periode</dt><dd>{{ $payment->periodLabel() }}</dd></div>
            <div><dt>Nominal</dt><dd><strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong></dd></div>
            <div><dt>Jatuh tempo</dt><dd>{{ $payment->due_date->translatedFormat('d F Y') }}</dd></div>
            <div><dt>Kamar</dt><dd>{{ $tenancy?->room?->code ?? 'Belum tercatat' }}</dd></div>
            @if ($activeInvoice)
                <div><dt>Invoice DOKU</dt><dd>{{ $activeInvoice }}</dd></div>
            @endif
            @if ($payment->hasActiveGatewayLink() && $payment->gateway_expired_at && ! $payment->isPaid())
                <div><dt>Batas sesi link</dt><dd>{{ $payment->gateway_expired_at->translatedFormat('d M Y, H:i') }} WIB</dd></div>
            @endif
        </dl>

        @if ($payment->isPaid())
            <p class="notice">Tagihan periode ini sudah tercatat lunas. Anda tidak perlu melakukan pembayaran ulang.</p>
        @elseif ($dokuReady && $payment->status !== 'menunggu_verifikasi')
            @if ($activeInvoice)
                <p class="notice" style="margin-bottom:14px">
                    Sudah menyelesaikan pembayaran di halaman DOKU? Tekan <strong>Cek Status Pembayaran</strong> untuk memperbarui status sekarang, atau buat sesi baru bila link sebelumnya sudah kedaluwarsa.
                </p>
                <div class="form-actions">
                    <form method="POST" action="{{ route('tenant.payments.doku.status', $payment) }}">
                        @csrf
                        <input type="hidden" name="invoice" value="{{ $activeInvoice }}">
                        <button class="btn btn-primary btn-sm" type="submit">Cek Status Pembayaran</button>
                    </form>

                    @if ($payment->hasActiveGatewayLink())
                        <form method="POST" action="{{ route('tenant.payments.doku.checkout', $payment) }}">
                            @csrf
                            <input type="hidden" name="new_session" value="1">
                            <button class="btn btn-outline btn-sm" type="submit">Buat Link Baru</button>
                        </form>
                    @endif
                </div>
            @else
                <p class="notice">Klik tombol <strong>Bayar Sekarang via DOKU</strong> di atas untuk membuka halaman pembayaran resmi DOKU.</p>
            @endif
        @elseif ($payment->status === 'menunggu_verifikasi')
            <p class="notice">Anda sudah mengunggah bukti transfer manual untuk periode ini. Tunggu hasil pemeriksaan pengelola.</p>
        @else
            <p class="notice">Pembayaran online belum aktif pada server saat ini. Gunakan transfer manual di bawah.</p>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h2>Metode pembayaran yang didukung</h2></div>
        <ul class="price-meta">
            <li><strong>QRIS</strong> &mdash; Scan dari seluruh aplikasi mobile banking &amp; e-wallet (segera aktif setelah review QRIS selesai).</li>
            <li><strong>Virtual Account Bank</strong> &mdash; BRI, BNI, BSI, BTN, CIMB Niaga, Permata, Danamon, Maybank, BJB, BNC, Sinarmas, DOKU VA.</li>
            <li><strong>Minimarket</strong> &mdash; Pembayaran tunai di gerai Indomaret &amp; Alfa Group (Alfamart / Alfamidi).</li>
            <li><strong>PayLater</strong> &mdash; Akulaku PayLater.</li>
        </ul>
        <p class="muted" style="margin-top:12px">
            Verifikasi berjalan otomatis melalui sistem webhook DOKU tanpa perlu mengunggah bukti bayar.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Alternatif transfer manual</h2></div>
    <ol class="plain-list ordered">
        <li>Transfer ke rekening {{ config('kos.bank.name') }} {{ config('kos.bank.account') }} atas nama {{ config('kos.bank.holder') }}.</li>
        <li>Cantumkan nomor kamar {{ $tenancy?->room?->code ?? 'Anda' }} pada berita transfer.</li>
        <li>Unggah bukti transfer pada halaman tagihan, lalu tunggu verifikasi pengelola.</li>
    </ol>
    <div class="form-actions" style="margin-top:18px">
        <a class="btn btn-outline" href="{{ route('tenant.payments') }}">Kembali ke halaman tagihan</a>
        <a class="btn btn-ghost" target="_blank" rel="noopener"
           href="https://wa.me/{{ config('kos.whatsapp') }}?text={{ rawurlencode('Halo, saya ingin menanyakan pembayaran tagihan '.$payment->periodLabel().' di Kos Grahayana.') }}">
            Tanya pengelola via WhatsApp
        </a>
    </div>
</div>
@endsection
