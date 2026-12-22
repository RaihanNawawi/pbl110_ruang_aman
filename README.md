# RuangAman

RuangAman adalah aplikasi web untuk pelaporan kekerasan dan pelecehan di lingkungan kampus Politeknik Negeri Batam. Aplikasi menggunakan PHP native, MySQL/MariaDB, dan antarmuka HTML, CSS, serta JavaScript.

> **Status proyek:** masih dalam tahap pengembangan dan belum siap digunakan untuk menangani laporan nyata atau sebagai layanan produksi. Pengiriman laporan dan login sudah terhubung ke database, tetapi pelacakan, pengelolaan kasus, percakapan, edukasi, kontak, dan beberapa halaman dashboard belum menjadi alur aplikasi yang sepenuhnya terintegrasi.

![Mockup antarmuka RuangAman](docs/mockups/mockup_RuangAman.png)

## Daftar Isi

- [Fitur dan Status](#fitur-dan-status)
- [Teknologi](#teknologi)
- [Struktur Proyek](#struktur-proyek)
- [Persyaratan](#persyaratan)
- [Menjalankan Secara Lokal](#menjalankan-secara-lokal)
- [Routing dan Halaman](#routing-dan-halaman)
- [Pengujian Manual](#pengujian-manual)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

## Fitur dan Status

Komponen yang telah tersedia:

- Halaman antarmuka untuk informasi publik, edukasi, kontak darurat, pelaporan, pelacakan, dan dashboard sesuai peran.
- Formulir laporan multi-tahap yang mendukung mode anonim dan teridentifikasi.
- Handler login untuk akun Admin, Satgas, dan Pelapor, serta logout.
- Pemeriksaan akses berbasis role (RBAC) untuk route tertentu.
- Pemrosesan laporan yang memvalidasi request dan CSRF, mengunggah bukti, lalu menyimpan laporan, status awal, dan metadata bukti ke database dalam transaksi.
- Kode tiket dan QR token untuk laporan. Kode akses laporan anonim ditampilkan satu kali setelah pengiriman; yang disimpan ke database adalah hash-nya.
- Skema awal database dan seed data untuk tabel master.

Halaman dashboard, pelacakan laporan, pengelolaan kasus/pengguna, percakapan, edukasi, dan kontak belum seluruhnya terhubung ke alur backend dan database. Beberapa route Satgas di router juga belum memiliki file halaman. Periksa [Routing dan Halaman](#routing-dan-halaman) sebelum mencoba route tersebut.

## Teknologi

- **PHP native** untuk routing dan proses backend.
- **MySQL/MariaDB** melalui PDO.
- **HTML5, CSS3, dan JavaScript ES Modules** untuk antarmuka.
- **Bootstrap 5.3.8** dan **Font Awesome 6.7.2**, dimuat dari CDN.

Repository tidak menggunakan `composer.json` atau `package.json`; dependensi antarmuka dimuat melalui CDN.

## Struktur Proyek

```text
ruang-aman/
├── index.php
├── backend/
│   ├── config/                 # Konfigurasi aplikasi, database, dan penyimpanan bukti
│   ├── includes/               # Database, session, CSRF, request, RBAC, helper, upload
│   ├── processes/              # Handler autentikasi dan pengiriman laporan
│   ├── tests/                  # Skrip pemeriksaan manual
│   └── README.md
├── database/
│   ├── schema.sql
│   ├── migrations/             # Saat ini hanya .gitkeep; belum ada migration
│   ├── seeds/
│   │   ├── seed.sql
│   │   └── 01_add_account-admin-satgas-pelapor_to_users.sql
│   └── README.md
├── frontend/
│   ├── css/style.css
│   ├── js/                     # layout.js dan report-form.js
│   ├── images/
│   ├── pdf/
│   ├── pages/                  # Halaman PHP; dimuat melalui index.php
│   └── README.md
├── docs/
│   ├── mockups/
│   ├── ruangaman-database/
│   ├── template/
│   └── workflow/
└── README.md
```

`backend/config/database.php` berisi konfigurasi koneksi lokal. File unggahan bukti disimpan di direktori di luar `htdocs`, sesuai konfigurasi pada `backend/config/storage.php`.

## Persyaratan

- PHP 8.0 atau lebih baru dengan ekstensi PDO MySQL dan Fileinfo.
- Apache dan MySQL/MariaDB (misalnya melalui XAMPP), atau PHP CLI dan MySQL/MariaDB.
- Browser modern.
- Koneksi internet untuk memuat Bootstrap dan Font Awesome dari CDN.

## Menjalankan Secara Lokal

### XAMPP

1. Clone repository ke direktori `htdocs`, misalnya `C:\xampp\htdocs\ruang-aman`.
2. Nyalakan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka phpMyAdmin di `http://localhost/phpmyadmin`.
4. Import `database/schema.sql` untuk membuat database `ruang_aman` dan tabel-tabelnya.
5. Import `database/seeds/seed.sql` untuk mengisi data master.
6. Opsional: import `database/seeds/01_add_account-admin-satgas-pelapor_to_users.sql` untuk menambahkan akun uji Admin, Satgas, dan Pelapor. Gunakan hanya untuk pengembangan lokal.
7. Sesuaikan `backend/config/database.php` jika konfigurasi MySQL berbeda. Nilai bawaan: host `localhost`, port `3306`, database `ruang_aman`, username `root`, dan password kosong.
8. Buka `http://localhost/ruang-aman/`. Tanpa parameter `page`, aplikasi menampilkan halaman login.

### PHP Built-in Server

Dari direktori root proyek, jalankan:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000/`. Siapkan database MySQL/MariaDB terlebih dahulu untuk menguji fitur backend yang menggunakannya.

Panduan setup database lebih lengkap tersedia di [database/README.md](database/README.md). Jangan gunakan kredensial bawaan atau akun uji untuk deployment.

## Routing dan Halaman

Route halaman ditentukan di `index.php` menggunakan parameter `page`. Contoh: `http://localhost/ruang-aman/index.php?page=report-form`.

| Area | Route `page` |
| --- | --- |
| Login dan akses | `login`, `login-pelapor`, `login-satgas`, `login-admin` (semuanya menampilkan form login yang sama), `magic-link` |
| Informasi publik | `beranda`, `edukasi`, `detail-edukasi`, `kontak-darurat`, `detail-kontak`, `lacak-laporan` |
| Dashboard bersama | `dashboard`, `dashboard-pelapor`, `dashboard-satgas`, `dashboard-admin` (semuanya menampilkan `frontend/pages/dashboard.php`; akses mengikuti role) |
| Pelaporan dan pelapor | `report-form`, `berhasil`, `berhasil-identitas`, `detail-laporan` |
| Satgas | `detail-laporan-satgas` |
| Admin | `detail-laporan-admin`, `pengguna-admin`, `detail-pengguna-admin`, `form-pengguna-admin` |

`index.php` juga mencantumkan route `verifikasi-laporan-satgas`, `hasil-verifikasi-laporan-satgas`, `chat-list`, dan `chat-detail`, tetapi file halaman PHP untuk route-route tersebut belum ada di `frontend/pages/`. Route tersebut belum dapat digunakan.

Formulir pelaporan memiliki tahap Data Diri, Detail Kejadian, Pelaku & Bukti, dan Konfirmasi dalam satu form. Lihat [frontend/README.md](frontend/README.md) untuk detail alurnya.

## Pengujian Manual

Skrip berikut dijalankan melalui Apache/PHP setelah database disiapkan:

```text
http://localhost/ruang-aman/backend/tests/test_csrf.php
http://localhost/ruang-aman/backend/tests/session_test.php
http://localhost/ruang-aman/backend/tests/test-db.php
http://localhost/ruang-aman/backend/tests/test_report.php
http://localhost/ruang-aman/backend/processes/test_request_validation.php
http://localhost/ruang-aman/backend/processes/test_rbac.php
```

Sebagian besar skrip merupakan pemeriksaan manual, bukan test suite otomatis. `test_report.php` hanya aktif saat lingkungan aplikasi disetel ke `development`. Baca [backend/README.md](backend/README.md) untuk informasi penggunaan dan prasyarat tiap pemeriksaan.

## Kontribusi

1. Buat branch terpisah untuk setiap task.
2. Batasi perubahan pada scope task dan ikuti pola struktur proyek.
3. Jalankan aplikasi secara lokal dan uji alur yang terdampak.
4. Perbarui dokumentasi terkait jika struktur atau cara penggunaan berubah.
5. Ajukan pull request dengan ringkasan perubahan dan langkah pengujian.

Panduan workflow tersedia di [docs/workflow/developer.md](docs/workflow/developer.md).

## Lisensi

Lisensi proyek belum ditetapkan di repository. Hubungi pemilik repository sebelum menggunakan, mendistribusikan, atau memodifikasi proyek di luar pengembangan internal.
