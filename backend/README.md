# Struktur Backend

Direktori ini menyediakan struktur dan komponen bersama untuk pengembangan Backend Core & Security aplikasi RuangAman. Komponen yang telah diimplementasikan mencakup koneksi database, session, CSRF Protection, pengiriman laporan, dan Secure Evidence Upload. Fitur backend lainnya dikembangkan sesuai pembagian issue masing-masing.

## Direktori dan berkas

| Lokasi | Tanggung jawab yang direncanakan |
| --- | --- |
| `config/` | Konfigurasi aplikasi. |
| `config/app.php` | Konfigurasi umum aplikasi. |
| `config/database.php` | Konfigurasi koneksi database dalam bentuk array. |
| `config/storage.php` | Konfigurasi lokasi penyimpanan bukti, batas ukuran, jumlah file, ekstensi, dan MIME type yang diperbolehkan. |
| `includes/` | Komponen backend yang dapat digunakan bersama. |
| `includes/includes.php` | Loader komponen backend. |
| `includes/database.php` | Helper `getDBConnection()` untuk mendapatkan koneksi PDO bersama. |
| `includes/request.php` | Pemrosesan dan validasi request. |
| `includes/session.php` | Menyediakan `start_session()` untuk konfigurasi keamanan/cookie dan inisialisasi session secara eksplisit. |
| `includes/authorization.php` | Autentikasi akses dan role-based access control (RBAC); implementasi menjadi lingkup issue terkait (BE-06). |
| `includes/csrf.php` | Menyediakan helper CSRF untuk membuat, mengambil, dan memverifikasi token menggunakan PHP Session. |
| `includes/evidence_upload.php` | Helper untuk validasi file bukti, penyimpanan file, penyimpanan metadata, dan cleanup jika proses gagal. |
| `includes/report_tracking.php` | Helper pelacakan laporan anonim (`password_verify`), otorisasi akses laporan/bukti, dan pengambilan detail laporan dari database. |
| `processes/` | Proses yang menangani alur aplikasi. |
| `processes/auth.php` | Login dengan satu form untuk Admin, Satgas, dan Pelapor; role menentukan dashboard. Juga menangani logout. |
| `processes/report.php` | Pemrosesan pengiriman laporan anonim dan teridentifikasi, validasi server-side, integrasi secure evidence upload, dan penyimpanan atomik menggunakan PDO Transaction. |
| `processes/report_pdf.php` | Membuat dan mengunduh bukti PDF dari submit baru atau laporan yang diakses lewat detail setelah pemeriksaan otorisasi. |
| `processes/generate_report_pdf_samples.php` | Generator PDF contoh untuk CLI; hanya untuk pengujian template, bukan endpoint aplikasi. |
| `processes/track_report.php` | Handler `POST` pelacakan laporan anonim (CSRF, validasi, verifikasi kode tiket + kode akses ter-hash, dan penyimpanan kode terverifikasi di session untuk unduh ulang PDF). |
| `processes/evidence.php` | Endpoint `GET` aman untuk pratinjau (`inline`) dan unduh (`download=1`) berkas bukti di luar direktori publik. |
| `processes/processes.php` | Berkas proses yang telah tersedia sebelumnya; dipertahankan dan tidak digantikan oleh kerangka baru. |

## Menggunakan koneksi database dari file PHP

Gunakan helper `getDBConnection()` agar seluruh kode aplikasi memakai konfigurasi dan pengaturan PDO yang sama. Jangan membuat koneksi PDO baru di setiap proses.

Sertakan helper dengan `require_once` menggunakan path relatif terhadap file PHP yang sedang berjalan. Contohnya, dari file di `backend/processes/`:

```php
require_once __DIR__ . '/../includes/database.php';

$pdo = getDBConnection();
```

Jika file berada langsung di direktori `backend/`, gunakan `__DIR__ . '/includes/database.php'`. `__DIR__` merujuk ke direktori file yang berisi kode tersebut, bukan direktori kerja server; sesuaikan jumlah `../` dengan lokasi file pemanggil.

Gunakan prepared statement untuk query yang menerima nilai dari pengguna atau sumber dinamis:

```php
$stmt = $pdo->prepare(
    'SELECT id_user, name FROM users WHERE id_user = :id'
);
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();
```

