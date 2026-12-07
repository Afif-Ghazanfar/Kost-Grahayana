@extends('layouts.panel')

@section('title', 'Validasi Reservasi')
@section('heading', 'Validasi Reservasi')
@section('subheading', 'Setujui atau tolak pengajuan sewa; status kamar menyesuaikan otomatis.')

@section('content')
<div class="card">
    <div class="card-head">
        <h2>Daftar pengajuan ({{ $reservations->count() }})</h2>
        <form method="GET" class="inline-actions">
            <label for="filter-status" class="muted">Status</label>
            <select id="filter-status" name="status" aria-label="Filter status pengajuan" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <p class="notice">Baris keputusan hanya muncul untuk pengajuan berstatus menunggu. Menyetujui membuat kontrak aktif, tagihan periode pertama, dan mengubah kamar menjadi terisi.</p>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th><th>Calon Penyewa</th><th>Kamar</th><th>Mulai</th><th>Durasi</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $reservation)
                    <tr>
                        <td><strong>{{ $reservation->code }}</strong></td>
                        <td>
                            {{ $reservation->name }}
                            <small class="muted">{{ $reservation->phone }}</small>
                        </td>
                        <td>{{ $reservation->room->code }} &middot; {{ $reservation->room->type }}</td>
                        <td class="nowrap">{{ $reservation->start_date->translatedFormat('d M Y') }}</td>
                        <td class="nowrap">{{ $reservation->duration_months }} bulan</td>
                        <td>
                            <span class="badge badge-reservation-{{ $reservation->status }}">{{ $reservation->statusLabel() }}</span>
                            @if ($reservation->admin_note)
                                <small class="muted">Catatan: {{ $reservation->admin_note }}</small>
                            @endif
                        </td>
                    </tr>
                    @if ($reservation->status === 'menunggu')
                        <tr class="note-row">
                            <td colspan="6">
                                <form method="POST" action="{{ route('admin.reservations.decide', $reservation) }}" class="decision-form"
                                      onsubmit="return event.submitter && event.submitter.value === 'ditolak' ? confirm('Tolak pengajuan {{ $reservation->code }} dari {{ $reservation->name }}? Kamar kembali berstatus tersedia.') : true;">
                                    @csrf @method('PATCH')
                                    <div class="field">
                                        <label for="note-{{ $reservation->id }}">Keputusan untuk {{ $reservation->code }}</label>
                                        <input type="text" id="note-{{ $reservation->id }}" name="admin_note" maxlength="255"
                                               placeholder="Catatan untuk calon penyewa, tampil di halaman lacak reservasi (opsional)">
                                    </div>
                                    <div class="inline-actions">
                                        <button class="btn btn-gold btn-sm" name="decision" value="disetujui" type="submit">Setujui &amp; buat kontrak</button>
                                        <button class="btn btn-danger btn-sm" name="decision" value="ditolak" type="submit">Tolak pengajuan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="6">
                            <p class="empty-state">Tidak ada pengajuan pada filter ini. Pilih Semua status untuk melihat pengajuan yang sudah diputuskan, atau tunggu pengajuan baru yang masuk dari halaman katalog kamar.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
