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
| `processes/` | Proses yang menangani alur aplikasi. |
| `processes/auth.php` | Login dengan satu form untuk Admin, Satgas, dan Pelapor; role menentukan dashboard. Juga menangani logout. |
| `processes/report.php` | Pemrosesan pengiriman laporan anonim dan teridentifikasi, validasi server-side, integrasi secure evidence upload, dan penyimpanan atomik menggunakan PDO Transaction. |
| `processes/processes.php` | Berkas proses yang telah tersedia sebelumnya; dipertahankan dan tidak digantikan oleh kerangka baru. |
| `tests/` | Skrip pengujian backend, termasuk pengujian database, session, CSRF, dan pengiriman laporan (`test_report.php`). |

## Menggunakan koneksi database dari file PHP

Gunakan helper `getDBConnection()` agar seluruh kode aplikasi memakai konfigurasi dan pengaturan PDO yang sama. Jangan membuat koneksi PDO baru di setiap proses.

Sertakan helper dengan `require_once` menggunakan path relatif terhadap file PHP yang sedang berjalan. Contohnya, dari file di `backend/processes/` atau `backend/tests/`:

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

Untuk memeriksa koneksi lokal, jalankan `backend/tests/test-db.php` melalui server PHP/XAMPP setelah MySQL aktif dan database sudah tersedia.

## Menggunakan session PHP

`includes/session.php` menyediakan satu fungsi `start_session()`. Memuat file dengan `require_once` tidak otomatis memulai session; panggil fungsi secara eksplisit sebelum mengirim output HTML atau header.

Saat dipanggil, fungsi akan:

1. Memeriksa `session_status()` dan kembali tanpa memulai ulang jika session sudah aktif.
2. Mengaktifkan `session.use_strict_mode` dan `session.use_only_cookies`.
3. Mengatur cookie session dengan path `/`, `HttpOnly`, dan `SameSite=Lax`. Atribut `Secure` aktif jika request menggunakan HTTPS.
4. Memanggil `session_start()`. Jika konfigurasi atau inisialisasi gagal, fungsi melempar `RuntimeException`.

Contoh penggunaan dari file di `backend/processes/` atau `backend/tests/`:

```php
require_once __DIR__ . '/../includes/session.php';

start_session();

$_SESSION['example'] = 'Nilai session';
$value = $_SESSION['example'];
unset($_SESSION['example']);
```

`$_SESSION` adalah array PHP untuk menyimpan dan membaca data di antara request dengan cookie Session ID yang sama. Jangan menyimpan data sensitif yang tidak diperlukan. Halaman uji tersedia di `backend/tests/session_test.php` dan dapat dibuka melalui XAMPP di `http://localhost/ruang-aman/backend/tests/session_test.php`.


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

### Pengujian CSRF

Skrip pengujian tersedia pada:

`backend/tests/test_csrf.php`

Jalankan melalui XAMPP:

`http://localhost/pbl110_ruang_aman/backend/tests/test_csrf.php`

Skenario pengujian meliputi:

1. Request POST menggunakan token valid.
2. Request POST menggunakan token tidak valid.
3. Request POST tanpa token.
4. Request POST menggunakan token dari session berbeda.

Request dengan token valid diterima, sedangkan request yang gagal melewati pemeriksaan CSRF ditolak dengan HTTP 403.

## Pengiriman Laporan (Report Submission)

`processes/report.php` menangani pengiriman formulir pelaporan (`frontend/pages/report-form.php`) menggunakan HTTP `POST` dengan PHP Native dan koneksi PDO bersama (`getDBConnection()`).

### Alur Pemrosesan

1. **Verifikasi metode & CSRF**: Request selain `POST` ditolak dengan HTTP `405 Method Not Allowed`. Token CSRF diverifikasi melalui `csrf_require_valid_request()` (HTTP `403 Forbidden` jika tidak valid).
2. **Validasi input server-side**: Menggunakan `validate_request()` dari `includes/request.php` untuk memvalidasi `report_mode` (`anonymous` / `identified`), identitas (`identity_number`, `email` untuk mode `identified`), `incident_date` (format `Y-m-d` dan tidak di masa depan), `chronology` (10–1000 karakter), `perpetrator_category` (termasuk `perpetrator_category_other` maks. 50 karakter jika memilih `Lainnya`), `perpetrator_description` (3–500 karakter), dan `concern_level` (`1`–`5`).
3. **Validasi tabel master**: `category` divalidasi terhadap tabel `categories` dan `location` divalidasi terhadap tabel `locations`. Jika tidak valid, pengguna diarahkan kembali ke `?page=report-form` beserta pesan error dan nilai input sebelumnya di `$_SESSION`.
4. **Pembuatan kode & token aman (`random_bytes()`)**:
   - `ticket_code`: format unik `RA-YYYYMMDD-XXXXXXXX` (diperiksa keunikannya ke tabel `reports`).
   - `qr_token`: 64 karakter hex acak unik (`bin2hex(random_bytes(32))`).
   - `access_code` (khusus laporan `anonymous`): 10 karakter acak yang di-hash menggunakan `password_hash(..., PASSWORD_DEFAULT)` sebelum disimpan ke database (tidak pernah disimpan sebagai plaintext). Nilai plaintext dikirim sekali melalui session ke halaman `?page=berhasil`.
