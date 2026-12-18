# RuangAman

RuangAman adalah aplikasi web untuk pelaporan kekerasan dan pelecehan di lingkungan kampus Politeknik Negeri Batam. Repository ini berisi antarmuka PHP, komponen backend PHP native, serta skema dan data awal MySQL/MariaDB.

> **Status proyek:** aplikasi masih dalam tahap pengembangan. Halaman pelaporan, dashboard, edukasi, dan kontak banyak menggunakan konten contoh. Komponen backend untuk koneksi database, session, CSRF, validasi request, RBAC, dan proses login tersedia, tetapi seluruh alur aplikasi belum terintegrasi sebagai layanan produksi.

![Mockup antarmuka RuangAman](docs/mockups/mockup_RuangAman.png)

## Daftar Isi

- [Fitur dan Status](#fitur-dan-status)
- [Teknologi](#teknologi)
- [Struktur Proyek](#struktur-proyek)
- [Persyaratan](#persyaratan)
- [Menjalankan Secara Lokal](#menjalankan-secara-lokal)
- [Routing dan Halaman](#routing-dan-halaman)
- [Pengujian Backend](#pengujian-backend)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

## Fitur dan Status

Antarmuka saat ini menyediakan halaman untuk:

- Informasi publik, edukasi, dan kontak darurat.
- Formulir pelaporan multi-step anonim atau teridentifikasi dengan ringkasan konfirmasi dalam satu halaman.
- Pelacakan laporan dan dashboard pelapor.
- Login Admin dan Satgas, dashboard pengelolaan, verifikasi, serta percakapan.
- Pengelolaan pengguna oleh Admin.

Komponen backend yang sudah tersedia:

- Koneksi PDO bersama melalui `backend/includes/database.php`.
- Pengaturan session, helper token CSRF, dan validasi request.
- Pemeriksaan akses berbasis role untuk route yang dilindungi di `index.php`.
- Handler login/logout Admin dan Satgas di `backend/processes/auth.php`.
- Pengiriman laporan anonim dan teridentifikasi, beserta validasi dan penyimpanan atomik, di `backend/processes/report.php`.
- Skema awal 15 tabel dan seed untuk data master.

Penyimpanan laporan dan pelacakan laporan dasar kini terhubung ke database untuk laporan anonim maupun teridentifikasi. Pelacakan memverifikasi tiket dan kredensial sebelum menampilkan detail serta riwayat status. Tampilan Lampiran merupakan penambahan sesuai prototype; Percakapan saat ini hanya prototype UI yang tidak mengirim atau menyimpan pesan. Kedua bagian perlu dikonfirmasi sebagai scope tambahan; pengelolaan kasus, edukasi, dan kontak belum seluruhnya terhubung ke database. Jangan gunakan proyek ini untuk menangani laporan nyata atau sebagai layanan produksi.

## Teknologi

- **PHP** untuk routing halaman dan komponen backend.
- **MySQL/MariaDB** dengan PDO untuk skema dan koneksi database.
- **HTML5, CSS3, JavaScript ES Modules** untuk antarmuka.
- **Bootstrap 5.3.8** dan **Font Awesome 6.7.2**, dimuat melalui CDN.

Repository tidak memiliki `composer.json` atau `package.json`; dependency frontend yang digunakan dimuat dari CDN.

## Struktur Proyek

```text
ruang-aman/
├── index.php                       # Entry point dan pemetaan route
├── backend/
│   ├── config/
│   │   ├── app.php                 # Konfigurasi umum aplikasi
│   │   └── database.php            # Konfigurasi koneksi lokal MySQL
│   ├── includes/                   # Database, request, session, CSRF, RBAC
│   ├── processes/                  # Handler autentikasi dan proses lain
│   ├── tests/                      # Skrip pemeriksaan/pengujian backend
│   └── README.md                  # Panduan penggunaan komponen backend
├── database/
│   ├── schema.sql                  # Skema awal database (15 tabel)
│   ├── migrations/                 # Folder migration (saat ini belum berisi migration)
│   ├── seeds/
│   │   ├── seed.sql                # Data master
│   │   └── 01_add_account-admin-satgas_to_users.sql
│   └── README.md                  # Panduan setup database
├── frontend/
│   ├── css/style.css               # Gaya utama
│   ├── js/layout.js                # Metadata, aset CDN, navbar/footer
│   ├── js/report-form.js           # Navigasi dan validasi formulir multi-step
│   ├── images/                     # Logo dan QR
│   ├── pdf/                        # Contoh bukti laporan
│   ├── pages/                      # Halaman PHP dan komponen layout
│   └── README.md                   # Dokumentasi frontend dan formulir pelaporan
└── docs/
    ├── mockups/                    # Mockup antarmuka
    ├── ruangaman-database/         # Dokumentasi dan diagram database
    ├── template/                   # Template issue
    └── workflow/                   # Panduan workflow developer dan tech lead
```

## Persyaratan

- PHP dengan ekstensi PDO MySQL.
- Apache dan MySQL/MariaDB (misalnya melalui XAMPP), atau PHP CLI dan MySQL/MariaDB.
- Browser modern.
- Koneksi internet untuk Bootstrap dan Font Awesome dari CDN.

## Menjalankan Secara Lokal

### XAMPP

1. Clone repository ke direktori `htdocs`, misalnya `C:\xampp\htdocs\ruang-aman`.
2. Nyalakan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka phpMyAdmin di `http://localhost/phpmyadmin`.
4. Import `database/schema.sql` untuk membuat database `ruang_aman` dan tabel-tabelnya.
5. Import `database/seeds/seed.sql` untuk mengisi data master.
6. Opsional: import `database/seeds/01_add_account-admin-satgas_to_users.sql` untuk menambahkan akun uji Admin dan Satgas.
7. Sesuaikan `backend/config/database.php` dengan konfigurasi MySQL lokal jika berbeda. Konfigurasi bawaan memakai host `localhost`, port `3306`, database `ruang_aman`, username `root`, dan password kosong.
8. Buka aplikasi:

   ```text
   http://localhost/ruang-aman/
   ```

`index.php` akan membuka halaman login secara default. Halaman aplikasi diakses melalui parameter `page`, misalnya `http://localhost/ruang-aman/index.php?page=beranda`.

### PHP Built-in Server

Dari direktori root proyek, jalankan:

```bash
php -S localhost:8000
```

Lalu buka `http://localhost:8000/`. Pastikan database MySQL sudah disiapkan apabila menguji fitur backend yang menggunakannya.

Untuk langkah database lebih lengkap, lihat [database/README.md](database/README.md). Jangan gunakan kredensial bawaan untuk deployment.

## Routing dan Halaman

Route utama ditangani oleh `index.php` melalui parameter `page`. Beberapa contoh route:

| Area | Nilai `page` |
| --- | --- |
| Login dan akses | `login` (satu form untuk semua role; route login lama diarahkan ke sini), `magic-link` |
| Informasi publik | `beranda`, `edukasi`, `detail-edukasi`, `kontak-darurat`, `detail-kontak` |
| Pelaporan dan pelacakan | `report-form`, `berhasil`, `berhasil-identitas`, `lacak-laporan` |
| Pelapor | `dashboard-pelapor`, `detail-laporan` |
| Satgas | `dashboard-satgas`, `detail-laporan-satgas`, `verifikasi-laporan-satgas`, `hasil-verifikasi-laporan-satgas`, `chat-list`, `chat-detail` |
| Admin | `dashboard-admin`, `detail-laporan-admin`, `pengguna-admin`, `detail-pengguna-admin`, `form-pengguna-admin` |

Contoh: `http://localhost/ruang-aman/index.php?page=report-form`. Tahap data diri, detail kejadian, pelaku & bukti, dan konfirmasi berada pada satu formulir. Daftar route lainnya mengikuti `index.php`; file di `frontend/pages/` juga mencakup komponen layout yang bukan route mandiri. Lihat [frontend/README.md](frontend/README.md) untuk dokumentasi alur formulir.

## Pengujian Backend

Folder `backend/tests/` berisi skrip pemeriksaan untuk koneksi database, autentikasi, session, dan CSRF. Skrip validasi request terpisah berada di `backend/processes/`. Jalankan melalui Apache/PHP setelah database disiapkan, misalnya:

```text
http://localhost/ruang-aman/backend/tests/test_csrf.php
http://localhost/ruang-aman/backend/tests/session_test.php
http://localhost/ruang-aman/backend/tests/test-db.php
http://localhost/ruang-aman/backend/tests/test_report.php
http://localhost/ruang-aman/backend/processes/test_request_validation.php
```

Sebagian skrip merupakan halaman uji manual, bukan test suite otomatis. Lihat [backend/README.md](backend/README.md) untuk cara menggunakan helper backend dan panduan pemeriksaan lainnya.

## Kontribusi

1. Buat branch terpisah untuk setiap task.
2. Batasi perubahan pada scope task dan ikuti pola struktur proyek.
3. Jalankan aplikasi secara lokal dan uji alur yang terdampak.
4. Perbarui dokumentasi terkait jika struktur atau cara penggunaan berubah.
5. Ajukan pull request dengan ringkasan perubahan dan langkah pengujian.

Panduan workflow tersedia di [docs/workflow/developer.md](docs/workflow/developer.md).

## Lisensi

Lisensi proyek belum ditetapkan di repository. Hubungi pemilik repository sebelum menggunakan, mendistribusikan, atau memodifikasi proyek di luar pengembangan internal.
