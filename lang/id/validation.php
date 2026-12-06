<?php

/*
| Pesan kesalahan pengisian formulir dalam bahasa Indonesia.
| Dipakai saat APP_LOCALE=id. Tambahkan aturan lain bila nanti diperlukan.
*/

return [
    'accepted' => 'Bagian :attribute harus disetujui.',
    'alpha' => 'Bagian :attribute hanya boleh berisi huruf.',
    'boolean' => 'Bagian :attribute harus berupa ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => 'Bagian :attribute bukan tanggal yang benar.',
    'email' => 'Bagian :attribute harus berupa alamat email yang benar.',
    'exists' => 'Bagian :attribute yang dipilih tidak ditemukan.',
    'file' => 'Bagian :attribute harus berupa berkas.',
    'image' => 'Bagian :attribute harus berupa gambar.',
    'in' => 'Bagian :attribute yang dipilih tidak sesuai.',
    'integer' => 'Bagian :attribute harus berupa angka bulat.',
    'mimes' => 'Bagian :attribute harus berjenis: :values.',
    'numeric' => 'Bagian :attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak sesuai.',
    'required' => 'Bagian :attribute wajib diisi.',
    'string' => 'Bagian :attribute harus berupa teks.',
    'unique' => 'Bagian :attribute sudah dipakai.',
    'url' => 'Bagian :attribute harus berupa tautan yang benar.',

    'min' => [
        'numeric' => 'Bagian :attribute minimal :min.',
        'string' => 'Bagian :attribute minimal :min karakter.',
        'file' => 'Berkas :attribute minimal :min kilobita.',
        'array' => 'Bagian :attribute minimal berisi :min pilihan.',
    ],
    'max' => [
        'numeric' => 'Bagian :attribute maksimal :max.',
        'string' => 'Bagian :attribute maksimal :max karakter.',
        'file' => 'Berkas :attribute maksimal :max kilobita.',
        'array' => 'Bagian :attribute maksimal berisi :max pilihan.',
    ],
    'between' => [
        'numeric' => 'Bagian :attribute harus antara :min sampai :max.',
        'string' => 'Bagian :attribute harus antara :min sampai :max karakter.',
        'file' => 'Berkas :attribute harus antara :min sampai :max kilobita.',
    ],
    'size' => [
        'numeric' => 'Bagian :attribute harus :size.',
        'string' => 'Bagian :attribute harus :size karakter.',
        'file' => 'Berkas :attribute harus :size kilobita.',
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'phone' => 'nomor WhatsApp',
        'code' => 'kode reservasi',
        'start_date' => 'tanggal mulai',
        'duration_months' => 'durasi sewa',
        'room_id' => 'kamar',
        'user_id' => 'penghuni',
        'title' => 'judul laporan',
        'category' => 'kategori',
        'description' => 'uraian',
        'photo' => 'foto',
        'proof' => 'bukti pembayaran',
        'cancel_reason' => 'alasan pembatalan',
        'cancel_note' => 'catatan',
        'period' => 'periode',
        'amount' => 'nominal',
        'due_date' => 'jatuh tempo',
    ],
];