5. **Penyimpanan atomik (PDO Transaction)**:
   - Laporan `anonymous` disimpan dengan `id_user = NULL`.
   - Laporan `identified` menghubungkan `id_user` ke akun yang sudah terdaftar berdasarkan `email` aktif, atau membuat akun `Pelapor` baru (`password = NULL`, `account_status = 'active'`) secara otomatis.
   - Baris laporan disimpan ke tabel `reports` (status awal `'submitted'`) dan riwayat awal dicatat pada tabel `status_histories`.
   - Jika terjadi kegagalan di tengah proses, seluruh perubahan dibatalkan melalui `$pdo->rollBack()`.
6. **Redirect berhasil**:
   - Mode `anonymous` diarahkan ke `?page=berhasil` (menampilkan `ticket_code`, `access_code` plaintext satu kali, dan `qr_token`).
   - Mode `identified` diarahkan ke `?page=berhasil-identitas` (menampilkan `ticket_code` dan `qr_token`).

### Pengujian Manual Report Submission

Halaman uji manual tersedia pada `backend/tests/test_report.php` (hanya aktif saat `$app_env === 'development'`):

- `http://localhost/ruang-aman/backend/tests/test_report.php` (XAMPP) atau `http://localhost:8000/backend/tests/test_report.php` (PHP built-in server).

Skenario yang diuji mencakup pengiriman laporan anonim, laporan teridentifikasi, penolakan CSRF token tidak valid (`403`), penolakan input/master tidak valid, serta simulasi rollback PDO Transaction.

## Pelacakan Laporan (Report Tracking)

Halaman `frontend/pages/lacak-laporan.php` mengirim kredensial pelacakan ke `frontend/pages/detail-laporan.php`. Backend `processes/report_tracking.php` mencari laporan berdasarkan `ticket_code` melalui PDO Prepared Statement, lalu memverifikasi kredensial kedua:

- laporan anonim: `ticket_code` dan `access_code` dibandingkan dengan hash pada `reports.access_code` menggunakan `password_verify()`;
- laporan teridentifikasi: `ticket_code` dan email pelapor yang terhubung melalui `reports.id_user`, tanpa membuat mekanisme autentikasi baru.

Riwayat diambil dari `status_histories` setelah kredensial valid dan diurutkan berdasarkan `changed_at`, lalu `id_history`. Data laporan tidak ditampilkan sebelum verifikasi berhasil, dan tiket saja ditolak. Form pelacakan menggunakan `POST` agar kode akses tidak ikut tercantum pada URL/query string.

Setelah kredensial tervalidasi, halaman detail mengambil metadata laporan, identitas pengguna yang tersedia, serta bukti dari `evidences`. Kredensial pelacakan disimpan pada session PHP setelah verifikasi agar halaman detail dapat mempertahankan konteks laporan; kode akses tidak disimpan pada URL atau query string.

Lampiran adalah penambahan tampilan/prototype berdasarkan metadata bukti. Tab Percakapan pada implementasi saat ini bersifat UI-only: pesan hanya ditambahkan dan dihapus pada memori JavaScript halaman, tidak dikirim ke tabel `messages`, tidak tersimpan ke database/session, dan hilang saat reload. Kedua bagian tersebut berada di luar cakupan inti RS-04 dan perlu diperlakukan sebagai penambahan persetujuan/issue terpisah jika dokumentasi issue asli menjadi acuan.

### Pengujian Manual Pelacakan

Pengujian manual minimum:

1. Buka `?page=lacak-laporan`, pilih mode anonim atau teridentifikasi.
2. Kirim tiket yang benar dan kredensial yang salah; pastikan data laporan tidak ditampilkan.
3. Kirim tiket saja; pastikan tiket ditolak atau meminta kredensial.
4. Kirim tiket dan kredensial benar; pastikan ringkasan, status, riwayat, dan informasi laporan ditampilkan.
5. Uji pergantian tiket/kredensial pada tab Lampiran dan Percakapan.
6. Pada prototype Percakapan, kirim pesan dan pastikan pesan muncul pada tampilan lokal serta dapat dihapus.
7. Reload halaman dan pastikan pesan prototype tidak tersimpan atau muncul kembali.
8. Periksa log Apache/PHP dan database untuk memastikan pelacakan inti tidak memiliki kegagalan SQL.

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
