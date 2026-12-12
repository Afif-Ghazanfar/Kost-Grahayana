@extends('layouts.panel')

@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('heading', $user->exists ? 'Ubah Pengguna: '.$user->name : 'Tambah Pengguna Baru')
@section('subheading', 'Atur identitas akun, peran akses, kata sandi, dan status keaktifan.')

@section('content')
<form method="POST"
      action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf
    @if ($user->exists)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-head">
            <h2>Data akun</h2>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" maxlength="80"
                       value="{{ old('name', $user->name) }}" placeholder="Nama lengkap pengguna" required>
                @error('name')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="email">Alamat email</label>
                <input type="email" id="email" name="email" maxlength="120"
                       value="{{ old('email', $user->email) }}" placeholder="email@example.com" required>
                @error('email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="phone">Nomor WhatsApp</label>
                <input type="text" id="phone" name="phone" maxlength="20"
                       value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxxx" required>
                @error('phone')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="password">
                    {{ $user->exists ? 'Kata sandi baru (opsional)' : 'Kata sandi' }}
                </label>
                <input type="password" id="password" name="password" minlength="6" maxlength="64"
                       placeholder="{{ $user->exists ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter' }}"
                       @required(! $user->exists)>
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Peran dan status akun</h2>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="role">Peran pengguna</label>
                <select id="role" name="role" required>
                    @foreach ($roles as $key => $label)
                        <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('role')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="is_active">Status akses masuk</label>
                @if ($hasActiveColumn ?? true)
                    <select id="is_active" name="is_active" required>
                        <option value="1" @selected((string) old('is_active', $user->isActive() ? '1' : '0') === '1')>Aktif (dapat masuk ke sistem)</option>
                        <option value="0" @selected((string) old('is_active', $user->isActive() ? '1' : '0') === '0')>Nonaktif (akses masuk diblokir)</option>
                    </select>
                @else
                    <select id="is_active" name="is_active" disabled>
                        <option value="1" selected>Aktif (dapat masuk ke sistem)</option>
                    </select>
                    <small class="muted">Perubahan status memerlukan migrasi database (php artisan migrate).</small>
                @endif
                @error('is_active')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-gold" type="submit">{{ $user->exists ? 'Simpan Perubahan' : 'Simpan Pengguna' }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Batal</a>
    </div>
</form>
@endsection
