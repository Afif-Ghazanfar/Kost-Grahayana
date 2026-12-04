# Kos Grahayana — Sistem Informasi Manajemen Kos

Aplikasi web Laravel untuk Kos Grahayana (Cluster Grahayana, Karawang): katalog kamar, reservasi daring,
pendataan penghuni, tagihan dan verifikasi pembayaran, pengingat masa sewa, serta tiket keluhan fasilitas.

## Data usaha

- 16 kamar, dua tipe:
  - **Kamar Mandi Luar** — Rp 1.500.000/bulan
  - **Kamar Mandi Dalam** — Rp 1.600.000/bulan
- Fasilitas bersama tanpa biaya tambahan: air minum gratis, gas memasak gratis, dapur bersama,
  kulkas bersama, WiFi gratis, deep cleaning sebulan sekali, balkon lantai 2, rooftop kecil lantai 3.
- Alamat: Cluster Grahayana, Karawang, Jawa Barat
- WhatsApp pengelola: 0818-0805-5521

## Menjalankan

```bash
cd D:\Laravel\kos-griya-asri
composer install
php artisan migrate --seed
php artisan serve --port=8123
```

Buka http://127.0.0.1:8123. Proyek juga ditautkan sebagai junction di
`C:\laragon\www\kos-griya-asri` sehingga bisa dibuka lewat virtual host Laragon.

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Admin / Pemilik Kos | admin@grahayana.test | password |
| Penghuni | rani@example.test | password |
| Penghuni | budi@example.test | password |
| Calon penyewa (tamu) | dewi@example.test | password |

## Peta fitur → rute

| Fitur | Rute |
|---|---|
| Katalog & detail kamar | `/kamar`, `/kamar/{id}` |
| Reservasi & pelacakan | `/reservasi/{id}`, `/lacak-reservasi` |
| Autentikasi | `/login`, `/register` |
| Area penghuni (tagihan, bukti, keluhan) | `/penghuni` |
| Admin (kamar, reservasi, pembayaran, penghuni, keluhan) | `/admin` |
| Pengingat masa sewa H-7 | `php artisan kos:ingatkan-sewa` (jadwal harian 07.00) |

## Catatan

- Pembayaran memakai transfer manual + unggah bukti. Payment gateway ditandai **Under Maintenance**,
  sesuai ruang lingkup perancangan.
- Berkas unggahan disimpan di `public/uploads/` (tanpa `storage:link`).
- Palet: Navy `#1F2A44`, Warm Beige `#E8DCC8`, Soft Gold `#C6A75E`.
- Foto gedung: `public/images/grahayana-{hero,wide,card}.jpg`.
