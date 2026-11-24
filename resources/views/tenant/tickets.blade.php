@extends('layouts.panel')

@section('title', 'Laporan Kerusakan')
@section('heading', 'Laporan Kerusakan Fasilitas')
@section('subheading', 'Tulis laporan sedetail mungkin; setiap laporan mendapat tiket dengan status Pending, Diproses, atau Selesai.')

@section('content')
@php
    $statusNote = [
        'pending' => 'Laporan diterima, menunggu pemeriksaan pengelola.',
        'diproses' => 'Perbaikan sedang dikerjakan pengelola.',
        'selesai' => 'Perbaikan selesai. Hubungi pengelola bila kerusakan muncul lagi.',
    ];
@endphp

@if ($ticket)
    <div class="card alert-card">
        <div class="card-head">
            <h2>Detail {{ $ticket->code }}</h2>
            <span class="badge badge-ticket-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
        </div>
        <p class="notice">{{ $statusNote[$ticket->status] ?? $ticket->statusLabel() }} Dikirim {{ $ticket->created_at->translatedFormat('d F Y H:i') }}.</p>
        <dl class="detail-list">
            <div><dt>Judul</dt><dd>{{ $ticket->title }}</dd></div>
            <div><dt>Kategori</dt><dd>{{ $ticket->category }}</dd></div>
            <div><dt>Kamar</dt><dd>{{ $ticket->room?->code ?? '-' }}</dd></div>
            <div><dt>Deskripsi</dt><dd>{{ $ticket->description }}</dd></div>
            <div><dt>Catatan pengelola</dt><dd>{{ $ticket->admin_note ?: 'Belum ada tindak lanjut.' }}</dd></div>
            <div><dt>Selesai pada</dt><dd>{{ $ticket->resolved_at?->translatedFormat('d F Y H:i') ?? '-' }}</dd></div>
        </dl>
        @if ($ticket->photo)
            <a class="link-gold" target="_blank" href="{{ asset('uploads/'.$ticket->photo) }}">Lihat foto laporan</a>
        @endif
    </div>
@elseif (request()->filled('ticket'))
    <p class="empty-state">Laporan tidak ditemukan pada akun ini.</p>
@endif

<div class="two-col">
    <div class="card">
        <div class="card-head"><h2>Buat laporan baru</h2></div>
        <form method="POST" action="{{ route('tenant.tickets.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="title">Judul laporan</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" placeholder="Contoh: keran kamar mandi menetes" required>
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <select id="category" name="category" required>
                    @foreach (\App\Models\MaintenanceTicket::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="description">Deskripsi kerusakan</label>
                <textarea id="description" name="description" rows="4" placeholder="Sebutkan lokasi, sejak kapan, dan kondisi terakhir." required>{{ old('description') }}</textarea>
            </div>
            <div class="field">
                <label for="photo">Foto pendukung (opsional)</label>
                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png">
                <small class="muted">Format JPG atau PNG, maksimal 4 MB.</small>
            </div>
            <button class="btn btn-gold" type="submit">Kirim Laporan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Riwayat laporan</h2>
            @if ($tenancy)
                <span class="muted">Kamar {{ $tenancy->room->code }}</span>
            @endif
        </div>
        @forelse ($tickets as $item)
            <a class="list-row list-link {{ $ticket && $ticket->id === $item->id ? 'selected' : '' }}"
               href="{{ route('tenant.tickets', ['ticket' => $item->id]) }}">
                <div>
                    <strong>{{ $item->title }}</strong>
                    <small>{{ $item->code }} &middot; {{ $item->category }} &middot; {{ $item->created_at->translatedFormat('d M Y') }}</small>
                    <small>{{ $statusNote[$item->status] ?? $item->statusLabel() }}</small>
                </div>
                <span class="badge badge-ticket-{{ $item->status }}">{{ $item->statusLabel() }}</span>
            </a>
        @empty
            <p class="empty-state">Belum ada laporan yang dikirim.</p>
        @endforelse
    </div>
</div>
@endsection
