# Database Setup & Migration Guide — RuangAman

Dokumentasi ini menjelaskan cara mengatur, membuat, dan memperbarui database RuangAman menggunakan MySQL/MariaDB dan phpMyAdmin. Panduan ini dibuat agar seluruh anggota Tim Execution menggunakan struktur database yang sama selama proses pengembangan aplikasi.

## Informasi Database

| Item | Keterangan |
|---|---|
| DBMS | MySQL / MariaDB |
| Tools | XAMPP dan phpMyAdmin |
| Nama Database | `ruang_aman` |
| Storage Engine | InnoDB |
| Charset | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` |
| Jumlah Tabel | 15 tabel |

## 1. Persiapan Environment

Sebelum melakukan setup database, pastikan beberapa tools berikut sudah tersedia:

- **XAMPP** untuk menjalankan Apache dan MySQL.
- **MySQL/MariaDB** sebagai sistem pengelola database.
- **phpMyAdmin** untuk mengelola database melalui browser.
- **Git** untuk mengambil perubahan terbaru dari repository.

Pastikan Apache dan MySQL sudah aktif melalui XAMPP Control Panel.

Setelah itu, buka phpMyAdmin melalui browser:

`http://localhost/phpmyadmin`

## 2. Struktur Folder Database

Berikut struktur folder database pada project RuangAman:

```text
database/
├── migrations/
│   └── 001_normalize_report_status_and_concern_level.sql
├── seeds/
│   ├── 00_seed.sql
│   ├── 01_add_account-admin-satgas-pelapor_to_users.sql
│   └── 02_seed_emergency_contacts.sql
│   └── 03_seed_education_articles.sql
├── README.md
└── schema.sql
```

Keterangan:

- `schema.sql`: Berisi struktur database lengkap, termasuk pembuatan 15 tabel.
- `migrations/`: Menyimpan file SQL untuk perubahan struktur database secara bertahap.
- `seeds/`: Menyimpan file SQL untuk memasukkan data awal ke dalam tabel.
- `00_seed.sql`: Berisi data awal untuk tabel master.
- `01_add_account-admin-satgas-pelapor_to_users.sql`: Menambahkan akun uji untuk login Admin, Satgas, dan Pelapor.
- `02_seed_emergency_contacts.sql`: Menambahkan tiga kanal kontak darurat di Batam.
- `03_seed_education_articles.sql`: Menambahkan empat artikel edukasi contoh yang berstatus terbit.
- `README.md`: Berisi panduan setup dan pengelolaan database.


## 3. Fungsi Schema, Migration, dan Seed Data

Ketiga bagian tersebut memiliki fungsi yang berbeda:

**A. Schema**

File `schema.sql` digunakan untuk membuat struktur database, seperti tabel, kolom, Primary Key, Foreign Key, dan aturan lainnya.

File ini digunakan ketika anggota tim melakukan instalasi database baru.

**B. Migration**

Folder `migrations/` digunakan untuk menyimpan perubahan struktur database dalam file SQL terpisah.

Contohnya adalah penambahan kolom, pembuatan tabel baru, atau perubahan relasi antar tabel.

Migration digunakan oleh anggota tim yang sudah memiliki database lokal dan ingin memperbarui strukturnya.

**C. Seed Data**

Folder `seeds/` digunakan untuk menyimpan data awal yang dibutuhkan aplikasi.

Pada project RuangAman, file `00_seed.sql` berisi data awal untuk enam tabel master, yaitu:

| Tabel | Jumlah Data |
|---|---:|
| roles | 3 |
| categories | 3 |
| education_categories | 4 |
| locations | 8 |
| status | 4 |
| concern_level | 5 |
| **Total** | **27** |

Data tersebut digunakan sebagai data awal untuk kebutuhan pengelolaan akun, kategori dan lokasi pelaporan, status, tingkat urgensi, serta kategori edukasi.

Seed `02_seed_emergency_contacts.sql` menambahkan Batam Siaga 112 untuk darurat medis/ambulans, Call Center Polri 110, dan kontak umum Polibatam sebagai jalur untuk meminta sambungan ke Satgas PPKS/PPKPT. Nomor Polibatam yang dicantumkan adalah kanal umum kampus, bukan hotline langsung Satgas. Data kontak dapat diimpor ulang tanpa membuat duplikat berdasarkan nama layanan dan tidak menimpa perubahan yang sudah tersimpan.

Seed `03_seed_education_articles.sql` menambahkan empat artikel edukasi contoh yang berstatus `published`, memakai kategori dari `00_seed.sql`, dan tidak menggunakan thumbnail eksternal. Seed ini aman dijalankan ulang berdasarkan slug dan tidak menimpa artikel yang sudah ada.

## 4. Cara Membuat Database dan Mengimpor Schema

Bagian ini digunakan oleh anggota tim yang belum memiliki database lokal RuangAman.