`getDBConnection()` mengembalikan objek `PDO`, menggunakan mode exception, dan mengatur hasil fetch menjadi associative array. Koneksi disimpan secara statis selama request yang sama, sehingga pemanggilan helper berikutnya menggunakan objek koneksi yang sama. Jika koneksi gagal, detail kesalahan dicatat di log server dan helper melempar `RuntimeException`; tangani kesalahan itu sesuai alur aplikasi dan jangan tampilkan detail internal database kepada pengguna.

Pengaturan koneksi berada di `config/database.php`. File tersebut harus mengembalikan array dengan kunci `host`, `port`, `database`, `username`, `password`, dan `charset`. Sesuaikan nilainya untuk lingkungan lokal. Jangan memasukkan kredensial produksi ke repository.

## Edit profil dan perubahan password

Pengguna yang sudah login dapat membuka Edit Profil dari dashboard melalui `form-pengguna.php`. Form hanya mengizinkan perubahan nama, email, NIM/NIP, dan password; role serta status akun tidak dapat diubah sendiri. Password tidak pernah dibaca atau ditampilkan dari database, hanya placeholder. Perubahan password memerlukan password saat ini dan konfirmasi password baru, lalu disimpan menggunakan `password_hash(..., PASSWORD_DEFAULT)`. Handler memvalidasi CSRF dan mengambil ID pengguna dari session. Fitur menggunakan tabel `users` yang sudah ada dan tidak membutuhkan migration database.

## Menggunakan session PHP

`includes/session.php` menyediakan satu fungsi `start_session()`. Memuat file dengan `require_once` tidak otomatis memulai session; panggil fungsi secara eksplisit sebelum mengirim output HTML atau header.

Saat dipanggil, fungsi akan:

1. Memeriksa `session_status()` dan kembali tanpa memulai ulang jika session sudah aktif.
2. Mengaktifkan `session.use_strict_mode` dan `session.use_only_cookies`.
3. Mengatur cookie session dengan path `/`, `HttpOnly`, dan `SameSite=Lax`. Atribut `Secure` aktif jika request menggunakan HTTPS.
4. Memanggil `session_start()`. Jika konfigurasi atau inisialisasi gagal, fungsi melempar `RuntimeException`.

Contoh penggunaan dari file di `backend/processes/`:

```php
require_once __DIR__ . '/../includes/session.php';

start_session();

$_SESSION['example'] = 'Nilai session';
$value = $_SESSION['example'];
unset($_SESSION['example']);
```

`$_SESSION` adalah array PHP untuk menyimpan dan membaca data di antara request dengan cookie Session ID yang sama. Jangan menyimpan data sensitif yang tidak diperlukan.


## Menggunakan CSRF Protection

`includes/csrf.php` menyediakan helper untuk melindungi request POST dari serangan Cross-Site Request Forgery (CSRF).

Helper ini menggunakan PHP Session untuk menyimpan token CSRF. Token dibuat menggunakan `random_bytes(32)` dan diverifikasi menggunakan `hash_equals()`.

### Fungsi yang tersedia

| Fungsi | Kegunaan |
| --- | --- |
| `csrf_ensure_session()` | Memastikan PHP Session aktif. |
| `csrf_token()` | Membuat atau mengambil token CSRF aktif. |
| `csrf_verify($token)` | Memverifikasi token yang diberikan. |
| `csrf_verify_request()` | Memverifikasi token dari request POST. |
| `csrf_field()` | Menghasilkan hidden input token untuk form HTML. |
| `csrf_require_valid_request()` | Menolak request jika token tidak valid dengan HTTP 403. |

### Menggunakan CSRF pada form

Untuk menggunakan token pada form HTML, panggil helper berikut:

```php
<?php
require_once __DIR__ . '/../includes/csrf.php';
?>

<form method="POST">
    <?= csrf_field() ?>

    <button type="submit">Kirim</button>
</form>
```

### Memverifikasi CSRF pada handler

Pada handler yang menerima request POST, lakukan pemeriksaan token sebelum menjalankan proses perubahan data:

```php
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

csrf_require_valid_request();

// Lanjutkan proses perubahan data setelah token valid.
```

Jika token tidak tersedia atau tidak sesuai dengan token pada session aktif, request akan dihentikan dengan HTTP 403 Forbidden.

## Pengiriman Laporan (Report Submission)

`processes/report.php` menangani pengiriman formulir pelaporan (`frontend/pages/report-form.php`) menggunakan HTTP `POST` dengan PHP Native dan koneksi PDO bersama (`getDBConnection()`).

