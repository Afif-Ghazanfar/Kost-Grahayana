@extends('layouts.panel')

@section('title', 'Tiket Keluhan')
@section('heading', 'Tiket Keluhan Fasilitas')
@section('subheading', 'Perbarui status penanganan: Pending, Diproses, Selesai.')

@section('content')
<div class="card">
    <div class="card-head">
        <h2>Daftar tiket ({{ $tickets->count() }})</h2>
        <form method="GET" class="inline-actions">
            <label for="filter-status" class="muted">Status</label>
            <select id="filter-status" name="status" aria-label="Filter status tiket" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @forelse ($tickets as $ticket)
        <div class="ticket-block">
            <div class="ticket-head">
                <div>
                    <strong>{{ $ticket->title }}</strong>
                    <small class="muted">
                        {{ $ticket->code }} &middot; {{ $ticket->user->name }}
                        &middot; {{ $ticket->room?->code ?? 'tanpa kamar' }}
                        &middot; {{ $ticket->category }}
                        &middot; {{ $ticket->created_at->translatedFormat('d M Y H:i') }}
                    </small>
                </div>
                <span class="badge badge-ticket-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
            </div>
            <p class="ticket-desc">{{ $ticket->description }}</p>
            @if ($ticket->photo)
                <a class="link-gold" target="_blank" href="{{ asset('uploads/'.$ticket->photo) }}">Lihat foto laporan</a>
            @endif

            <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="decision-form">
                @csrf @method('PATCH')
                <div class="field">
                    <label for="status-{{ $ticket->id }}">Status penanganan</label>
                    <select id="status-{{ $ticket->id }}" name="status" required>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected($ticket->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="note-{{ $ticket->id }}">Catatan tindak lanjut</label>
                    <input type="text" id="note-{{ $ticket->id }}" name="admin_note" maxlength="500"
                           value="{{ $ticket->admin_note }}" placeholder="Contoh: teknisi dijadwalkan Selasa pagi">
                    <small class="muted">Catatan tampil di halaman laporan penghuni.</small>
                </div>
                <div class="inline-actions">
                    <button class="btn btn-primary btn-sm" type="submit">Simpan perubahan</button>
                    @if ($ticket->status === 'selesai')
                        <span class="badge badge-ticket-selesai">Ditutup {{ $ticket->resolved_at?->translatedFormat('d M Y') }}</span>
                    @endif
                </div>
            </form>
        </div>
    @empty
        <p class="empty-state">Tidak ada tiket pada filter ini. Laporan yang dikirim penghuni lewat halaman Laporan Kerusakan muncul otomatis di sini; pilih Semua status untuk melihat tiket yang sudah selesai.</p>
    @endforelse
</div>
@endsection
