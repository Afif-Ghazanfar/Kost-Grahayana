@extends('layouts.panel')

@section('title', 'Kelola Pengguna')
@section('heading', 'Kelola Pengguna')
@section('subheading', 'Tambah akun baru, ubah data, atur peran, dan aktifkan atau nonaktifkan akses masuk.')

@section('content')
@php
    $hasActiveColumn = $hasActiveColumn ?? true;
@endphp
<div class="stat-grid">
    <div class="stat-card">
        <span>Total akun</span>
        <strong>{{ $stats['total'] }}</strong>
        <small>{{ $stats['admin'] }} admin, {{ $stats['penghuni'] }} penghuni, {{ $stats['tamu'] }} calon penyewa</small>
    </div>
    <div class="stat-card">
        <span>Akun aktif</span>
        <strong>{{ $stats['aktif'] }}</strong>
        <small>dapat masuk sesuai peran</small>
    </div>
    <div class="stat-card">
        <span>Akun nonaktif</span>
        <strong>{{ $stats['nonaktif'] }}</strong>
        <small>akses masuk diblokir sementara</small>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Cari dan saring akun</h2>
    </div>
    <form method="GET" action="{{ route('admin.users.index') }}">
        <div class="row-3">
            <div class="field">
                <label for="q">Kata kunci</label>
                <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}"
                       placeholder="Nama, email, atau nomor WhatsApp">
            </div>
            <div class="field">
                <label for="role">Peran</label>
                <select id="role" name="role">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['role'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status akun</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary btn-sm" type="submit">Terapkan Filter</button>
            @if (filled($filters['q'] ?? null) || filled($filters['role'] ?? null) || filled($filters['status'] ?? null))
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.users.index') }}">Reset Filter</a>
            @endif
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <h2>Daftar pengguna ({{ $users->total() }})</h2>
        <a class="btn btn-gold btn-sm" href="{{ route('admin.users.create') }}">Tambah Pengguna</a>
    </div>

    @if ($hasActiveColumn)
        <p class="notice">Mengubah peran pada kolom Ubah Peran langsung tersimpan ke database. Menonaktifkan akun otomatis mengeluarkan sesi pengguna jika sedang masuk.</p>
    @else
        <p class="notice">Migrasi database untuk kolom status aktif (is_active) belum dijalankan di server ini, sehingga semua akun dianggap aktif. Jalankan php artisan migrate untuk mengaktifkan tombol Nonaktifkan/Aktifkan.</p>
    @endif

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>WhatsApp</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Ubah Peran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $account)
                    @php
                        $isSelf = $account->id === auth()->id();
                        $isActive = $account->isActive();
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $account->name }}</strong>
                            <small class="muted">{{ $account->email }}</small>
                        </td>
                        <td class="nowrap">{{ $account->phone ?: 'Belum diisi' }}</td>
                        <td>
                            <span class="badge {{ $account->isAdmin() ? 'badge-terisi' : ($account->isPenghuni() ? 'badge-tersedia' : 'badge-booking') }}">
                                {{ $account->roleLabel() }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $isActive ? 'badge-tersedia' : 'badge-dibatalkan' }}">
                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.role', $account) }}" class="inline-actions">
                                @csrf @method('PATCH')
                                <select name="role"
                                        aria-label="Ubah peran {{ $account->name }}, saat ini {{ $account->roleLabel() }}"
                                        onchange="this.form.submit()"
                                        @disabled($isSelf)>
                                    @foreach ($roles as $key => $label)
                                        <option value="{{ $key }}" @selected($account->role === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="nowrap">
                            <div class="inline-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.users.edit', $account) }}">Ubah</a>
                                @if ($isSelf)
                                    <span class="muted">Akun Anda</span>
                                @elseif (! $hasActiveColumn)
                                    <button class="btn btn-outline btn-sm btn-disabled" type="button" disabled title="Jalankan migrasi database terlebih dahulu">Nonaktifkan</button>
                                @else
                                    <form method="POST" action="{{ route('admin.users.status', $account) }}" class="inline-actions"
                                          @if ($isActive)
                                              onsubmit="return confirm('Nonaktifkan akun {{ $account->name }}? Pengguna tidak akan bisa masuk hingga diaktifkan kembali.');"
                                          @endif>
                                        @csrf @method('PATCH')
                                        <button class="btn {{ $isActive ? 'btn-danger' : 'btn-outline' }} btn-sm" type="submit">
                                            {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <p class="empty-state">Tidak ada pengguna yang cocok dengan filter saat ini. Pilih Reset Filter untuk melihat seluruh akun, atau klik Tambah Pengguna untuk membuat akun baru.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <nav class="pagination-bar" aria-label="Navigasi halaman pengguna">
            <span class="muted">Menampilkan {{ $users->firstItem() }} sampai {{ $users->lastItem() }} dari {{ $users->total() }} akun</span>
            <div class="inline-actions">
                @if ($users->onFirstPage())
                    <span class="btn btn-outline btn-sm btn-disabled" aria-disabled="true">Sebelumnya</span>
                @else
                    <a class="btn btn-outline btn-sm" href="{{ $users->previousPageUrl() }}">Sebelumnya</a>
                @endif

                @if ($users->hasMorePages())
                    <a class="btn btn-outline btn-sm" href="{{ $users->nextPageUrl() }}">Berikutnya</a>
                @else
                    <span class="btn btn-outline btn-sm btn-disabled" aria-disabled="true">Berikutnya</span>
                @endif
            </div>
        </nav>
    @endif
</div>
@endsection
