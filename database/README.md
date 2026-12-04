# Database Migration & Schema Guide — RuangAman

Panduan ini mengatur pengelolaan struktur database **RuangAman** menggunakan file SQL dan **phpMyAdmin**, agar struktur database seluruh anggota tim tetap sama dan konsisten.

| Item | Keterangan |
| ------ | ------------ |
| DBMS | MySQL / MariaDB (XAMPP) |
| Alat | phpMyAdmin |
| Nama Database | `ruang_aman` |
| Storage Engine | InnoDB |
| Charset / Collation | `utf8mb4` / `utf8mb4_unicode_ci` |
| Schema awal | 15 tabel dalam 5 modul (DB-01) |

## Panduan Singkat

| Kondisi kamu | Yang dilakukan |
| -------------- | ---------------- |
| Belum punya database `ruang_aman` | Impor `schema.sql` (lihat bagian 2) |
| Sudah punya database `ruang_aman` | Jalankan migration baru yang belum pernah kamu jalankan (lihat bagian 3) |
| Ingin mengubah struktur database | Koordinasi dengan tim Planning, lalu buat migration baru (lihat bagian 4 dan 5) |

## Struktur Folder

```
database/
├── schema.sql       # Struktur database lengkap versi terbaru
├── README.md        # Dokumen ini
└── migrations/      # File SQL perubahan database
    └── .gitkeep
```

---

## 1. Fungsi `schema.sql` dan Folder `migrations/`

- **`database/schema.sql`**
  Menyimpan struktur database lengkap **versi terbaru**, yaitu schema awal (15 tabel pada 5 modul) ditambah seluruh perubahan lanjutan yang sudah diterapkan. Dipakai untuk **instalasi database baru** dari awal.

- **`database/migrations/`**
  Menyimpan riwayat perubahan struktur database secara bertahap (tabel baru, kolom, indeks, atau relasi) dalam file `.sql` terpisah. Dipakai oleh anggota tim yang **sudah memiliki database lokal** untuk menyamakan strukturnya.

- **`.gitkeep`**
  File kosong agar folder `migrations/` tetap tersimpan di GitHub saat belum ada file migration. File ini **bukan** file migration dan **tidak perlu** dijalankan di phpMyAdmin. Jika file migration SQL sudah ada, `.gitkeep` tidak wajib dan boleh dihapus.

| | `schema.sql` | File migration |
| --- | --- | --- |
| Isi | Struktur lengkap versi terbaru | Satu perubahan saja |
| Untuk siapa | Developer baru | Developer yang sudah punya database |
| Dijalankan | Sekali, saat instalasi baru | Sekali per file, sesuai urutan |

Modul pada schema awal:

| Modul | Tabel |
| ------- | ------- |
| 1. Account & Authentication | `roles`, `users`, `magic_links` |
| 2. Master Data Pelaporan | `categories`, `locations` |
| 3. Reporting, Case Management, Communication & Notifications | `reports`, `evidences`, `assignments`, `report_verifications`, `status_histories`, `messages`, `notifications` |
| 4. Education | `education_categories`, `education_contents` |
| 5. Emergency Services | `emergency_contacts` |

---

## 2. Cara Mengimpor `schema.sql` (Instalasi Database Baru)

Gunakan langkah ini untuk setup awal, atau jika database `ruang_aman` belum ada di komputer kamu.

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel, lalu buka `http://localhost/phpmyadmin`.
2. Pastikan database `ruang_aman` belum ada. Jika sudah ada dan ingin mengulang dari awal, hapus dulu (**hati-hati: seluruh data akan hilang**).
3. Buka tab **Import**.
4. Klik **Choose File**, pilih `database/schema.sql`, dan pastikan **Character set of the file** bernilai `utf8`.
5. Klik **Import** (atau **Go**) di bagian bawah halaman.
6. Pastikan database `ruang_aman` beserta seluruh tabelnya terbentuk tanpa error.

> `schema.sql` sudah berisi `CREATE DATABASE IF NOT EXISTS ruang_aman` dan `USE ruang_aman;`, jadi tidak perlu membuat database secara manual.

> **Penting:** `schema.sql` sudah memuat seluruh perubahan dari migration yang ada. Setelah mengimpor `schema.sql`, **jangan** menjalankan file migration yang sudah ada di folder `migrations/`. Cukup jalankan migration baru yang ditambahkan setelahnya.

**Jika terjadi error:**

| Masalah | Penyebab Umum | Solusi |
| --------- | --------------- | -------- |
| `Table already exists` | Database sudah pernah diimpor | Hapus database `ruang_aman`, lalu impor ulang |
| Import timeout | Batas upload/eksekusi PHP terlalu kecil | Naikkan `upload_max_filesize` dan `max_execution_time` di `php.ini` |
| Error foreign key | Baris `SET FOREIGN_KEY_CHECKS = 0;` terhapus | Kembalikan baris tersebut seperti semula |
| Karakter rusak | Charset file salah | Pilih charset file `utf8` saat import |

