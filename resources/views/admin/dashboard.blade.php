@extends('layouts.panel')

@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Pengelola')
@section('subheading', 'Angka ringkas di atas, antrean tindak lanjut di bawah.')

@section('content')
{{-- Lapis 1: ringkasan angka --}}
<div class="stat-grid">
    <div class="stat-card">
        <span>Okupansi</span>
        <strong>{{ $stats['okupansi'] }}%</strong>
        <small>{{ $stats['terisi'] }} dari {{ $rooms->count() }} kamar terisi</small>
    </div>
    <div class="stat-card">
        <span>Kamar tersedia</span>
        <strong>{{ $stats['tersedia'] }}</strong>
        <small>{{ $stats['booking'] }} kamar berstatus booking</small>
    </div>
    <div class="stat-card">
        <span>Pendapatan bulan ini</span>
        <strong>Rp {{ number_format((float) $stats['pendapatan'], 0, ',', '.') }}</strong>
        <small>pembayaran terverifikasi periode {{ now()->translatedFormat('F Y') }}</small>
    </div>
    <div class="stat-card">
        <span>Tagihan belum lunas</span>
        <strong>{{ $stats['tagihan_tertunggak'] }}</strong>
        <small>belum dibayar atau ditolak &middot; {{ $stats['penghuni'] }} penghuni terdata</small>
    </div>
</div>

{{-- Lapis 2: antrean kerja --}}
<div class="card">
    <div class="card-head">
        <h2>Antrean kerja</h2>
        <span class="muted">Urut dari yang paling menahan proses</span>
    </div>

    <div class="ticket-block">
        <div class="ticket-head">
            <div>
                <strong>Reservasi menunggu validasi</strong>
                <small class="muted">Setujui untuk membuat kontrak dan tagihan periode pertama; tolak untuk mengembalikan kamar ke tersedia.</small>
            </div>
            <span class="badge badge-menunggu">{{ $pendingReservations->count() }}</span>
        </div>
        @forelse ($pendingReservations as $reservation)
            <div class="list-row">
                <div>
                    <strong>{{ $reservation->name }}</strong>
                    <small>
                        {{ $reservation->code }} &middot; kamar {{ $reservation->room->code }}
                        &middot; mulai {{ $reservation->start_date->translatedFormat('d M Y') }}
                        &middot; {{ $reservation->duration_months }} bulan
                    </small>
                </div>
                <div class="list-actions">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.reservations.index') }}">Tinjau</a>
                    <form method="POST" action="{{ route('admin.reservations.decide', $reservation) }}" class="inline-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="decision" value="disetujui">
                        <button class="btn btn-gold btn-sm" type="submit">Setujui</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="empty-state">Tidak ada pengajuan menunggu. Semua pengajuan yang masuk sudah diputuskan.</p>
        @endforelse
    </div>

    <div class="ticket-block">
        <div class="ticket-head">
            <div>
                <strong>Pembayaran menunggu verifikasi</strong>
                <small class="muted">Cek nominal dan rekening tujuan sebelum menandai lunas; tolak bila bukti tidak sesuai.</small>
            </div>
            <span class="badge badge-payment-menunggu_verifikasi">{{ $pendingPayments->count() }}</span>
        </div>
        @forelse ($pendingPayments as $payment)
            <div class="list-row">
                <div>
                    <strong>{{ $payment->user->name }}</strong>
                    <small>
                        kamar {{ $payment->tenancy->room->code }}
                        &middot; periode {{ $payment->periodLabel() }}
                        &middot; Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                    </small>
                </div>
                <div class="list-actions">
                    @if ($payment->proof)
                        <a class="btn btn-outline btn-sm" target="_blank" href="{{ asset('uploads/'.$payment->proof) }}">Lihat bukti</a>
                    @endif
                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="inline-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="decision" value="lunas">
                        <button class="btn btn-gold btn-sm" type="submit">Tandai Lunas</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="empty-state">Tidak ada bukti pembayaran menunggu. Semua transfer yang diunggah sudah diverifikasi.</p>
        @endforelse
    </div>

    <div class="ticket-block">
        <div class="ticket-head">
            <div>
                <strong>Keluhan fasilitas terbuka</strong>
                <small class="muted">Naikkan ke Diproses saat teknisi dijadwalkan, ke Selesai setelah perbaikan dikonfirmasi penghuni.</small>
            </div>
            <span class="badge badge-ticket-pending">{{ $openTickets->count() }}</span>
        </div>
        @forelse ($openTickets as $ticket)
            <div class="list-row">
                <div>
                    <strong>{{ $ticket->title }}</strong>
                    <small>
                        {{ $ticket->code }} &middot; {{ $ticket->user->name }}
                        &middot; {{ $ticket->room?->code ?? 'tanpa kamar' }}
                        &middot; {{ $ticket->category }}
                    </small>
                </div>
                <div class="list-actions">
                    <span class="badge badge-ticket-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.tickets.index') }}">Tindak lanjut</a>
                </div>
            </div>
        @empty
            <p class="empty-state">Tidak ada keluhan terbuka. Laporan baru muncul di sini begitu penghuni mengirimnya.</p>
        @endforelse
    </div>

    <div class="ticket-block">
        <div class="ticket-head">
            <div>
                <strong>Kontrak berakhir dalam 7 hari</strong>
                <small class="muted">Email pengingat otomatis dikirim ke Gmail penghuni pada H-7, H-3, dan H-1 pukul 07.00 WIB.</small>
            </div>
            <div class="list-actions">
                <span class="badge badge-warning">{{ $endingSoon->count() }}</span>
                <form method="POST" action="{{ route('admin.reminders.send') }}">
                    @csrf
                    <button class="btn btn-outline btn-sm" type="submit">Kirim Pengingat Sekarang</button>
                </form>
            </div>
        </div>
        @forelse ($endingSoon as $tenancy)
            <div class="list-row">
                <div>
                    <strong>{{ $tenancy->user->name }}</strong>
                    <small>
                        kamar {{ $tenancy->room->code }}
                        &middot; berakhir {{ $tenancy->end_date->translatedFormat('d M Y') }}
                        &middot; sisa {{ $tenancy->daysLeft() }} hari
                        @if ($tenancy->last_reminded_at)
                            &middot; email terkirim {{ $tenancy->last_reminded_at->translatedFormat('d M H:i') }}
                        @endif
                    </small>
                </div>
                <a class="btn btn-outline btn-sm" href="{{ route('admin.tenants.index') }}">Buka kontrak</a>
            </div>
        @empty
            <p class="empty-state">Tidak ada kontrak yang berakhir pekan ini.</p>
        @endforelse
    </div>
</div>
@endsection
