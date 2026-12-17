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
