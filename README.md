# RuangAman

RuangAman adalah prototipe aplikasi pelaporan kekerasan dan pelecehan di lingkungan kampus Politeknik Negeri Batam. Proyek ini dirancang untuk menyediakan ruang aman bagi civitas akademika melalui alur pelaporan, pelacakan kasus, edukasi, bantuan darurat, serta dashboard untuk pelapor, Satgas PPKS, dan administrator.

> **Status proyek:** antarmuka prototipe aktif. Sistem autentikasi, penyimpanan database, API, dan pemrosesan data sisi server belum diimplementasikan. Data dan laporan yang ditampilkan saat ini masih berupa konten demonstrasi.

![Mockup antarmuka RuangAman](docs/mockups/mockup_RuangAman.png)

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Struktur Direktori](#struktur-direktori)
- [Persyaratan](#persyaratan)
- [Menjalankan Secara Lokal](#menjalankan-secara-lokal)
- [Pemetaan Halaman](#pemetaan-halaman)
- [Status Implementasi](#status-implementasi)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

## Fitur

### Pelapor

- Membuat laporan secara teridentifikasi atau anonim.
- Mengisi data diri, detail kejadian, identitas pelaku, dan bukti pendukung.
- Meninjau kembali informasi sebelum mengirim laporan.
- Melacak laporan menggunakan nomor tiket, kode akses, atau email.
- Melihat detail status dan riwayat komunikasi dengan Satgas.
- Mengunduh bukti laporan dalam format PDF.

### Satgas PPKS

- Melihat daftar kasus yang ditugaskan.
- Menelusuri kasus berdasarkan tiket dan status penanganan.
- Memverifikasi informasi dan bukti laporan.
- Mengirim catatan tindak lanjut kepada pelapor.
- Mengelola percakapan terkait laporan.

### Administrator

- Melihat ringkasan dan daftar laporan.
- Menugaskan penanganan laporan kepada anggota Satgas.
- Mengelola data pengguna dan akun petugas.
- Melihat rekapitulasi laporan.

### Informasi dan Dukungan

- Membaca artikel edukasi tentang kekerasan di lingkungan kampus.
- Menelusuri panduan pencegahan, pelaporan, dan dukungan korban.
- Menemukan kontak darurat dan layanan bantuan.

## Teknologi

- **PHP** — struktur halaman dan konfigurasi aplikasi dasar.
- **HTML5** — struktur konten halaman.
- **CSS3** — penataan antarmuka dan responsivitas.
- **JavaScript ES Modules** — pemuatan layout dan fungsi antarmuka.
- **Bootstrap 5.3.8** — komponen, grid, navigasi, modal, dan offcanvas.
- **Font Awesome 6.7.2** — ikon antarmuka.

Bootstrap, Font Awesome, dan aset eksternal terkait dimuat melalui CDN. Belum ada Composer atau package manager JavaScript yang dikonfigurasi dalam repository ini.

## Struktur Direktori

```text
ruang-aman/
├── index.php                 # Titik masuk utama
├── backend/
│   ├── README.md             # Panduan struktur dan tanggung jawab backend
│   ├── config/               # Konfigurasi aplikasi dan database
│   ├── includes/             # Loader dan komponen backend bersama
│   ├── processes/            # Kerangka pemrosesan, termasuk autentikasi
│   └── tests/                # Tempat pengujian backend
├── frontend/
│   ├── css/style.css         # Gaya utama aplikasi
│   ├── js/layout.js          # Metadata dan pemuatan layout reusable
│   ├── images/               # QR dan aset gambar
│   ├── pdf/                  # Contoh bukti laporan PDF
│   └── pages/                # Halaman PHP untuk seluruh peran
└── docs/
    ├── mockups/              # Mockup antarmuka
    └── workflow/             # Panduan alur kerja repository
```

Catatan: koneksi database PDO tersedia melalui `backend/includes/database.php`; komponen backend lainnya masih dikerjakan melalui issue masing-masing. Lihat [backend/README.md](backend/README.md) untuk konfigurasi lokal dan tanggung jawab setiap berkas.

## Persyaratan

- PHP terpasang dan dapat dijalankan melalui XAMPP atau PHP CLI.
- Web server lokal, seperti Apache pada XAMPP.
- Browser modern dengan dukungan JavaScript dan fitur CSS terbaru.
- Koneksi internet untuk memuat Bootstrap dan Font Awesome melalui CDN.

Versi PHP tidak ditetapkan secara eksplisit dalam kode maupun package manifest saat ini.

## Menjalankan Secara Lokal

### Menggunakan XAMPP

1. Pastikan Apache dan folder XAMPP telah tersedia.
2. Clone repository ke direktori `htdocs`:

   ```bash
   git clone https://github.com/RaihanNawawi/pbl110_ruang_aman.git
   ```

3. Pindahkan atau letakkan folder proyek sebagai:

   ```text
   C:\xampp\htdocs\ruang-aman
   ```

4. Jalankan Apache melalui XAMPP Control Panel.
5. Buka salah satu alamat berikut:

   ```text
   http://localhost/ruang-aman/
   http://localhost/ruang-aman/frontend/pages/login.php
   ```

### Menggunakan PHP CLI

Dari direktori proyek, jalankan:

```bash
php -S localhost:8000
```

Kemudian buka `http://localhost:8000/index.php` atau halaman PHP langsung di bawah `frontend/pages/`.

> Karena beberapa tautan internal masih menggunakan ekstensi `.html`, sedangkan berkas implementasinya menggunakan `.php`, URL pada prototipe perlu dipetakan atau diselaraskan saat pengembangan routing berikutnya.

## Pemetaan Halaman

| Area | Contoh berkas |
| --- | --- |
| Beranda | `index.php` |
| Pelaporan | `frontend/pages/data-diri.php`, `detail-kejadian.php`, `pelaku-bukti.php`, `konfirmasi.php`, `berhasil.php` |
| Pelacakan | `frontend/pages/lacak-laporan.php`, `detail-laporan.php` |
| Login dan akses | `frontend/pages/login.php`, `login-pelapor.php`, `login-satgas.php`, `login-admin.php` |
| Dashboard Pelapor | `frontend/pages/dashboard-pelapor.php` |
| Dashboard Satgas | `frontend/pages/dashboard-satgas.php`, `verifikasi-laporan-satgas.php`, `detail-laporan-satgas.php` |
| Dashboard Admin | `frontend/pages/dashboard-admin.php`, `pengguna-admin.php`, `form-pengguna-admin.php`, `detail-laporan-admin.php` |
| Edukasi | `frontend/pages/edukasi.php`, `detail-edukasi.php` |
| Bantuan darurat | `frontend/pages/kontak-darurat.php`, `detail-kontak.php` |

## Status Implementasi

Fitur berikut masih berupa prototipe antarmuka dan belum terhubung ke data nyata:

- autentikasi pelapor, Satgas, dan administrator;
- penyimpanan serta pengambilan laporan dari database;
- validasi dan otorisasi pengguna;
- perubahan status laporan dan penugasan Satgas;
- percakapan antarperan;
- pencarian artikel dan penyaringan kasus;
- unduhan bukti laporan dinamis;
- routing URL yang konsisten antara ekstensi PHP dan tautan HTML.

Untuk penggunaan produksi, proyek membutuhkan rancangan database, mekanisme autentikasi yang aman, perlindungan sesi dan CSRF, penyimpanan bukti yang terkontrol, audit log, kebijakan privasi, serta prosedur penanganan insiden dan retensi data.

## Kontribusi

1. Fork repository dan buat branch dari branch utama.
2. Gunakan nama branch yang singkat dan deskriptif.
3. Pastikan perubahan hanya mencakup satu tujuan yang jelas.
4. Uji halaman pada perangkat desktop dan mobile sebelum mengajukan perubahan.
5. Perbarui README atau dokumentasi terkait apabila struktur, URL, atau cara menjalankan proyek berubah.
6. Buat pull request yang menjelaskan masalah, solusi, dan cara pengujian.

Dokumentasi alur kerja pengembang tersedia di `docs/workflow/developer.md`.

## Lisensi

Lisensi proyek belum ditetapkan dalam repository saat ini. Hubungi pemilik repository sebelum menggunakan, mendistribusikan, atau memodifikasi proyek untuk kebutuhan di luar pengembangan internal.
