# Kos Grahayana — Sistem Informasi Manajemen Kos

Aplikasi web berbasis Laravel 13 untuk Kos Grahayana (Cluster Grahayana, Karawang): katalog kamar, registrasi dengan verifikasi Email OTP, reservasi daring anti-bentrok, pendataan penghuni & kontrak, tagihan serta verifikasi pembayaran (transfer manual & DOKU Checkout), pengingat masa sewa otomatis, dan tiket keluhan fasilitas.

## Tim Pengembang (Kontributor)

> **Catatan kolaborasi:** Sebelum mengisi slot Anda, jalankan `git pull origin main` terlebih dahulu, lalu ubah baris slot Anda sendiri, `commit`, dan `push` ke branch `main`.

| No | Nama | NIM | Modul / Kontribusi Utama |
|---:|---|---|---|
| 1 | Therta Rizky Syaputra | 2410631170114 | Keamanan transaksi (`lockForUpdate`, `DB::transaction`), UI/UX responsif & aksesibilitas (`app.css`, `app.js`), `DatabaseSeeder`, & pengujian PHPUnit |
| 2 | Hendriana Hidayatussibyan | 2410631170142 | Role akses, Reservasi, & Data kamar |
| 3 | `[Slot Anggota 3 — Isi Nama]` | `[Isi NIM]` | `[Isi modul yang dikerjakan]` |
| 4 | `[Slot Anggota 4 — Isi Nama]` | `[Isi NIM]` | `[Isi modul yang dikerjakan]` |
| 5 | `[Slot Anggota 5 — Isi Nama]` | `[Isi NIM]` | `[Isi modul yang dikerjakan]` |

## Data Usaha

- **16 kamar (data simulasi seeder)** dalam dua tipe:
  - **Kamar Mandi Luar** (Blok A, `A-01`–`A-08`) — Rp 1.600.000/bulan (kasur 120 × 200 cm, lemari, meja, jendela)
  - **Kamar Mandi Dalam** (Blok B, `B-01`–`B-08`) — Rp 1.600.000/bulan (kasur 100 × 200 cm, lemari, meja, jendela)
- **Fasilitas bersama tanpa biaya tambahan:** air minum isi ulang gratis, gas memasak gratis, dapur bersama, kulkas bersama, WiFi gratis 24 jam, *deep cleaning* sebulan sekali, balkon lantai 2, dan rooftop lantai 3.
- **Alamat:** Cluster Grahayana, Karawang, Jawa Barat
- **WhatsApp pengelola:** 0818-0805-5521

## Cara Instalasi & Menjalankan

Pastikan PHP (`>= 8.3`, disarankan `>= 8.4.1` sesuai lockfile), Composer, dan database (SQLite/MySQL) sudah tersedia.

```bash
git clone https://github.com/Afif-Ghazanfar/Kost-Grahayana.git
cd Kost-Grahayana
composer install

# Salin konfigurasi environment (Windows PowerShell: Copy-Item .env.example .env)
cp .env.example .env
php artisan key:generate

# Buat tabel & isi data simulasi
php artisan migrate --seed

# Jalankan server lokal
php artisan serve --port=8123
```

Buka `http://127.0.0.1:8123` di browser.

Untuk menjalankan suite pengujian otomatis:

```bash
php artisan test
```

## Akun Uji (Demo)

Seluruh akun simulasi hasil `php artisan migrate --seed` menggunakan kata sandi `password`:

| Peran | Email | Kata sandi | Keterangan |
|---|---|---|---|
| Admin / Pemilik Kos | `admin@grahayana.test` | `password` | Panel pengelola (`/admin`) |
| Penghuni (`A-02`) | `rani@example.test` | `password` | Punya tiket `TKT-DEMO01` (diproses) |
| Penghuni (`A-06`) | `budi@example.test` | `password` | Punya tiket `TKT-DEMO02` (pending) |
| Penghuni (`B-03`) | `sinta@example.test` | `password` | Kontrak berakhir H-5 untuk demo pengingat |
| Calon penyewa (tamu) | `dewi@example.test` | `password` | Reservasi `RSV-DEMO01` (kamar `B-05`) |

## Peta Fitur → Rute

| Fitur | Rute / Perintah |
|---|---|
| Beranda, katalog, & detail kamar | `/`, `/kamar`, `/kamar/{room}` |
| Autentikasi & reset kata sandi OTP | `/login`, `/register`, `/lupa-kata-sandi`, `/reset-kata-sandi` |
| Verifikasi Email OTP 6 digit | `/verifikasi-email` |
| Pengajuan reservasi & pelacakan publik | `/reservasi/{room}`, `/reservasi-saya`, `/lacak-reservasi/{code?}` |
| Area penghuni (tagihan, DOKU, batal, keluhan) | `/penghuni`, `/penghuni/pembayaran`, `/penghuni/laporan` |
| Area admin (kamar, reservasi, bayar, kontrak, keluhan) | `/admin` |
| Webhook notifikasi DOKU Checkout | `POST /api/doku/notification` |
| Pengingat masa sewa H-7, H-3, H-1 | `php artisan kos:ingatkan-sewa` (jadwal harian `07:00` WIB) |

## Catatan Teknis

- **Pembayaran:** Mendukung transfer manual + unggah bukti (`JPG`/`PNG`/`PDF`, maks. 4 MB) dan **DOKU Checkout** (QRIS, Virtual Account, minimarket, PayLater) yang aktif otomatis apabila `DOKU_CLIENT_ID` dan `DOKU_SECRET_KEY` diisi di `.env`.
- **Berkas unggahan:** Disimpan di `public/uploads/` (tanpa memerlukan `storage:link`).
- **Desain & aset:** Mengacu pada `DESIGN.md` (Navy `#1F2A44`, Warm Beige `#E8DCC8` / `#F6F1E8`, Soft Gold `#C6A75E`), foto gedung di `public/images/grahayana-{hero,wide,card}.jpg`.
