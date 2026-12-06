# DESIGN.md — Kos Grahayana

Arah desain untuk situs Kos Grahayana. Dibaca sebelum menyentuh tampilan; `antislop.md` dipakai
sebagai penyaring di atasnya, bukan sebagai pengganti arah ini.

## Apa ini

Situs sewa kamar bulanan di Cluster Grahayana, Karawang. Dua tipe kamar dengan harga tetap,
pengelolaan kontrak dan tagihan, plus area penghuni dan panel pengelola.

## Untuk siapa

Calon penyewa usia 20 sampai 35 tahun (bekerja atau kuliah di Karawang), dan pengelola kos yang
memakai panel setiap hari. Pembacanya mayoritas di ponsel.

## Bahasa visual

Katalog properti yang tenang: foto bangunan besar, teks rapi, harga langsung terbaca. Acuannya
situs merek global yang bersih (gaya katalog adidas.co.id yang diminta pemilik), bukan gaya
startup teknologi.

Dial: **ENERGY 2 / RHYTHM 2 / MOTION 1**

## Warna

| Peran | Warna | Alasan satu baris |
|---|---|---|
| Dasar & teks | Navy `#1F2A44` | Warna pemilik; memberi bobot "hunian tetap", bukan warna teknologi |
| Permukaan kedua | Warm beige `#E8DCC8` / `#F6F1E8` | Memisahkan pita bagian tanpa garis tambahan |
| Aksen tunggal | Soft gold `#C6A75E` (teks: `#8A6D2F`) | Hanya untuk tindakan utama dan penanda kecil; emas di semua tempat berhenti jadi aksen |
| Teks kedua | `#6C7484` | Kontras 4,7:1 di atas putih, jadi label tidak hilang |
| Keadaan khusus | Merah `#8F363D`, krem status | Status dibatalkan/ditolak harus beda dari status normal |

Gradasi: dipakai hanya pada lapisan gelap di atas foto (fungsi keterbacaan teks), bukan sebagai
hiasan pada tombol, lencana, atau label.

## Tipografi

| Peran | Huruf | Alasan satu baris |
|---|---|---|
| Judul | Georgia / Times New Roman (serif) | Terasa seperti brosur properti, bukan dasbor aplikasi |
| Badan | Segoe UI / Helvetica Neue, 15 sampai 16 px | Terbaca di ponsel tanpa mengecilkan teks |
| Label kecil | Huruf kapital hanya pada wordmark dan kicker | Satu motif identitas saja, bukan huruf kapital di semua label |

Jarak huruf pada label maksimal 0,1 em. Tombol dan judul bagian memakai huruf normal.

## Bentuk dan kedalaman

Radius satu skala: 12 px untuk permukaan, 8 sampai 10 px untuk kontrol, penuh hanya untuk lencana
status. Bayangan hanya sebagai penanda ketinggian pada kartu yang memang mengambang di atas pita
latar; tombol, lencana, dan garis tidak memakai bayangan. Kaca (blur) hanya pada header.

## Gerak

Reveal satu kali saat bagian masuk layar, dan perubahan warna saat disorot. Tidak ada animasi
berulang, parallax, atau gerakan yang berjalan terus. Semua gerak berhenti bila pengguna
menyalakan `prefers-reduced-motion`. Formulir menampilkan keadaan "Mengirim..." supaya kiriman
tidak dikirim dua kali.

## Isi dan kejujuran

Angka yang tampil (jumlah kamar, tarif, okupansi) diambil dari basis data, bukan ditulis tangan.
Foto kamar saat ini gambar contoh; diganti foto asli saat tersedia. Klaim layanan hanya yang bisa
dibuktikan pengelola.

## Jalur pembayaran daring

Halaman opsi bayar daring menyebut status apa adanya: belum aktif, tombol dinonaktifkan, penghuni
diarahkan ke transfer manual. Kunci penyedia disimpan di `.env`, bukan di kode tampilan.