Langkah-langkah:

1. Buka XAMPP Control Panel.
2. Aktifkan Apache dan MySQL.
3. Buka browser dan akses `http://localhost/phpmyadmin`.
4. Pilih menu **Import** pada halaman phpMyAdmin.
5. Klik **Choose File**.
6. Pilih file `database/schema.sql` dari folder project.
7. Pastikan pengaturan karakter file sesuai dengan UTF-8/utf8mb4 yang digunakan pada file SQL.
8. Klik **Import** atau **Go**.
9. Tunggu sampai proses import selesai.

File `schema.sql` sudah memiliki perintah `CREATE DATABASE IF NOT EXISTS ruang_aman` dan `USE ruang_aman`, sehingga database akan dibuat secara otomatis apabila belum tersedia.

Setelah proses berhasil, pilih database `ruang_aman` dan buka tab **Structure** untuk memeriksa tabel yang sudah dibuat.

Pastikan seluruh 15 tabel berhasil terbentuk.

**Catatan:** Jika database sudah pernah dibuat dan ingin melakukan instalasi ulang dari awal, pastikan data penting sudah dicadangkan. Menghapus database akan menghilangkan seluruh data di dalamnya.

## 5. Cara Memasukkan Seed Data

Setelah struktur database berhasil dibuat, langkah berikutnya adalah memasukkan data awal.

Langkah-langkah:

1. Buka phpMyAdmin.
2. Pilih database `ruang_aman`.
3. Klik tab **Import**.
4. Klik **Choose File**.
5. Pilih file `database/seeds/00_seed.sql`.
6. Pastikan file menggunakan karakter UTF-8.
7. Klik **Import** atau **Go**.
8. Tunggu sampai proses selesai.
9. Periksa tabel `roles`, `categories`, `education_categories`, `locations`, `status`, dan `concern_level`.

Untuk memasukkan kontak darurat yang ditampilkan pada halaman publik, ulangi langkah import dengan file `database/seeds/02_seed_emergency_contacts.sql`. File ini menggunakan `INSERT ... SELECT ... WHERE NOT EXISTS` dan tidak menimpa informasi kontak yang sudah ada.

Seed `00_seed.sql` menggunakan `ON DUPLICATE KEY UPDATE` sehingga data master dengan ID yang sama tidak dimasukkan ulang sebagai data baru. Seed kontak `02_seed_emergency_contacts.sql` mencegah duplikat berdasarkan nama layanan.

Untuk mengisi artikel edukasi contoh, import `database/seeds/03_seed_education_articles.sql` setelah `00_seed.sql`. Artikel contoh langsung berstatus terbit dan dapat dilihat pada halaman Beranda dan Edukasi. Seed ini memakai slug unik agar dapat dijalankan ulang tanpa menambahkan salinan artikel yang sama.

Untuk memastikan data berhasil dimasukkan, buka tab SQL dan jalankan:

```sql
SELECT * FROM roles;
SELECT * FROM categories;
SELECT * FROM education_categories;
SELECT * FROM locations;
SELECT * FROM `status`;
SELECT * FROM concern_level;
```

Pastikan data awal sudah muncul pada masing-masing tabel.

Periksa artikel edukasi seed dengan:

```sql
SELECT `title`, `slug`, `status`, `published_at`
FROM `education_contents`
WHERE `slug` IN (
  'mengenali-bentuk-kekerasan-di-kampus',
  'menjaga-batas-pribadi-dan-mencegah-kekerasan',
  'cara-menyampaikan-laporan-dengan-aman',
  'dukungan-awal-untuk-penyintas'
);
```

Periksa kontak seed dengan:

```sql
SELECT `service_name`, `phone_number`, `location_address`, `is_active`
FROM `emergency_contacts`
WHERE `service_name` IN (
  'Ambulans Darurat - Batam Siaga 112',
  'Polisi - Call Center Polri 110',
  'Satgas PPKS/PPKPT Politeknik Negeri Batam'
);
```

## 6. Cara Menjalankan File Migration

Migration digunakan ketika terdapat perubahan struktur database setelah instalasi awal.

Langkah-langkah:

1. Ambil perubahan terbaru dari repository menggunakan `git pull`.
2. Buka folder `database/migrations/`.
3. Periksa apakah terdapat file migration SQL baru.
4. Pastikan file tersebut belum pernah dijalankan pada database lokal.
5. Buka phpMyAdmin dan pilih database `ruang_aman`.
6. Klik tab **Import**.
7. Pilih file migration dengan ekstensi `.sql`.
8. Klik **Import** atau **Go**.
9. Periksa hasil perubahan melalui tab **Structure**.

Migration juga dapat dijalankan melalui tab **SQL** dengan menyalin isi file SQL ke dalam kotak query, kemudian menekan tombol **Go**.

