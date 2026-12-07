@extends('layouts.panel')

@section('title', 'Data Kamar')
@section('heading', 'Data Kamar')
@section('subheading', 'Kelola data kamar, foto, tarif, fasilitas, dan status hunian.')

@section('content')
<div class="card">
    <div class="card-head">
        <h2>Daftar kamar ({{ $rooms->count() }})</h2>
        <a class="btn btn-gold btn-sm" href="{{ route('admin.rooms.create') }}">Tambah Kamar</a>
    </div>

    <p class="notice">Kolom Ubah Status langsung tersimpan saat dipilih dan memakai alur yang sama dengan reservasi: tersedia, booking, lalu terisi. Perubahan di sini tidak menyentuh kontrak atau tagihan yang sudah ada.</p>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th><th>Nama</th><th>Tipe</th><th>Tarif/bulan</th><th>Fasilitas</th>
                    <th>Status</th><th>Ubah Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td><strong>{{ $room->code }}</strong></td>
                        <td>{{ $room->name }}</td>
                        <td>{{ $room->type }}</td>
                        <td class="nowrap">Rp {{ number_format((float) $room->price, 0, ',', '.') }}</td>
                        <td class="wrap">{{ implode(', ', $room->facilityList()) ?: 'Belum ada fasilitas tercatat' }}</td>
                        <td><span class="{{ $room->statusClass() }}">{{ $room->statusLabel() }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('admin.rooms.status', $room) }}" class="inline-actions">
                                @csrf @method('PATCH')
                                <select id="status-{{ $room->id }}" name="status"
                                        aria-label="Ubah status kamar {{ $room->code }}, saat ini {{ $room->statusLabel() }}"
                                        title="Perubahan langsung tersimpan"
                                        onchange="this.form.submit()">
                                    @foreach (\App\Models\Room::STATUSES as $key => $label)
                                        <option value="{{ $key }}" @selected($room->status === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="nowrap">
                            <div class="inline-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.rooms.edit', $room) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" class="inline-actions"
                                      onsubmit="return confirm('Hapus kamar {{ $room->code }}? Reservasi dan kontrak yang terkait ikut terhapus.');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <p class="empty-state">Belum ada kamar terdaftar. Pilih Tambah Kamar untuk mengisi kode, tipe, tarif, dan fasilitas kamar pertama, lalu atur statusnya dari kolom Ubah Status.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
