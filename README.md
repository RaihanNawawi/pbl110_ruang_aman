# RuangAman

RuangAman adalah aplikasi web untuk pelaporan kekerasan dan pelecehan di lingkungan Politeknik Negeri Batam. Proyek ini menggunakan PHP native, MySQL/MariaDB, HTML, CSS, dan JavaScript.

> **Status proyek:** masih dalam pengembangan dan belum siap digunakan untuk menangani laporan nyata atau sebagai layanan produksi. Pengiriman laporan, autentikasi, sesi, dan pemeriksaan akses route tertentu sudah terhubung ke backend/database. Pelacakan laporan, pengelolaan kasus dan percakapan, serta sebagian besar statistik dashboard masih berupa prototype atau belum terintegrasi penuh.

![Mockup antarmuka RuangAman](docs/mockups/mockup_RuangAman.png)

## Daftar Isi

- [Fitur dan status implementasi](#fitur-dan-status-implementasi)
- [Teknologi](#teknologi)
- [Struktur proyek](#struktur-proyek)
- [Persyaratan](#persyaratan)
- [Menjalankan secara lokal](#menjalankan-secara-lokal)
- [Routing dan akses](#routing-dan-akses)
- [Skema, seed, dan migration](#skema-seed-dan-migration)
- [Pemeriksaan manual](#pemeriksaan-manual)
- [Keamanan dan batasan yang diketahui](#keamanan-dan-batasan-yang-diketahui)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

## Fitur dan status implementasi

### Alur yang sudah terhubung ke backend

- Login menggunakan email dan password; role Admin, Satgas, atau Pelapor menentukan dashboard tujuan.
- Pengguna yang sudah login dapat mengedit profil dari dashboard; password ditampilkan sebagai placeholder dan perubahan password memerlukan verifikasi password saat ini.
- Logout, PHP session, dan pemeriksaan akses berbasis role (RBAC) untuk route yang dilindungi.
- Formulir laporan empat tahap mendukung mode anonim maupun teridentifikasi.
- Handler laporan memvalidasi input dan token CSRF, memeriksa kategori/lokasi/urgensi dari data master, dan menyimpan laporan beserta bukti dalam transaksi PDO.
- Setelah pengiriman berhasil, endpoint backend membuat bukti PDF sesuai mode laporan dari data tersimpan; identitas teridentifikasi dan kode akses anonim hanya disertakan pada PDF yang sesuai.
- Upload bukti menerima JPG/JPEG, PNG, dan PDF, maksimal 10 MB per file dan 5 file per laporan. File disimpan di luar direktori publik.
- Laporan anonim dibuat tanpa akun pengguna. Kode akses dibuat acak dan disimpan sebagai hash; kode akses aslinya ditampilkan pada hasil pengiriman.
- Laporan teridentifikasi dihubungkan ke akun berdasarkan email atau membuat akun Pelapor baru. Data nama, email, dan NIM/NIP disimpan pada `users`; password awal berupa NIM/NIP yang di-hash.
- Setiap laporan baru menggunakan status awal **Diterima** dan tingkat urgensi dari tabel master `status` dan `concern_level`.
- Admin dapat mengelola kategori edukasi dan artikel melalui CMS. Thumbnail artikel diunggah sebagai satu file lokal JPG, PNG, atau WebP dengan ukuran maksimal 5 MB. Halaman publik membaca artikel berstatus `published`; isi artikel ditampilkan sebagai teks biasa.
- CMS kontak darurat mengelola data `emergency_contacts`; halaman publik hanya menampilkan kontak aktif.

### Prototype atau belum terintegrasi penuh

- Dashboard mengambil profil, daftar laporan, dan rekap statistik dari database. Hanya Admin yang dapat melihat rekapitulasi kasus dan mengunduh PDF sesuai filter periode/kategori. PDF memuat ringkasan serta kode tiket, kategori, status, urgensi, dan waktu laporan tanpa identitas pelapor atau kronologi.
- Halaman lacak menerima kode tiket/kode akses dan mengarahkan pengguna ke halaman detail, tetapi pencarian dan verifikasi laporan dari database belum menjadi alur yang terintegrasi.
- Halaman detail laporan, verifikasi, dan chat belum seluruhnya membaca atau mengubah data melalui backend.
- QR dan halaman magic-link tidak lagi menjadi bagian dari alur aktif.

## Teknologi

- PHP native untuk router, autentikasi, validasi request, dan pemrosesan laporan.
- Composer untuk mengelola Dompdf dan dependensi backend.
- MySQL/MariaDB melalui PDO.
- HTML, CSS, dan JavaScript ES Modules.
- Bootstrap 5.3.8 dan Font Awesome 6.7.2 melalui CDN.

Pustaka antarmuka dimuat dari CDN; dependensi PHP dikelola melalui `composer.json` dan `composer.lock`.

## Struktur proyek

```text
ruang-aman/
├── index.php                          # Router halaman dan pemeriksaan authorization
├── backend/
│   ├── config/                        # Konfigurasi aplikasi, database, dan upload bukti
│   ├── includes/                      # PDO, session, CSRF, validasi, RBAC, helper, upload
│   ├── processes/                     # Handler autentikasi/laporan dan pemeriksaan manual
│   └── README.md                      # Dokumentasi komponen backend
├── database/
│   ├── schema.sql                     # Skema database saat ini
│   ├── migrations/                    # Migration perubahan skema
│   ├── seeds/                         # Data master dan akun contoh
│   │   ├── 00_seed.sql                # Data master
│   │   ├── 01_add_account-admin-satgas-pelapor_to_users.sql # Akun contoh lokal
│   │   ├── 02_seed_emergency_contacts.sql # Kontak layanan Batam
│   │   └── 03_seed_education_articles.sql # Artikel edukasi contoh
│   └── README.md                      # Panduan setup dan migration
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

File unggahan bukti disimpan di direktori di luar `htdocs`, sesuai konfigurasi `backend/config/storage.php`.

## Persyaratan

- PHP 8.0 atau lebih baru dengan ekstensi PDO MySQL dan Fileinfo.
- Apache dan MySQL/MariaDB, misalnya melalui XAMPP; atau PHP built-in server dan MySQL/MariaDB.
- Browser modern.
- Koneksi internet untuk memuat Bootstrap dan Font Awesome dari CDN.
- Composer 2 untuk memasang dependensi PHP.
- Ekstensi PHP DOM dan MBString untuk Dompdf; GD diperlukan bila PDF memproses gambar.

## Menjalankan secara lokal

### XAMPP

Setelah clone repository, jalankan `composer install` dari root proyek untuk memasang dependensi PHP sebelum menguji fitur PDF.

1. Clone repository ke direktori `htdocs`, misalnya `C:\xampp\htdocs\ruang-aman`.
2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buka phpMyAdmin di `http://localhost/phpmyadmin`.
4. Import `database/schema.sql` untuk membuat database `ruang_aman` beserta tabel-tabelnya.
5. Pilih database `ruang_aman`, lalu import `database/seeds/00_seed.sql` untuk mengisi role, kategori laporan, kategori edukasi, lokasi, status, dan tingkat urgensi.
6. Import `database/seeds/02_seed_emergency_contacts.sql` untuk mengisi kontak darurat Batam yang ditampilkan pada halaman Kontak Darurat.
7. Import `database/seeds/03_seed_education_articles.sql` untuk menambahkan empat artikel edukasi contoh yang tampil di halaman publik.
8. Opsional: import `database/seeds/01_add_account-admin-satgas-pelapor_to_users.sql` untuk membuat akun contoh lokal. Akun tersebut hanya untuk pengembangan.
9. Periksa `backend/config/database.php` dan sesuaikan koneksi lokal jika diperlukan. Nilai bawaan: host `localhost`, port `3306`, database `ruang_aman`, username `root`, password kosong.
10. Buka `http://localhost/ruang-aman/`. Tanpa parameter `page`, aplikasi menampilkan halaman login.

### PHP built-in server

Dari root proyek, jalankan:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000/`. Database MySQL/MariaDB tetap diperlukan untuk menguji login dan pengiriman laporan.

Panduan database lebih lanjut tersedia di [database/README.md](database/README.md). Jangan gunakan kredensial bawaan atau akun contoh untuk deployment.

## Routing dan akses

Route halaman ditentukan oleh parameter `page` pada `index.php`. Contoh: `http://localhost/ruang-aman/index.php?page=report-form`. Pemeriksaan akses terpusat berada di `backend/includes/authorization.php`; route yang tidak tercantum pada aturan akses tersebut bersifat publik.

| Area | Route |
| --- | --- |
| Login | `login`, `login-pelapor`, `login-satgas`, `login-admin` (semuanya menampilkan form login yang sama) |
| Informasi publik | `beranda`, `edukasi`, `detail-edukasi`, `kontak-darurat`, `detail-kontak` |
| Pelaporan dan pelacakan | `report-form`, `berhasil`, `lacak-laporan`, `detail-laporan` |
| Dashboard umum | `dashboard` (Admin, Satgas, dan Pelapor yang sudah login), `edit-profil` |
| Dashboard Pelapor | `dashboard-pelapor` |
| Dashboard dan halaman Admin | `dashboard-admin`, `detail-laporan-admin`, `manajemen-pengguna`, `detail-pengguna`, `form-pengguna`, `manajemen-konten`, `form-kategori-edukasi`, `form-edukasi-artikel` |
| Dashboard dan halaman Satgas | `dashboard-satgas`, `detail-laporan-satgas` |

Route `verifikasi-laporan-satgas`, `hasil-verifikasi-laporan-satgas`, `chat-list`, dan `chat-detail` masih tercantum pada router, tetapi file halaman tujuannya belum tersedia sehingga belum dapat digunakan. Route `magic-link` sudah dihapus karena halaman tujuannya tidak tersedia. Formulir pelaporan dimulai dari `report-form` dan dikirim ke `backend/processes/report.php`; penjelasan UI tersedia di [frontend/README.md](frontend/README.md).

## Skema, seed, dan migration

`database/schema.sql` membuat 15 tabel dengan InnoDB dan `utf8mb4`:

- Akun: `roles`, `users`.
- Data master: `categories`, `locations`, `status`, `concern_level`.
- Laporan dan penanganan: `reports`, `evidences`, `assignments`, `report_verifications`, `messages`, `notifications`.
- Edukasi dan layanan: `education_categories`, `education_contents`, `emergency_contacts`.

Seed `00_seed.sql` mengisi data master. Seed `02_seed_emergency_contacts.sql` menambahkan kanal ambulans Batam Siaga 112, Call Center Polri 110, dan kontak umum Polibatam untuk meminta sambungan ke Satgas PPKS/PPKPT. Seed kontak ini aman dijalankan ulang dan tidak menimpa perubahan kontak yang sudah ada. Seed `03_seed_education_articles.sql` menambahkan empat artikel contoh yang diterbitkan dan aman dijalankan ulang berdasarkan slug. Seed `01_add_account-admin-satgas-pelapor_to_users.sql` bersifat opsional dan hanya untuk akun pengembangan.

Migration `001_normalize_report_status_and_concern_level.sql` memperbarui database yang dibuat dari skema lama: menambah tabel master status/urgensi, menghubungkannya ke laporan, serta menghapus kolom status/urgensi lama dan ketergantungan QR/status history. Jalankan migration ini **satu kali** hanya pada database lama yang belum menerapkannya. Instalasi baru cukup mengimpor `schema.sql` dan seed. Cadangkan database sebelum menjalankan migration. Detail tersedia di [database/README.md](database/README.md).

## Pemeriksaan manual

Uji template PDF Dompdf tersedia sebagai skrip CLI mandiri dan tidak memerlukan database. Dari root proyek, jalankan:

```powershell
php backend/processes/generate_report_pdf_samples.php
```

PDF contoh anonim dan teridentifikasi akan dibuat pada `backend/processes/pdf-samples/`. Generator menggunakan template PDF yang sama dengan endpoint unduhan dan memeriksa kode akses, NIM, serta urutan instruksi. Data pada kedua PDF adalah data uji, bukan laporan nyata; direktori output diabaikan oleh Git.

## Keamanan dan batasan yang diketahui

- `backend/config/app.php` saat ini menggunakan environment `development` dengan debug aktif. Ubah konfigurasi tersebut dan tinjau seluruh pengaturan sebelum deployment.
- Jangan menyimpan kredensial produksi di repository; gunakan konfigurasi rahasia untuk lingkungan deployment.
- Password default akun Pelapor baru adalah NIM/NIP dan disimpan dalam bentuk hash. NIM/NIP mudah ditebak; mekanisme ini hanya untuk pengembangan dan password perlu diganti sebelum penggunaan nyata.
- Pelacakan, detail, dan sebagian besar fitur pengelolaan belum terintegrasi penuh. Jangan mengandalkan tampilan prototype untuk informasi status laporan sebenarnya.
- Aplikasi menangani informasi sensitif. Lakukan review keamanan dan pengujian menyeluruh sebelum digunakan untuk laporan nyata.

## Kontribusi

1. Buat branch terpisah untuk setiap task.
2. Batasi perubahan sesuai scope dan ikuti pola struktur repository.
3. Uji alur yang terdampak secara lokal.
4. Perbarui dokumentasi terkait ketika implementasi atau cara penggunaan berubah.
5. Ajukan pull request yang menjelaskan perubahan dan langkah pengujian.

Panduan workflow tersedia di [docs/workflow/developer.md](docs/workflow/developer.md).

## Lisensi

Lisensi proyek belum ditetapkan di repository. Hubungi pemilik repository sebelum menggunakan, mendistribusikan, atau memodifikasi proyek di luar pengembangan internal.
