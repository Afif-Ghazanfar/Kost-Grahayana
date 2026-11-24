@extends('layouts.panel')

@section('title', 'Penghuni & Kontrak')
@section('heading', 'Penghuni & Kontrak Sewa')
@section('subheading', 'Data penghuni, kontrak aktif, dan pemantauan masa sewa berakhir.')

@section('content')
<div class="stat-grid">
    <div class="stat-card">
        <span>Penghuni terdata</span>
        <strong>{{ $residents }}</strong>
        <small>akun dengan peran penghuni</small>
    </div>
    <div class="stat-card">
        <span>Kontrak aktif</span>
        <strong>{{ $tenancies->where('status', 'aktif')->count() }}</strong>
        <small>{{ $tenancies->where('status', 'selesai')->count() }} kontrak selesai</small>
    </div>
    <div class="stat-card">
        <span>Berakhir dalam 7 hari</span>
        <strong>{{ $endingSoon->count() }}</strong>
        <small>perlu konfirmasi perpanjangan</small>
    </div>
    <div class="stat-card">
        <span>Kamar dapat disewakan</span>
        <strong>{{ $availableRooms->count() }}</strong>
        <small>berstatus tersedia atau booking</small>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head"><h2>Tambah penghuni baru</h2></div>
        <form method="POST" action="{{ route('admin.tenants.store') }}">
            @csrf
            <div class="field">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" maxlength="80" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="120" value="{{ old('email') }}" required>
            </div>
            <div class="field">
                <label for="phone">Nomor WhatsApp</label>
                <input type="text" id="phone" name="phone" maxlength="20" value="{{ old('phone') }}"
                       placeholder="0812xxxxxxx" required>
            </div>
            <div class="field">
                <label for="password">Kata sandi awal</label>
                <input type="text" id="password" name="password" minlength="6" maxlength="40" value="password" required>
                <small class="muted">Sampaikan kata sandi ini ke penghuni; ia dapat menggantinya setelah masuk.</small>
            </div>
            <button class="btn btn-gold" type="submit">Simpan Penghuni</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head"><h2>Buat kontrak sewa</h2></div>
        @if ($availableRooms->isEmpty())
            <p class="empty-state">Semua kamar berstatus terisi. Akhiri kontrak yang sudah selesai, atau tambahkan kamar baru di halaman Data Kamar sebelum membuat kontrak.</p>
        @elseif ($tenants->isEmpty())
            <p class="empty-state">Belum ada akun penghuni. Isi formulir Tambah penghuni baru lebih dulu, lalu buat kontraknya di sini.</p>
        @else
            <form method="POST" action="{{ route('admin.tenants.tenancy.store') }}">
                @csrf
                <div class="field">
                    <label for="user_id">Penghuni</label>
                    <select id="user_id" name="user_id" required>
                        @foreach ($tenants as $tenant)
                            <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="room_id">Kamar</label>
                    <select id="room_id" name="room_id" required>
                        @foreach ($availableRooms as $room)
                            <option value="{{ $room->id }}">{{ $room->code }} &middot; {{ $room->type }} &middot; Rp {{ number_format((float) $room->price, 0, ',', '.') }}</option>
                        @endforeach
                    </select>
                    <small class="muted">Kamar berubah menjadi terisi dan tagihan periode pertama terbit otomatis.</small>
                </div>
                <div class="row-2">
                    <div class="field">
                        <label for="start_date">Mulai sewa</label>
                        <input type="date" id="start_date" name="start_date" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="field">
                        <label for="duration_months">Durasi (bulan)</label>
                        <input type="number" id="duration_months" name="duration_months" value="6" min="1" max="24" required>
                    </div>
                </div>
                <button class="btn btn-gold" type="submit">Simpan Kontrak</button>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Daftar kontrak sewa ({{ $tenancies->count() }})</h2>
    </div>
    <table class="data-table">
        <thead>
            <tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Tarif</th><th>Status</th><th>Sisa Hari</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($tenancies as $tenancy)
                <tr>
                    <td>
                        {{ $tenancy->user->name }}
                        <small class="muted">{{ $tenancy->user->phone }}</small>
                    </td>
                    <td>{{ $tenancy->room->code }}</td>
                    <td class="nowrap">{{ $tenancy->start_date->translatedFormat('d M Y') }} — {{ $tenancy->end_date->translatedFormat('d M Y') }}</td>
                    <td class="nowrap">Rp {{ number_format((float) $tenancy->monthly_price, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge badge-{{ $tenancy->status === 'aktif' ? 'tersedia' : 'terisi' }}">{{ ucfirst($tenancy->status) }}</span>
                        @if ($tenancy->status === 'aktif' && $tenancy->daysLeft() <= 7 && $tenancy->daysLeft() >= 0)
                            <span class="badge badge-warning">H-{{ $tenancy->daysLeft() }}</span>
                        @endif
                    </td>
                    <td class="nowrap">{{ $tenancy->status === 'aktif' ? $tenancy->daysLeft().' hari' : '—' }}</td>
                    <td class="nowrap">
                        @if ($tenancy->status === 'aktif')
                            <form method="POST" action="{{ route('admin.tenants.tenancy.end', $tenancy) }}"
                                  onsubmit="return confirm('Akhiri kontrak {{ $tenancy->user->name }}? Kamar {{ $tenancy->room->code }} kembali berstatus tersedia.');">
                                @csrf @method('PATCH')
                                <button class="btn btn-outline btn-sm" type="submit">Akhiri Kontrak</button>
                            </form>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <p class="empty-state">Belum ada kontrak sewa. Tambahkan penghuni dan pastikan ada kamar yang belum terisi, lalu buat kontrak lewat formulir Buat kontrak sewa di atas.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