### Alur Pemrosesan

1. **Verifikasi metode & CSRF**: Request selain `POST` ditolak dengan HTTP `405 Method Not Allowed`. Token CSRF diverifikasi melalui `csrf_require_valid_request()` (HTTP `403 Forbidden` jika tidak valid).
2. **Validasi input server-side**: Menggunakan `validate_request()` dari `includes/request.php` untuk memvalidasi `report_mode` (`anonymous` / `identified`), identitas (`reporter_name`, `identity_number`, dan `email` untuk mode `identified`), `incident_date` (format `Y-m-d` dan tidak di masa depan), `chronology` (10–1000 karakter), `perpetrator_category` (termasuk `perpetrator_category_other` maks. 50 karakter jika memilih `Lainnya`), `perpetrator_description` (3–500 karakter), dan `concern_level` (`1`–`5`).
3. **Validasi tabel master**: `category` divalidasi terhadap tabel `categories` dan `location` divalidasi terhadap tabel `locations`. Jika tidak valid, pengguna diarahkan kembali ke `?page=report-form` beserta pesan error dan nilai input sebelumnya di `$_SESSION`.
4. **Pembuatan kode aman (`random_bytes()`)**:
   - `ticket_code`: format unik `RA-YYYYMMDD-XXXXXXXX` (diperiksa keunikannya ke tabel `reports`).
   - `access_code` (khusus laporan `anonymous`): 10 karakter acak yang di-hash menggunakan `password_hash(..., PASSWORD_DEFAULT)` sebelum disimpan ke database (tidak pernah disimpan sebagai plaintext). Nilai plaintext dikirim sekali melalui session ke halaman `?page=berhasil`.
5. **Penyimpanan atomik (PDO Transaction)**:
   - Laporan `anonymous` disimpan dengan `id_user = NULL`.
   - Laporan `identified` menghubungkan `id_user` ke akun yang sudah terdaftar berdasarkan `email` aktif, atau membuat akun `Pelapor` baru secara otomatis dengan `name`, `email`, `identity_number`, dan `account_status = 'active'`. Password awal adalah NIM yang di-hash dengan `password_hash(..., PASSWORD_DEFAULT)`.
   - Baris laporan disimpan ke tabel `reports` dengan status awal `Diterima` dari tabel `status`, serta referensi tingkat urgensi dari tabel `concern_level`.
   - Status yang disimpan pada laporan adalah status terkini; perubahan status tidak memiliki tabel riwayat.
   - Jika terjadi kegagalan di tengah proses, seluruh perubahan dibatalkan melalui `$pdo->rollBack()`.
6. **Redirect berhasil**:
   - Semua mode diarahkan ke `?page=berhasil`; halaman yang sama menampilkan `ticket_code` dan, untuk mode anonim, `access_code` plaintext satu kali.

### Ringkasan pengerjaan sesi: akun Pelapor dari laporan teridentifikasi

- Form Data Diri menyediakan field **Nama Pelapor** untuk laporan teridentifikasi; nilai ditampilkan kembali pada ringkasan konfirmasi dan dipertahankan saat validasi gagal.
- Backend memvalidasi nama pelapor dan meneruskannya ke alur penyelesaian akun. Akun baru dibuat di tabel `users` menggunakan nama, email, serta NIM/NIP yang diisi; password awal menggunakan NIM/NIP yang sama dan disimpan sebagai hash.
- Laporan teridentifikasi yang menggunakan email akun aktif menghubungkan laporan ke akun tersebut. Jika nama, NIM/NIP, atau password akun lama masih kosong, nilainya dilengkapi tanpa menimpa nilai yang sudah ada.
- Pembuatan atau pembaruan akun dan penyimpanan laporan tetap berada dalam transaksi yang sama. Laporan anonim tidak membuat akun dan tidak meminta data nama.
- Perubahan menggunakan kolom `users` yang sudah tersedia; tidak ada kolom baru atau migrasi pada tabel `reports`.
- Pemeriksaan yang dijalankan: lint PHP untuk handler dan halaman form, pemeriksaan sintaks JavaScript, serta diagnostik PHP. Uji integrasi database belum dijalankan.

**Catatan keamanan:** NIM/NIP sebagai password awal mudah ditebak. Pelapor sebaiknya mengganti password tersebut setelah masuk.