Jalankan migration sesuai urutan nomor file.

**Penting:**

- Migration dijalankan secara manual melalui phpMyAdmin.
- Setiap migration hanya dijalankan satu kali pada setiap database.
- Jangan menjalankan migration yang sudah pernah diterapkan.
- Jika terjadi error, selesaikan masalah terlebih dahulu sebelum menjalankan migration berikutnya.
- Koordinasikan perubahan struktur database dengan tim Planning.

Migration `001_normalize_report_status_and_concern_level.sql` menambah data master status dan tingkat urgensi, memindahkan nilai status/urgensi laporan ke foreign keys, lalu menghapus kolom QR, `priority`, `updated_at`, dan tabel `status_histories`. Migration ini menghapus data riwayat status dan hanya boleh dijalankan satu kali. Cadangkan database terlebih dahulu.

## 7. Aturan Pembuatan Migration

Setiap perubahan struktur database harus disimpan dalam file migration baru.

Format penamaan file:

`nomor_nama_perubahan.sql`

Contoh:

```text
001_add_phone_to_users.sql
002_add_report_status.sql
003_create_new_table.sql
```

Ketentuan:

1. Menggunakan nomor urut tiga digit.
2. Nama perubahan menggunakan `snake_case`.
3. Migration dijalankan berdasarkan urutan nomor.
4. Jangan mengubah file migration lama yang sudah diterapkan.
5. Buat file migration baru apabila terdapat perubahan tambahan.
6. Lakukan koordinasi dengan tim Planning sebelum mengubah struktur database.

## 8. Aturan Memperbarui Schema

Setelah migration berhasil diterapkan, file `schema.sql` perlu diperbarui agar tetap menggambarkan struktur database terbaru.

Langkah-langkah:

1. Perbarui `schema.sql` sesuai perubahan database.
2. Pastikan seluruh tabel dan relasi sudah sesuai.
3. Lakukan pengujian dengan mengimpor schema ke database kosong.
4. Bandingkan hasilnya dengan database yang sudah diperbarui melalui migration.
5. Pastikan kedua database memiliki struktur yang sama.
6. Sertakan file migration dan schema terbaru dalam commit yang sama.

File `schema.sql` hanya digunakan untuk menyimpan struktur database, bukan data awal.

## 9. Urutan Setup Database untuk Anggota Baru

Berikut urutan yang perlu dilakukan anggota Tim Execution ketika pertama kali menggunakan database RuangAman:

1. Clone repository atau ambil perubahan terbaru menggunakan Git.
2. Pastikan XAMPP sudah terpasang.
3. Aktifkan Apache dan MySQL.
4. Buka phpMyAdmin melalui browser.
5. Import `database/schema.sql`.
6. Pilih database `ruang_aman`.
7. Import `database/seeds/00_seed.sql`.
8. Import `database/seeds/02_seed_emergency_contacts.sql` untuk mengisi kontak layanan Batam.
9. Opsional, import `database/seeds/01_add_account-admin-satgas-pelapor_to_users.sql` untuk menyiapkan akun uji Admin, Satgas, dan Pelapor.
10. Periksa seluruh tabel melalui menu Structure.
11. Periksa data awal melalui masing-masing tabel master.
12. Pastikan database lokal berhasil dibuat dan siap digunakan.

Jika sudah memiliki database lokal, anggota tim cukup mengambil perubahan terbaru dan menjalankan migration yang belum diterapkan sesuai kebutuhan.

## 10. Referensi

- DB-01 — Implementasi Database Schema Awal (15 Tabel).
- DB-02 — Membuat Database Migration Structure & Documentation.
- DB-03 — Membuat Seed Data untuk Master Tables.
- DB-04 — Membuat Dokumentasi Database Setup & Migration.
- EERD & Database Schema RuangAman.
- Repository: https://github.com/RaihanNawawi/pbl110_ruang_aman

---

**Catatan:** Setiap perubahan struktur database harus dikoordinasikan dengan tim Planning dan diikuti dengan pembaruan dokumentasi agar seluruh anggota Tim Execution menggunakan struktur database yang konsisten.

## 11. Bukti Pengujian Database

Pengujian dilakukan melalui phpMyAdmin untuk memastikan proses setup database berhasil.

Hasil pengujian menunjukkan bahwa:
- Database `ruang_aman` berhasil dibuat.
- Sebanyak 15 tabel berhasil dibuat sesuai file `schema.sql`.
- Data awal dari `00_seed.sql` disediakan untuk 6 tabel master.
- Seed `02_seed_emergency_contacts.sql` menyediakan tiga kanal kontak Batam untuk ambulans, polisi, dan Satgas PPKS/PPKPT Polibatam.
- Total terdapat 27 data awal yang disediakan.

### Screenshot Hasil Pengujian

![Bukti Pengujian Database](../docs/bukti_database_ruang_aman.png)