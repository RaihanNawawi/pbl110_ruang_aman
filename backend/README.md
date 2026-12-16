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
| `includes/session.php` | Pengelolaan session. |
| `includes/authorization.php` | Autentikasi akses dan role-based access control (RBAC); implementasi menjadi lingkup issue terkait (BE-06). |
| `includes/csrf.php` | Perlindungan Cross-Site Request Forgery (CSRF); implementasi menjadi lingkup issue terkait (BE-07). |
| `processes/` | Proses yang menangani alur aplikasi. |
| `processes/auth.php` | Pemrosesan login dan logout. |
| `processes/processes.php` | Berkas proses yang telah tersedia sebelumnya; dipertahankan dan tidak digantikan oleh kerangka baru. |
| `tests/` | Skrip pengujian backend, termasuk `test-db.php` untuk memeriksa koneksi database. |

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

Untuk menguji helper backend tanpa koneksi database, jalankan dari root project:

```sh
php backend/tests/test-helpers.php
```

Skrip akan menampilkan hasil tiap pengujian dan keluar dengan status gagal jika ada hasil yang tidak sesuai.

File lain yang masih berupa kerangka belum mengimplementasikan validasi request, session, autentikasi, authorization, maupun CSRF. Jika diperlukan berkas tambahan, koordinasikan terlebih dahulu dengan Tim Planning.
