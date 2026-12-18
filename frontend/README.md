# Frontend RuangAman

## Struktur

- `pages/` berisi halaman PHP yang dirender melalui router root `index.php`.
- `js/` berisi JavaScript antarmuka, termasuk `layout.js` untuk navbar/footer dan aset bersama.
- `css/style.css` berisi gaya global.
- `images/` dan `pdf/` berisi aset antarmuka.

## Formulir pelaporan

Mulai formulir melalui route `?page=report-form`, yang memuat `pages/report-form.php`. Empat tahap—Data Diri, Detail Kejadian, Pelaku & Bukti, dan Konfirmasi—berada di satu elemen form `POST` multipart. `js/report-form.js` mengatur tampilan section, validasi input wajib sebelum melanjutkan, indikator tahapan, dan ringkasan konfirmasi.

Nilai input tetap berada di form selama pengguna berpindah tahap; halaman tidak menyimpan draft ke session atau localStorage. Pemilihan file dipertahankan pada input file yang sama. Pengiriman `POST` diproses oleh `backend/processes/report.php`, yang memverifikasi CSRF, memvalidasi data di server, dan menyimpan laporan secara atomik ke database.

Tautan Buat Laporan pada navbar, footer, beranda, dan dashboard pelapor juga menggunakan route `report-form`.

## Pelacakan laporan

Route `?page=lacak-laporan` menyediakan pelacakan anonim dan teridentifikasi. Pelacakan anonim mengirim kode tiket dan kode akses dengan `POST`; pelacakan teridentifikasi mengirim kode tiket dan email. Route `?page=detail-laporan` menampilkan ringkasan, status terkini, riwayat perubahan status, dan informasi dasar hanya setelah kredensial tervalidasi oleh backend. Tiket saja atau kredensial tidak valid tidak menampilkan data laporan.

Halaman detail memuat tampilan Ringkasan, Status Laporan, serta tab Informasi, Lampiran, dan Percakapan sesuai pengembangan UI. Kronologi kejadian ditempatkan pada tab Informasi agar informasi dasar dan kronologi tampil dalam satu panel. Bootstrap dipuat melalui `js/layout.js` untuk mayoritas halaman yang memakai pola layout bersama.

Lampiran dibaca dari metadata `evidences` sebagai penambahan tampilan/prototype. Percakapan saat ini bersifat UI-only: pesan ditambahkan dan dihapus pada memori JavaScript halaman, tidak dikirim atau disimpan ke database, dan hilang saat reload. Lampiran/Percakapan merupakan penambahan di luar cakupan inti issue RS-04 dan perlu dicatat sebagai scope tambahan sesuai persetujuan tim.

Pengujian visual manual minimum:

1. Pastikan Bootstrap dan Font Awesome berhasil dimuat; periksa Console/Network jika tab atau icon tidak tampil.
2. Uji tab Informasi, Lampiran, dan Percakapan pada desktop serta ukuran mobile.
3. Bandingkan posisi kartu, progress status, tab, tabel informasi, kronologi, dan lampiran dengan prototype yang disepakati.
4. Pastikan tab tidak menumpuk dan hanya panel aktif yang ditampilkan.
5. Jika data lampiran kosong atau percakapan prototype belum ada, pastikan state kosong tetap terbaca.
6. Uji reload dengan `Ctrl+F5` setelah perubahan aset atau stylesheet.
