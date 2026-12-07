# Backend RuangAman

Dokumentasi ini mencatat struktur backend yang tersedia dan implementasi BE-01. Koneksi MySQL menggunakan PDO; komponen backend lainnya yang tercantum di bawah masih berupa placeholder.

## Struktur dan Status

| File | Status saat ini |
|---|---|
| `config/app.php` | Menetapkan nama aplikasi, environment development, dan debug flag. |
| `config/database.php` | Konfigurasi MySQL XAMPP dalam associative array. |
| `includes/database.php` | Implementasi `getDatabaseConnection()` menggunakan PDO. |
| `includes/includes.php` | Kosong; belum menjadi loader komponen. |
| `includes/request.php` | Placeholder; request processing belum diimplementasikan. |
| `includes/session.php` | Placeholder; session management belum diimplementasikan. |
| `includes/authorization.php` | Placeholder; authentication/authorization belum diimplementasikan. |
| `includes/csrf.php` | Placeholder; CSRF protection belum diimplementasikan. |
| `processes/auth.php` | Placeholder; login/logout belum diproses. |
| `processes/processes.php` | File lama yang kosong; belum berisi proses. |
| `tests/database_connection_test.php` | Halaman diagnostik yang membaca tabel master. Bukan test suite otomatis. |
| `tests/.gitkeep` | File kosong dari setup struktur awal; direktori sekarang juga berisi halaman tes koneksi. |

## Konfigurasi Database

`config/database.php` mengembalikan associative array. Konfigurasi saat ini ditujukan untuk XAMPP lokal:

```php
return [
    'host' => '127.0.0.1',
    'database' => 'ruang_aman',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

`host` menunjuk server MySQL, `database` memilih database, `username` dan `password` adalah kredensial, dan `charset` mengatur encoding koneksi. File koneksi memuat array ini menggunakan `require`. Belum ada `.env` atau environment-variable loader. Nilai `root` dengan password kosong hanya untuk development lokal; jangan gunakan konfigurasi ini di production.

Pastikan schema database sudah dibuat mengikuti [`database/README.md`](../database/README.md) dan [`database/schema.sql`](../database/schema.sql).

## Koneksi PDO

`includes/database.php` menyediakan satu function untuk memperoleh koneksi:

```php
function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection !== null) {
        return $connection;
    }

    $config = require __DIR__ . '/../config/database.php';
    $dsn = 'mysql:host=' . $config['host']
         . ';dbname=' . $config['database']
         . ';charset=' . $config['charset'];

    try {
        $connection = new PDO(
            $dsn,
            $config['username'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        return $connection;
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        throw new RuntimeException('Database connection is unavailable.');
    }
}
```

- DSN menyampaikan driver MySQL, host, nama database, dan charset ke PDO.
- Dengan konfigurasi lokal saat ini, DSN yang dibentuk adalah `mysql:host=127.0.0.1;dbname=ruang_aman;charset=utf8mb4`.
- `PDO::ERRMODE_EXCEPTION` membuat error PDO menjadi exception; `PDO::FETCH_ASSOC` menjadikan hasil fetch berupa associative array.
- `static $connection` menyimpan objek PDO selama request PHP yang sama. Pemanggilan berikutnya memakai objek tersebut, bukan membuat koneksi baru. Koneksi tidak disimpan permanen antar-request.
- Jika pembuatan koneksi gagal, detail PDO dicatat ke error log dan pemanggil menerima `RuntimeException` dengan pesan umum. Error query setelah koneksi dibuat berupa `PDOException` dan harus ditangani oleh pemanggil.

## Menggunakan Koneksi

File PHP lain memuat provider dengan `require_once`, lalu meminta koneksi melalui function yang sama. Contoh pola untuk komponen berikutnya:

```php
require_once __DIR__ . '/../includes/database.php';

try {
    $connection = getDatabaseConnection();
    // Jalankan query komponen menggunakan $connection.
} catch (RuntimeException $exception) {
    http_response_code(503);
    echo 'Layanan sementara tidak tersedia.';
}
```

Komponen tidak perlu membaca konfigurasi atau membuat `new PDO()` sendiri. Tangani `RuntimeException` saat meminta koneksi dan `PDOException` saat menjalankan query. Gunakan prepared statements untuk query yang memiliki nilai dari input pengguna.

## Pengujian Lokal

Nyalakan Apache dan MySQL di XAMPP, lalu buka:

`http://localhost/ruang-aman/backend/tests/database_connection_test.php`

Halaman tersebut menggunakan `getDatabaseConnection()` dan menampilkan data baca-saja dari `roles`, `categories`, `education_categories`, dan `locations`—empat tabel yang diisi oleh [`database/seeds/seed.sql`](../database/seeds/seed.sql). Query diurutkan berdasarkan ID; nilai ditampilkan setelah di-escape dengan `htmlspecialchars()`. Halaman tidak mengubah data. Jika koneksi atau query gagal, halaman menampilkan pesan umum; detail teknis masuk ke error log.

Tes ini membuktikan koneksi dan pembacaan empat tabel tersebut, tetapi tidak menguji seluruh schema, query bisnis, atau penggunaan ulang koneksi secara langsung. Halaman tes tidak memiliki pemeriksaan akses localhost di kode saat ini. Jangan biarkan halaman diagnostik ini dapat diakses dari production.

## Kontrak untuk Implementasi Berikutnya

1. Muat `includes/database.php` dengan `require_once`.
2. Gunakan `getDatabaseConnection()` untuk memperoleh objek PDO.
3. Jangan membuat koneksi sendiri atau membaca konfigurasi langsung di komponen fitur.
4. Tangani exception dan jangan tampilkan detail database kepada pengguna.
5. Gunakan prepared statements untuk query dengan input.

BE-01 hanya menyediakan konfigurasi dan koneksi PDO. CRUD, business logic, request validation, session, authentication/authorization, dan CSRF belum diimplementasikan dalam komponen lain.
