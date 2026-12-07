# Struktur Backend

Direktori ini menyediakan struktur awal bersama untuk pengerjaan Backend Core & Security. Berkas yang masih berupa kerangka belum mengimplementasikan fitur; implementasi dilakukan melalui issue masing-masing (BE-01 sampai BE-07).

## Direktori dan berkas

| Lokasi | Tanggung jawab yang direncanakan |
| --- | --- |
| `config/` | Konfigurasi aplikasi. |
| `config/app.php` | Konfigurasi umum aplikasi. |
| `config/database.php` | Konfigurasi koneksi database. |
| `includes/` | Komponen backend yang dapat digunakan bersama. |
| `includes/includes.php` | Loader komponen backend. |
| `includes/database.php` | Implementasi koneksi database. |
| `includes/request.php` | Pemrosesan dan validasi request. |
| `includes/session.php` | Pengelolaan session. |
| `includes/authorization.php` | Autentikasi akses dan role-based access control (RBAC); implementasi menjadi lingkup issue terkait (BE-06). |
| `includes/csrf.php` | Perlindungan Cross-Site Request Forgery (CSRF); implementasi menjadi lingkup issue terkait (BE-07). |
| `processes/` | Proses yang menangani alur aplikasi. |
| `processes/auth.php` | Pemrosesan login dan logout. |
| `processes/processes.php` | Berkas proses yang telah tersedia sebelumnya; dipertahankan dan tidak digantikan oleh kerangka baru. |
| `tests/` | Tempat berkas pengujian backend. `.gitkeep` menjaga direktori kosong tetap tercatat di Git. |

Kerangka file hanya menyiapkan lokasi dan tidak menambahkan implementasi autentikasi, akses database, validasi, session, authorization, maupun CSRF. Jika diperlukan berkas tambahan, koordinasikan terlebih dahulu dengan Tim Planning.
