<?php

return [
    'name' => 'Kos Grahayana',
    'short' => 'Grahayana',
    'tagline' => 'Kos di Cluster Grahayana',
    'address' => 'Cluster Grahayana, Karawang, Jawa Barat',
    'whatsapp' => env('KOS_WHATSAPP', '6281808055521'),
    'whatsapp_display' => env('KOS_WHATSAPP_DISPLAY', '0818-0805-5521'),
    'email' => env('KOS_EMAIL', 'admin@grahayana.test'),
    'account_label' => 'KOSGRAHAYANA',
    'total_rooms' => 16,

    // Fakta yang sudah berlaku di sistem (bukan janji pemasaran).
    'terms' => [
        ['Yang berlaku', 'Sewa bulanan minimum 1 bulan dan diperpanjang per bulan.'],
        ['Tarif', 'Kamar Mandi Luar dan Kamar Mandi Dalam sama-sama Rp 1.600.000 per bulan.'],
        ['Tagihan', 'Tagihan terbit setiap awal periode; tanggal jatuh tempo mengikuti tanggal mulai sewa.'],
        ['Pembayaran', 'Transfer manual ke rekening pengelola, lalu unggah bukti lewat area penghuni.'],
        ['Validasi', 'Kamar ditandai Booking selama pengajuan menunggu pemeriksaan pengelola.'],
        ['Keluhan', 'Laporan kerusakan masuk sebagai tiket berstatus Pending, Diproses, atau Selesai.'],
        ['Pengingat', 'Kontrak yang berakhir dalam tujuh hari muncul di dasbor pengelola.'],
    ],

    // Hal yang belum ditetapkan dan sebaiknya ditanyakan langsung.
    'confirm' => [
        'Listrik: token prabayar atau ditanggung pengelola',
        'Deposit atau uang jaminan saat masuk',
        'Jam gerbang dan aturan tamu menginap',
        'Perpanjangan kontrak dan kemungkinan penyesuaian tarif',
        'Laundry dan kebersihan kamar pribadi',
        'Kuota parkir motor atau mobil per kamar',
    ],

    'maps' => 'https://maps.app.goo.gl/ynMk3yZP92sSCiBh7',

    'bank' => [
        'name' => env('KOS_BANK', 'Bank Mandiri'),
        'account' => env('KOS_BANK_ACCOUNT', '1300099887766'),
        'holder' => env('KOS_BANK_HOLDER', 'Pengelola Kos Grahayana'),
    ],

    // Dua tipe kamar yang disewakan.
    'room_types' => [
        [
            'name' => 'Kamar Mandi Luar',
            'price' => 1600000,
            'short' => 'Kamar mandi bersama di luar kamar, dirawat dan dibersihkan berkala.',
            'highlights' => [
                'Kamar mandi bersama di luar kamar',
                'Kasur 120x200, lemari, dan meja',
                'Jendela dengan sirkulasi udara',
                'Seluruh fasilitas bersama dapat dipakai',
            ],
        ],
        [
            'name' => 'Kamar Mandi Dalam',
            'price' => 1600000,
            'short' => 'Kamar mandi pribadi di dalam kamar, lebih leluasa dan privat.',
            'highlights' => [
                'Kamar mandi pribadi di dalam kamar',
                'Kasur 100x200, lemari, dan meja',
                'Jendela dengan sirkulasi udara',
                'Seluruh fasilitas bersama dapat dipakai',
            ],
        ],
    ],

    // Fasilitas bersama untuk semua penghuni, tanpa biaya tambahan.
    'facilities' => [
        ['name' => 'Air minum gratis', 'note' => 'Isi ulang tanpa batas, tersedia di dapur bersama.'],
        ['name' => 'Gas untuk memasak gratis', 'note' => 'Tabung gas dan kompor dapur bersama disediakan pengelola.'],
        ['name' => 'Dapur bersama', 'note' => 'Kompor, meja masak, dan tempat cuci piring terpisah.'],
        ['name' => 'Kulkas bersama', 'note' => 'Rak penyimpanan ditandai per kamar agar tidak tertukar.'],
        ['name' => 'WiFi gratis', 'note' => 'Jaringan aktif 24 jam menjangkau seluruh kamar dan area bersama.'],
        ['name' => 'Deep cleaning sebulan sekali', 'note' => 'Petugas membersihkan area bersama dan kamar mandi secara terjadwal, tanpa biaya tambahan.'],
        ['name' => 'Balkon lantai 2', 'note' => 'Area duduk untuk bersantai dan menjemur.'],
        ['name' => 'Rooftop kecil lantai 3', 'note' => 'Area terbuka untuk sore hari, cocok bekerja atau mengobrol.'],
    ],

    'environment' => [
        'Berada di dalam Cluster Grahayana, satu gerbang dengan penjagaan.',
        'Area parkir beratap kanopi baja tepat di depan bangunan.',
        'Jalan lingkungan lebar, mobil dapat mencapai depan kos.',
        'Bangunan dua lantai dengan balkon lantai 2 dan rooftop kecil di lantai 3.',
    ],

    'steps' => [
        ['title' => 'Pilih kamar', 'text' => 'Buka katalog, bandingkan dua tipe kamar, lalu pilih kamar yang masih tersedia.'],
        ['title' => 'Ajukan tanggal masuk', 'text' => 'Isi formulir reservasi: tanggal mulai, durasi sewa, dan kontak yang dapat dihubungi.'],
        ['title' => 'Tunggu validasi', 'text' => 'Pengelola memeriksa pengajuan dan menghubungi lewat WhatsApp. Simpan kode reservasi untuk melacak.'],
        ['title' => 'Bayar dan menempati', 'text' => 'Setelah disetujui, tagihan pertama terbit di area penghuni. Unggah bukti transfer, selesai.'],
    ],

    'images' => [
        'hero' => 'images/grahayana-hero.jpg',
        'wide' => 'images/grahayana-wide.jpg',
        'card' => 'images/grahayana-card.jpg',
    ],

    // Konfigurasi pembayaran online melalui DOKU Checkout (aktif otomatis bila kredensial DOKU terisi di .env).
    'gateway' => [
        'enabled' => (bool) env('DOKU_ENABLED', filled(env('DOKU_CLIENT_ID')) && filled(env('DOKU_SECRET_KEY'))),
        'label' => 'Pembayaran Online (DOKU Checkout)',
        'note' => (filled(env('DOKU_CLIENT_ID')) && filled(env('DOKU_SECRET_KEY')))
            ? 'Aktif · QRIS & Virtual Account'
            : 'Menunggu Konfigurasi Kunci',
        'detail' => (filled(env('DOKU_CLIENT_ID')) && filled(env('DOKU_SECRET_KEY')))
            ? 'Bayar tagihan sewa langsung dengan QRIS, Virtual Account bank, minimarket, atau PayLater. Status tagihan otomatis berubah menjadi Lunas setelah pembayaran berhasil.'
            : 'Kredensial DOKU belum diisi pada server (.env). Selama belum aktif, tagihan dibayar melalui transfer manual lalu unggah bukti transfer.',
        'provider' => (filled(env('DOKU_CLIENT_ID')) && filled(env('DOKU_SECRET_KEY')))
            ? 'DOKU Payment Gateway (Aktif)'
            : 'DOKU Payment Gateway (belum diisi di .env)',
        'doku' => [
            'base_url' => env('DOKU_BASE_URL', 'https://api.doku.com'),
            'client_id' => env('DOKU_CLIENT_ID'),
            'secret_key' => env('DOKU_SECRET_KEY'),
        ],
        'plan' => [
            'Pembayaran instan lewat QRIS (seluruh mobile banking & e-wallet) serta Virtual Account bank.',
            'Status tagihan otomatis tercatat Lunas begitu pembayaran dikonfirmasi DOKU.',
            'Transfer manual dan unggah bukti tetap tersedia sebagai alternatif.',
        ],
    ],
];
