@extends('layouts.panel')

@section('title', $room->exists ? 'Ubah Kamar' : 'Tambah Kamar')
@section('heading', $room->exists ? 'Ubah Kamar '.$room->code : 'Tambah Kamar Baru')
@section('subheading', 'Lengkapi data kamar beserta foto dan fasilitasnya.')

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}">
    @csrf
    @if ($room->exists)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-head">
            <h2>Identitas kamar</h2>
        </div>
        <div class="row-2">
            <div class="field">
                <label for="code">Kode kamar</label>
                <input type="text" id="code" name="code" value="{{ old('code', $room->code) }}"
                       placeholder="A-09" maxlength="10" required>
                <small class="muted">Dipakai di katalog, invoice, dan pencarian. Maksimal 10 karakter.</small>
            </div>
            <div class="field">
                <label for="name">Nama kamar</label>
                <input type="text" id="name" name="name" value="{{ old('name', $room->name) }}"
                       placeholder="Kamar A-09" maxlength="60" required>
            </div>
        </div>

        <div class="row-3">
            <div class="field">
                <label for="type">Tipe kamar</label>
                <select id="type" name="type" required>
                    @foreach (\App\Models\Room::TYPES as $type)
                        <option value="{{ $type }}" @selected(old('type', $room->type) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="size_m2">Luas (m&sup2;)</label>
                <input type="number" id="size_m2" name="size_m2" min="1" max="200"
                       value="{{ old('size_m2', $room->size_m2) }}" placeholder="12">
            </div>
            <div class="field">
                <label for="status">Status kamar</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\Room::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $room->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Tarif, fasilitas, dan foto</h2>
        </div>
        <div class="field">
            <label for="price">Tarif per bulan (Rp)</label>
            <input type="number" id="price" name="price" step="50000" min="0"
                   value="{{ old('price', $room->price) }}" placeholder="1600000" required>
        </div>

        <div class="field">
            <label for="facilities">Fasilitas (pisahkan dengan koma)</label>
            <input type="text" id="facilities" name="facilities" maxlength="500"
                   value="{{ old('facilities', $room->facilities) }}"
                   placeholder="Kasur 100x200, Lemari, Meja, Kamar Mandi Dalam">
            <small class="muted">Setiap fasilitas tampil sebagai label pada halaman katalog kamar.</small>
        </div>

        <div class="field">
            <label for="description">Deskripsi</label>
            <textarea id="description" name="description" rows="4" maxlength="1000"
                      placeholder="Kamar menghadap timur, lantai dua, dekat dapur bersama.">{{ old('description', $room->description) }}</textarea>
        </div>

        <div class="field">
            <label for="photo">Foto kamar (opsional)</label>
            <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
            @if ($room->photo)
                <small class="muted">Foto saat ini: {{ $room->photo }}. Unggah berkas baru untuk menggantinya.</small>
            @else
                <small class="muted">Format JPG, PNG, atau WebP, maksimal 4 MB.</small>
            @endif
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-gold" type="submit">{{ $room->exists ? 'Simpan Perubahan' : 'Simpan Kamar' }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.rooms.index') }}">Batal</a>
    </div>
</form>
@endsection
