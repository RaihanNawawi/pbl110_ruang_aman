# Struktur Backend

Direktori ini menyediakan struktur bersama untuk pengerjaan Backend Core & Security. Koneksi database bersama sudah tersedia; fitur lain yang masih berupa kerangka diimplementasikan melalui issue masing-masing (BE-01 sampai BE-07).

## Direktori dan berkas

| Lokasi | Tanggung jawab yang direncanakan |
| --- | --- |
| `config/` | Konfigurasi aplikasi. |
| `config/app.php` | Konfigurasi umum aplikasi. |
| `config/database.php` | Konfigurasi koneksi database dalam bentuk array. |
| `includes/` | Komponen backend yang dapat digunakan bersama. |
| `includes/includes.php` | Loader komponen backend. |
| `includes/database.php` | Helper `getDBConnection()` untuk mendapatkan koneksi PDO bersama. |
| `includes/request.php` | Pemrosesan dan validasi request. |
| `includes/session.php` | Menyediakan `start_session()` untuk konfigurasi keamanan/cookie dan inisialisasi session secara eksplisit. |
| `includes/authorization.php` | Autentikasi akses dan role-based access control (RBAC); implementasi menjadi lingkup issue terkait (BE-06). |
| `includes/csrf.php` | Menyediakan helper CSRF untuk membuat, mengambil, dan memverifikasi token menggunakan PHP Session. |
| `processes/` | Proses yang menangani alur aplikasi. |
| `processes/auth.php` | Pemrosesan login dan logout. |
| `processes/processes.php` | Berkas proses yang telah tersedia sebelumnya; dipertahankan dan tidak digantikan oleh kerangka baru. |
| `tests/` | Skrip pengujian backend, termasuk pengujian database, session, dan CSRF. |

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