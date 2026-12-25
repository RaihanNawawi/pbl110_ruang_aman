# RuangAman

RuangAman adalah aplikasi web untuk pelaporan kekerasan dan pelecehan di lingkungan Politeknik Negeri Batam. Proyek ini menggunakan PHP native, MySQL/MariaDB, HTML, CSS, dan JavaScript.

> **Status proyek:** dalam pengembangan. Form pengiriman laporan, autentikasi, sesi, dan pemeriksaan akses tertentu sudah terhubung ke backend/database. Sejumlah halaman pengelolaan, pelacakan, percakapan, edukasi, dan statistik dashboard masih berupa prototype atau belum terintegrasi penuh. Jangan gunakan untuk menerima laporan nyata atau sebagai layanan produksi sebelum melakukan peninjauan keamanan, pengujian, serta konfigurasi deployment.

![Mockup antarmuka RuangAman](docs/mockups/mockup_RuangAman.png)

## Daftar Isi

- [Fitur dan status implementasi](#fitur-dan-status-implementasi)
- [Teknologi](#teknologi)
- [Struktur proyek](#struktur-proyek)
- [Persyaratan](#persyaratan)
- [Menjalankan secara lokal](#menjalankan-secara-lokal)
- [Routing dan akses](#routing-dan-akses)
- [Skema dan data awal](#skema-dan-data-awal)
- [Pemeriksaan manual](#pemeriksaan-manual)
- [Keamanan dan batasan yang diketahui](#keamanan-dan-batasan-yang-diketahui)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

## Fitur dan status implementasi

### Sudah memiliki alur backend

- Login menggunakan email dan password; role Admin, Satgas, atau Pelapor menentukan dashboard tujuan.
- Logout, PHP session, dan pemeriksaan role untuk route yang dilindungi.
- Form laporan empat tahap untuk mode anonim atau teridentifikasi.
- Validasi server-side dan pemeriksaan CSRF untuk pengiriman laporan.
- Penyimpanan laporan, riwayat status awal, serta metadata bukti dalam transaksi PDO.
- Upload bukti dibatasi pada JPG/JPEG, PNG, dan PDF; ukuran maksimal 10 MB per file dan maksimal 5 file. File disimpan di luar direktori publik sesuai konfigurasi.
- Laporan anonim dibuat tanpa `id_user`; kode akses dibuat acak dan hanya hash-nya disimpan. Laporan juga menerima kode tiket dan token QR.
- Laporan teridentifikasi dihubungkan dengan akun berdasarkan email. Jika akun belum ada, handler membuat akun Pelapor dan menyimpan email serta NIM/NIP.

### Prototype atau belum terintegrasi penuh

- Dashboard memuat informasi profil akun dari database, tetapi statistik dan daftar laporan pada tampilannya masih menggunakan data contoh.
- Halaman lacak laporan menerima kode tiket/kode akses dan mengarahkan ke halaman detail, tetapi pengambilan serta verifikasi laporan dari database belum menjadi alur yang terintegrasi.
- Halaman detail laporan, manajemen pengguna, verifikasi, chat, edukasi, dan kontak darurat belum seluruhnya membaca atau mengubah data melalui backend.
- Halaman magic link tersedia, tetapi login aktif saat ini menggunakan email dan password.

## Teknologi

- PHP native untuk router, validasi request, autentikasi, dan pemrosesan laporan.
- MySQL/MariaDB melalui PDO.
- HTML, CSS, dan JavaScript ES Modules.
- Bootstrap 5.3.8 dan Font Awesome 6.7.2 melalui CDN.

Repository tidak menggunakan `composer.json` atau `package.json`; pustaka antarmuka dimuat dari CDN.

## Struktur proyek

```text
ruang-aman/
├── index.php                          # Router halaman dan pemeriksaan authorization
├── backend/
│   ├── config/                        # Konfigurasi aplikasi, database, dan upload
│   ├── includes/                      # PDO, session, CSRF, validasi, RBAC, upload
│   ├── processes/                     # Handler login, laporan, dan pemeriksaan manual
│   ├── tests/                         # Skrip pemeriksaan manual
│   └── README.md                      # Dokumentasi komponen backend
├── database/
│   ├── schema.sql                     # Skema awal database
│   ├── migrations/                    # Saat ini belum ada migration SQL
│   ├── seeds/                         # Data master dan akun contoh
│   └── README.md                      # Panduan setup database
├── frontend/
│   ├── css/                           # Gaya global
│   ├── images/                        # Aset gambar
│   ├── js/                            # Layout bersama dan perilaku form
│   ├── pages/                         # Halaman PHP yang dipanggil router
│   ├── pdf/                           # Dokumen contoh
│   └── README.md                      # Catatan struktur frontend
├── docs/                              # Mockup, referensi database, dan workflow
└── README.md
```

File unggahan bukti diarahkan ke direktori di luar `htdocs`, sebagaimana ditentukan oleh `backend/config/storage.php`.

## Persyaratan

- PHP 8.0 atau lebih baru dengan ekstensi PDO MySQL dan Fileinfo.
- Apache dan MySQL/MariaDB, misalnya melalui XAMPP; atau PHP built-in server dan MySQL/MariaDB.
- Browser modern.
- Koneksi internet untuk memuat Bootstrap dan Font Awesome dari CDN.

## Menjalankan secara lokal

### XAMPP

1. Clone repository ke direktori `htdocs`, misalnya `C:\xampp\htdocs\ruang-aman`.
2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buka phpMyAdmin di `http://localhost/phpmyadmin`.
4. Import `database/schema.sql`. File ini membuat database `ruang_aman` beserta tabel-tabelnya.
5. Pilih database `ruang_aman`, lalu import `database/seeds/00_seed.sql` untuk mengisi role, kategori laporan, kategori edukasi, dan lokasi.
6. Opsional: import `database/seeds/01_add_account-admin-satgas-pelapor_to_users.sql` untuk akun contoh lokal. Akun tersebut hanya untuk pengembangan.
7. Periksa `backend/config/database.php` dan sesuaikan koneksi lokal jika diperlukan. Nilai bawaan: host `localhost`, port `3306`, database `ruang_aman`, username `root`, password kosong.
8. Buka `http://localhost/ruang-aman/`. Route awal tanpa parameter `page` adalah halaman login.

### PHP built-in server

Dari root proyek, jalankan:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000/`. Database MySQL/MariaDB tetap harus disiapkan untuk login dan pengiriman laporan.

Saat ini folder `database/migrations/` belum berisi migration SQL. Untuk database yang sudah ada, bandingkan struktur dengan `database/schema.sql` sebelum melakukan perubahan manual; cadangkan data terlebih dahulu. Panduan tambahan tersedia di [database/README.md](database/README.md).

## Routing dan akses

Halaman dipilih menggunakan parameter `page`, contohnya `http://localhost/ruang-aman/index.php?page=report-form`. Pemeriksaan akses route terpusat berada di `backend/includes/authorization.php`; route yang tidak dicantumkan pada aturan akses tersebut bersifat publik.

| Area | Route |
| --- | --- |
| Login | `login`, `login-pelapor`, `login-satgas`, `login-admin` (semuanya menampilkan form login yang sama) |
| Informasi publik | `beranda`, `edukasi`, `detail-edukasi`, `kontak-darurat`, `detail-kontak` |
| Pelaporan dan pelacakan | `report-form`, `berhasil`, `berhasil-identitas`, `lacak-laporan`, `detail-laporan` |
| Dashboard umum | `dashboard` (Admin, Satgas, dan Pelapor yang sudah login) |
| Dashboard Pelapor | `dashboard-pelapor` |
| Dashboard dan halaman Admin | `dashboard-admin`, `detail-laporan-admin`, `pengguna-admin`, `detail-pengguna-admin`, `form-pengguna-admin` |
| Dashboard dan halaman Satgas | `dashboard-satgas`, `detail-laporan-satgas`, `verifikasi-laporan-satgas`, `hasil-verifikasi-laporan-satgas`, `chat-list`, `chat-detail` |
| Halaman tambahan | `magic-link` |

Semua route pada tabel di atas memiliki target file di `frontend/pages/`. Namun, keberadaan halaman/rute tidak berarti fitur di dalamnya sudah terhubung ke database. Lihat [Fitur dan status implementasi](#fitur-dan-status-implementasi).

Form laporan dimulai dari `report-form` dan diproses oleh `backend/processes/report.php`. Penjelasan tahap form tersedia di [frontend/README.md](frontend/README.md).

## Skema dan data awal

`database/schema.sql` membuat 15 tabel dengan InnoDB dan `utf8mb4`, meliputi:

- Akun dan role: `roles`, `users`, `magic_links`.
- Master pelaporan: `categories`, `locations`.
- Pelaporan dan penanganan: `reports`, `evidences`, `assignments`, `report_verifications`, `status_histories`, `messages`, `notifications`.
- Edukasi: `education_categories`, `education_contents`.
- Kontak layanan: `emergency_contacts`.

Pada skema saat ini, `reports.status` dan `reports.concern_level` masih berupa kolom enum/numerik di tabel laporan. Seed `00_seed.sql` mengisi data master; seed akun contoh terpisah dan bersifat opsional. Lihat [database/README.md](database/README.md) untuk rincian import.

## Pemeriksaan manual

Jalankan Apache/PHP dan MySQL, lalu buka skrip berikut melalui browser:

```text
http://localhost/ruang-aman/backend/tests/auth_test.php
http://localhost/ruang-aman/backend/tests/session_test.php
http://localhost/ruang-aman/backend/tests/test-db.php
http://localhost/ruang-aman/backend/tests/test_csrf.php
http://localhost/ruang-aman/backend/tests/test_report.php
http://localhost/ruang-aman/backend/processes/test_request_validation.php
http://localhost/ruang-aman/backend/processes/test_rbac.php
```

Skrip tersebut merupakan pemeriksaan manual, bukan test suite otomatis. `test_report.php` hanya tersedia saat `backend/config/app.php` menggunakan environment `development`. Informasi lebih lanjut ada di [backend/README.md](backend/README.md).

## Keamanan dan batasan yang diketahui

- `backend/config/app.php` saat ini disetel ke `development` dengan debug aktif; ubah konfigurasi dan tinjau seluruh pengaturan sebelum deployment.
- Jangan menyimpan kredensial produksi di repository. Gunakan konfigurasi rahasia untuk lingkungan deployment.
- Akun Pelapor yang dibuat otomatis oleh pengiriman laporan pada versi ini tidak diberi password oleh handler. Login mensyaratkan password valid, jadi pembuatan akun belum sekaligus menyediakan mekanisme aktivasi atau penetapan password bagi akun tersebut.
- Pastikan kode akses anonim dan kode tiket disimpan dengan aman. Kode akses plaintext hanya tersedia pada hasil pengiriman di session; hash yang tersimpan di database tidak dapat digunakan untuk menampilkan kode aslinya.
- Status halaman lacak, detail, dashboard, dan fungsi pengelolaan harus diuji dan diintegrasikan sebelum dianggap sebagai fitur operasional.
- Karena aplikasi menangani data sensitif, lakukan review keamanan dan pengujian menyeluruh sebelum penggunaan nyata.

## Kontribusi

1. Buat branch terpisah untuk setiap task.
2. Batasi perubahan sesuai scope dan ikuti pola struktur repository.
3. Uji alur yang terdampak secara lokal.
4. Perbarui dokumentasi terkait ketika implementasi atau cara penggunaan berubah.
5. Ajukan pull request yang menjelaskan perubahan dan langkah pengujian.

Panduan workflow tersedia di [docs/workflow/developer.md](docs/workflow/developer.md).

## Lisensi

Lisensi proyek belum ditetapkan di repository. Hubungi pemilik repository sebelum menggunakan, mendistribusikan, atau memodifikasi proyek di luar pengembangan internal.