## Secure Evidence Upload

Fitur Secure Evidence Upload digunakan untuk menerima dan menyimpan file bukti pendukung yang dikirim melalui formulir pelaporan RuangAman.

Implementasi dilakukan menggunakan PHP Native dan terintegrasi dengan proses pengiriman laporan pada `processes/report.php`.

### Komponen yang Digunakan

| Lokasi | Fungsi |
| --- | --- |
| `config/storage.php` | Mengatur lokasi penyimpanan, batas ukuran file, jumlah file, ekstensi, dan MIME type yang diperbolehkan. |
| `includes/evidence_upload.php` | Menyediakan fungsi validasi, penyimpanan file, penyimpanan metadata, dan penghapusan file jika terjadi kegagalan. |
| `processes/report.php` | Mengintegrasikan proses upload dengan pengiriman laporan dan transaksi database. |
| `frontend/pages/report-form.php` | Menyediakan input file bukti melalui formulir pelaporan. |

### Ketentuan Upload File

Ketentuan file bukti yang diterapkan:

- Format yang diperbolehkan: JPG, JPEG, PNG, dan PDF.
- Ukuran maksimal setiap file: 10 MB.
- Jumlah maksimal file dalam satu laporan: 5 file.
- Validasi dilakukan di sisi server menggunakan ekstensi dan MIME type.
- MIME type diperiksa menggunakan `finfo_file()`.
- Nama file penyimpanan dibuat secara acak menggunakan `random_bytes()`.
- File disimpan di luar direktori publik aplikasi.

### Konfigurasi Penyimpanan

Konfigurasi upload berada di `config/storage.php`.

Konfigurasi mencakup:

- `evidence_directory`: lokasi penyimpanan fisik file bukti.
- `max_file_size`: batas ukuran maksimal setiap file.
- `max_file_count`: batas jumlah file dalam satu laporan.
- `allowed_extensions`: daftar ekstensi yang diperbolehkan.
- `allowed_mime_types`: daftar MIME type yang diperbolehkan.

Pada lingkungan pengembangan lokal, direktori penyimpanan berada di luar folder `htdocs` agar file bukti tidak dapat diakses langsung melalui URL publik.
Direktori tersebut dibuat otomatis saat bukti pertama kali diunggah; pastikan proses PHP memiliki izin untuk membuat dan menulis direktori di lokasi konfigurasi.

### Alur Proses Upload

1. Pelapor memilih file bukti melalui formulir pelaporan.
2. Form mengirimkan file menggunakan metode `POST` dengan `multipart/form-data`.
3. `processes/report.php` menerima file melalui `$_FILES['evidences']`.
4. Fungsi `evidence_validate_uploads()` memeriksa struktur file, status upload, ukuran, ekstensi, dan MIME type.
5. Jika validasi berhasil, proses penyimpanan laporan dimulai menggunakan PDO Transaction.
6. Fungsi `evidence_store_uploads()` membuat nama file acak dan memindahkan file ke direktori penyimpanan menggunakan `move_uploaded_file()`.
7. Metadata file disimpan ke tabel `evidences` menggunakan PDO prepared statement dan dihubungkan dengan `id_report`.
8. Jika seluruh proses berhasil, transaksi database di-commit.
9. Jika terjadi kegagalan, transaksi database di-rollback dan file yang sudah dipindahkan dibersihkan menggunakan `evidence_cleanup_files()`.

### Struktur Metadata Database

Informasi file bukti disimpan pada tabel `evidences` dengan kolom:

| Kolom | Keterangan |
| --- | --- |
| `id_evidence` | ID unik bukti. |
| `id_report` | ID laporan yang memiliki bukti. |
| `file_name` | Nama file acak yang disimpan. |
| `file_path` | Lokasi penyimpanan file. |
| `file_type` | MIME type file. |
| `file_size` | Ukuran file dalam byte. |
| `uploaded_at` | Waktu upload file. |

### Pengaturan PHP

Agar batas upload sesuai dengan konfigurasi aplikasi, sesuaikan pengaturan pada `php.ini`:

```ini
upload_max_filesize = 10M
post_max_size = 55M
max_file_uploads = 5
```

Restart Apache setelah mengubah konfigurasi agar pengaturan diterapkan.

### Pengujian Manual

Pengujian dilakukan melalui formulir pelaporan pada aplikasi RuangAman.