---

## 3. Cara Menjalankan File Migration melalui phpMyAdmin

Gunakan langkah ini jika kamu **sudah memiliki database `ruang_aman`** dan ingin menerapkan perubahan terbaru.

1. Jalankan `git pull` untuk mengambil perubahan terbaru dari repository.
2. Periksa file `.sql` baru di `database/migrations/` yang **belum pernah** dijalankan di database lokalmu.
3. Buka phpMyAdmin dan pilih database **`ruang_aman`** (wajib dipilih terlebih dahulu).
4. Jalankan migration dengan salah satu cara:
   - Tab **Import**: pilih file `.sql`, lalu klik **Import** (atau **Go**), atau
   - Tab **SQL**: salin isi file ke kotak query, lalu klik **Go**.
5. Pastikan muncul pesan sukses, lalu cek hasilnya di tab **Structure**.
6. Ulangi untuk file migration berikutnya, **sesuai urutan nomor**.

> **Tips:** Karena tidak ada tabel versioning, kamu perlu tahu sendiri migration mana yang sudah dijalankan. Sebelum menjalankan sebuah file, cek di tab **Structure** apakah tabel atau kolom dari migration tersebut sudah ada. Disarankan juga mencatat nomor migration terakhir yang sudah kamu jalankan.

> Migration dijalankan **manual** lewat phpMyAdmin. Tidak ada migration runner PHP, tabel `database_version`, atau sistem versioning tambahan.

---

## 4. Aturan Menjalankan Migration Secara Berurutan

1. **Penamaan file:** nomor urut 3 digit + nama perubahan dalam `snake_case` + `.sql`.

   ```
   001_add_phone_to_users.sql
   002_add_report_status.sql
   003_create_new_table.sql
   ```

2. **Urutan:** jalankan dari nomor terkecil ke terbesar. Jangan melompati nomor.
3. **Sekali per database:** jangan menjalankan file migration yang sama dua kali.
4. **Satu file per perubahan:** setiap perubahan struktur database disimpan dalam file migration baru, memakai nomor setelah nomor terakhir di folder `migrations/`.
5. **Jangan ubah file lama:** file migration yang sudah diterapkan dan digabungkan (merge) ke repository tidak boleh diubah. Jika ada kesalahan, buat migration baru untuk memperbaikinya.
6. **Koordinasi:** setiap perubahan database harus dikoordinasikan dan disetujui tim **Planning** sebelum diterapkan oleh anggota tim.
7. **Backup:** cadangkan data penting (menu **Export** di phpMyAdmin) sebelum menjalankan migration berisiko seperti `DROP`, `DELETE`, atau perubahan tipe data kolom.
8. **Jika gagal di tengah jalan:** jangan lanjut ke nomor berikutnya. Perbaiki masalahnya dulu, atau kembalikan dari backup.

**Template file migration:**

```sql
-- =============================================================================
-- Migration : 001_add_phone_to_users
-- Tanggal   : YYYY-MM-DD
-- Penulis   : Nama
-- Deskripsi : Menambahkan kolom nomor telepon pada tabel users
-- =============================================================================

USE `ruang_aman`;

ALTER TABLE `users`
    ADD COLUMN `phone_number` VARCHAR(20) NULL AFTER `email`;
```

---

## 5. Aturan Memperbarui `schema.sql`

Setelah migration diterapkan dan dipastikan berhasil:

1. Perbarui `database/schema.sql` agar **selalu mencerminkan struktur database lengkap versi terbaru**, termasuk seluruh perubahan dari migration.
2. Jika migration membuat tabel baru, tambahkan blok `CREATE TABLE` pada modul yang sesuai. Perbarui juga komentar header (misalnya **Total Tabel**) bila jumlah tabel berubah.
3. Uji dengan mengimpor `schema.sql` ke database kosong, lalu bandingkan strukturnya dengan database yang sudah dimigrasi (tab **Structure**). Keduanya harus sama.
4. `schema.sql` hanya berisi **struktur**, tanpa perintah `INSERT`.
5. Sertakan file migration baru **dan** `schema.sql` yang sudah diperbarui dalam commit / Pull Request yang sama.

**Alur kerja perubahan database:**

```
1. Perubahan dikoordinasikan dan disetujui tim Planning
2. Buat file migration baru di database/migrations/ (nomor berikutnya)
3. Jalankan migration di database lokal melalui phpMyAdmin
4. Perbarui database/schema.sql sesuai hasil akhir
5. Uji impor schema.sql pada database kosong
6. Commit migration + schema.sql, lalu push dan buat Pull Request
7. Anggota tim lain: git pull, lalu jalankan migration yang belum diterapkan
```

---

## Referensi

- DB-01: Implementasi Database Schema Awal (15 Tabel)
- EERD & Database Schema RuangAman (`Database-Schema.drawio.png`)
- Dokumentasi database: `docs/ruangaman-database/README.md`