Skenario pengujian meliputi:

1. Upload file JPG atau PNG yang valid.
2. Memeriksa file yang tersimpan di direktori penyimpanan.
3. Memeriksa metadata file pada tabel `evidences`.
4. Mencoba upload file dengan format yang tidak diperbolehkan, seperti TXT.
5. Mencoba upload file yang melebihi batas ukuran maksimal.
6. Memeriksa pesan kesalahan ketika proses upload gagal.

File yang valid harus berhasil disimpan dan metadata-nya terhubung dengan laporan. File yang tidak memenuhi ketentuan harus ditolak oleh validasi server-side.

## Pelacakan Laporan & Akses Bukti Aman (Report Tracking)

Fitur pelacakan laporan dan akses bukti pendukung menghubungkan halaman `frontend/pages/lacak-laporan.php` dan `frontend/pages/detail-laporan.php` dengan database menggunakan PHP Native dan PDO.

### Komponen yang Digunakan

| Lokasi | Fungsi |
| --- | --- |
| `includes/report_tracking.php` | Verifikasi kode tiket + kode akses anonim (`password_verify`), pemeriksaan otorisasi akses laporan/bukti, dan query detail laporan beserta lampiran. |
| `processes/track_report.php` | Handler `POST` untuk form pelacakan laporan anonim (wajib CSRF token valid). |
| `processes/evidence.php` | Endpoint `GET` untuk pratinjau (`inline`) dan unduh (`?download=1`) file bukti secara aman dengan pencegahan *path traversal*. |
| `frontend/pages/lacak-laporan.php` | Form pelacakan laporan anonim (`POST` + CSRF) dan akses login/dashboard bagi pelapor teridentifikasi. |
| `frontend/pages/detail-laporan.php` | Menampilkan detail laporan asli, progres status dinamis, dan daftar bukti yang dapat dipratinjau/diunduh. |

### Aturan Keamanan & Otorisasi

- **Verifikasi anonim**: `processes/track_report.php` hanya menerima `POST` dengan token CSRF valid, memvalidasi `ticket` dan `access_code`, lalu mencocokkan hash `reports.access_code` melalui `password_verify()`. Jika gagal, pesan error bersifat umum agar tidak membocorkan keberadaan tiket.
- Setelah verifikasi berhasil, kode akses plaintext disimpan di session server agar pelapor anonim dapat membuat ulang bukti PDF dari detail laporan. Kode tidak dimasukkan ke URL atau disimpan ke database dalam bentuk plaintext.
- **Otorisasi detail laporan & bukti**: Akses ke `detail-laporan.php` dan `processes/evidence.php` hanya diberikan kepada:
  1. Session pelacakan anonim yang sudah terverifikasi (`$_SESSION['tracked_report']`) atau baru saja mengirim laporan (`$_SESSION['report_submission_result']`);
  2. Akun `Pelapor` yang login sebagai pemilik laporan (`reports.id_user`);
  3. Akun `Admin` atau `Satgas` yang sedang login.
- **Perlindungan berkas**: `processes/evidence.php` memverifikasi `realpath()` file berada di dalam `evidence_directory` (`config/storage.php`), memeriksa MIME type aktual dengan `finfo_file()`, serta mengirim header `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store, max-age=0`.

## Bukti Pengiriman Laporan PDF

Setelah laporan berhasil disimpan, halaman `?page=berhasil` menyediakan unduhan melalui `processes/report_pdf.php`. Tab Informasi pada detail laporan juga menyediakan unduhan untuk pemilik laporan teridentifikasi dan session pelacakan anonim yang sudah diverifikasi. Endpoint memeriksa izin akses dan kecocokan pemilik sebelum mengambil detailnya.

Template dan generator bersama berada di `includes/report_pdf.php`. Data kejadian, status, dan jumlah lampiran dibaca dari laporan tersimpan; identitas teridentifikasi berasal dari snapshot form pada session submit atau profil pemilik laporan. Kode akses anonim diambil dari session server dan tidak dibaca dari hash database. PDF dikirim sebagai attachment dengan cache privat/no-store dan tidak disimpan di direktori publik.

Jalankan `php backend/processes/generate_report_pdf_samples.php` dari root proyek untuk membuat dua contoh PDF dari template yang sama. Contoh tersebut tidak memerlukan database dan tidak menggunakan data laporan nyata.

