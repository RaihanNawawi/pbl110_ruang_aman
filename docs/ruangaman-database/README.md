# Dokumentasi Database — Aplikasi RuangAman

Repositori dokumentasi desain basis data **Aplikasi RuangAman** yang mencakup model konseptual **EERD (Notasi Peter Chen)**, **Database Schema Relasional Fisik (MySQL / Crow's Foot — 15 Tabel)**, serta skrip **SQL DDL** siap pakai.

---

## Struktur Direktori

```text
ruangaman-database/
├── README.md
├── images/
    ├── eerd-ruangaman.png
    └── schema-relasional-ruangaman.png

```

---

## Daftar Dokumentasi

| Dokumen | Deskripsi |
| :--- | :--- |
| **[EERD (Notasi Peter Chen)](docs/EERD.md)** | Model konseptual EERD lengkap dengan *Supertype/Subtype* (`USERS`, `REPORTS`), *Associative Entity* (`ASSIGNMENTS`), diagram Mermaid, dan gambar EERD. |
| **[Database Schema Relasional](docs/DATABASE_SCHEMA.md)** | Skema fisik MySQL (15 tabel), notasi Crow's Foot, diagram Mermaid `erDiagram`, dan kamus data lengkap seluruh kolom & constraint. |
| **[SQL DDL Schema](sql/schema_ruangaman.sql)** | Skrip `CREATE TABLE` MySQL (InnoDB, `utf8mb4`) siap eksekusi untuk seluruh 15 tabel beserta Primary Key, Unique Key, Foreign Key, dan Index. |

---

# Enhanced Entity Relationship Diagram (EERD) — Aplikasi RuangAman

Dokumentasi konseptual basis data **Aplikasi RuangAman** menggunakan notasi **Enhanced Entity Relationship Diagram (EERD — Peter Chen)** yang mencakup konsep *Generalization/Specialization*, *Associative Entity*, serta pemodelan laporan teridentifikasi dan anonim.

---

## Diagram EERD

![EERD Aplikasi RuangAman](images/EERD.drawio.png)

---

## Ringkasan Arsitektur Konseptual (EERD)

Model EERD RuangAman terdiri dari **15 entitas fisik utama** yang diorganisasikan ke dalam 5 domain fungsional, dilengkapi dengan 2 hierarki *Supertype/Subtype* dan 1 *Associative Entity*:

### 1. Hierarki Supertype & Subtype (*Disjoint, Total Specialization*)

#### A. Supertype `USERS`
Setiap pengguna dalam sistem memiliki satu peran utama (*Disjoint*, simbol `d`) dan wajib termasuk ke dalam salah satu subtipe (*Total Specialization*, garis ganda):

| Subtype | Deskripsi | Relasi Khusus |
| :--- | :--- | :--- |
| **Pelapor (Teridentifikasi)** | Pengguna civitas akademika yang melapor dengan identitas terverifikasi | Terhubung ke `MAGIC_LINKS` (autentikasi *passwordless*) dan `LAPORAN TERIDENTIFIKASI` |
| **Admin** | Pengelola sistem, manajemen pengguna, konten edukasi, dan penugasan kasus | Mengelola `EDUCATION_CONTENTS` dan melakukan penugasan pada `ASSIGNMENTS` (`assigned_by`) |
| **Satgas** | Anggota Satuan Tugas yang memverifikasi, menangani, dan berkomunikasi pada laporan | Ditugaskan pada `ASSIGNMENTS` (`id_assignee`), melakukan `REPORT_VERIFICATIONS`, memperbarui `STATUS_HISTORIES`, dan mengirim `MESSAGES` |

#### B. Supertype `REPORTS`
Setiap laporan yang masuk terbagi secara *Disjoint & Total* (`d`) berdasarkan mode pelaporan (`report_mode`):

| Subtype | Deskripsi | Atribut / Relasi Khusus |
| :--- | :--- | :--- |
| **Laporan Teridentifikasi** | Laporan yang dibuat oleh pengguna yang login (`id_user` terisi) | Terhubung langsung ke subtipe `PELAPOR` |
| **Laporan Anonim** | Laporan tanpa identitas pengguna (`id_user = NULL`) untuk menjaga privasi pelapor | Memiliki atribut khusus `access_code` (bersama `ticket_code` & `qr_token`) untuk pelacakan status dan komunikasi anonim |

---

### 2. Associative Entity (Relasi Terner)

- **`ASSIGNMENTS`** *(Entitas Asosiatif)*: Memodelkan penugasan kasus secara terner antara **`ADMIN`** (pemberi tugas), **`SATGAS`** (penerima tugas), dan **`REPORTS`** (laporan yang ditangani), lengkap dengan riwayat waktu penugasan (`assigned_at`, `unassigned_at`) dan alasan (`reason`).

---

### 3. Daftar Entitas & Peran dalam Sistem

| No | Entitas | Domain | Sifat |
| :-: | :--- | :--- | :--- |
| 1 | `ROLES` | Autentikasi & Akses | Master Data |
| 2 | `USERS` | Autentikasi & Akses | Supertype |
| 3 | `MAGIC_LINKS` | Autentikasi & Akses | Transaksional |
| 4 | `CATEGORIES` | Master Pelaporan | Master Data |
| 5 | `LOCATIONS` | Master Pelaporan | Master Data |
| 6 | `REPORTS` | Inti Pelaporan | Supertype |
| 7 | `EVIDENCES` | Inti Pelaporan | Weak / Child Entity |
| 8 | `ASSIGNMENTS` | Penanganan Kasus | Associative Entity |
| 9 | `REPORT_VERIFICATIONS` | Penanganan Kasus | Transaksional *(Baru)* |
| 10 | `STATUS_HISTORIES` | Penanganan Kasus | Audit Trail |
| 11 | `MESSAGES` | Komunikasi | Transaksional |
| 12 | `NOTIFICATIONS` | Notifikasi In-App | Transaksional *(Baru)* |
| 13 | `EDUCATION_CATEGORIES` | Konten Edukasi | Master Data |
| 14 | `EDUCATION_CONTENTS` | Konten Edukasi | Konten |
| 15 | `EMERGENCY_CONTACTS` | Direktori Layanan | Standalone *(Baru)* |

---

# Database Schema Relasional Fisik (MySQL / Crow's Foot) — Aplikasi RuangAman

Dokumentasi skema relasional fisik (**15 tabel**, MySQL InnoDB) untuk **Aplikasi RuangAman** dengan notasi **Crow's Foot**, lengkap dengan diagram Mermaid interaktif dan kamus data.

---

## Diagram Schema Relasional

![Database Schema Relasional Fisik Aplikasi RuangAman](images/Database-Schema.drawio.png)

---

## Legenda & Kardinalitas

- **`PK`**: Primary Key (`AUTO_INCREMENT`, `NOT NULL`)
- **`FK`**: Foreign Key (Integritas Referensial InnoDB)
- **`UK`**: Unique Constraint (Nilai Unik)
- **`NN` / `NULL`**: `NOT NULL` (Wajib) / `NULL` (Opsional atau Mode Anonim)

**Kardinalitas Crow's Foot:**
- `||──o{` : Satu (Wajib) ke Nol-atau-Banyak (`1` to `0..N`)
- `||──|{` : Satu (Wajib) ke Satu-atau-Banyak (`1` to `1..N`, contoh: `reports` ke `status_histories`)
- `o|──o{` : Nol-atau-Satu (Mode Anonim / Sistem) ke Nol-atau-Banyak (`0..1` to `0..N`)

**3 Tabel Baru Hasil Analisis:**
1. `report_verifications` — Checklist & hasil verifikasi oleh Satgas.
2. `notifications` — Notifikasi lonceng *in-app* untuk Admin & Satgas.
3. `emergency_contacts` — Direktori layanan & kontak darurat (tabel *standalone*).

---

## Kamus Data (15 Tabel)

### 1. `roles`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_role` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik peran pengguna |
| `role_name` | `VARCHAR(50)` | `UK`, `NN` | Nama peran (`pelapor`, `admin`, `satgas`) |

### 2. `users`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_user` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik pengguna |
| `id_role` | `INT` | `FK`, `NN` | Referensi ke `roles.id_role` |
| `name` | `VARCHAR(100)` | `NULL` | Nama lengkap pengguna |
| `email` | `VARCHAR(100)` | `UK`, `NN` | Alamat email unik |
| `password` | `VARCHAR(255)` | `NULL` | Hash password (opsional jika menggunakan *magic link*) |
| `academic_role` | `VARCHAR(50)` | `NULL` | Peran akademik (Mahasiswa, Dosen, Tendik, dll.) |
| `identity_number` | `VARCHAR(50)` | `NULL` | NIM / NIP / identitas institusi |
| `account_status` | `ENUM` | `NN` | Status akun pengguna |
| `admin_notes` | `TEXT` | `NULL` | Catatan internal dari Admin |
| `email_verified_at` | `DATETIME` | `NULL` | Waktu verifikasi email |
| `created_at` | `DATETIME` | `NN` | Waktu pembuatan akun |
| `updated_at` | `DATETIME` | `NULL` | Waktu pembaruan terakhir |

### 3. `magic_links`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_magic_link` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik tautan autentikasi |
| `id_user` | `INT` | `FK`, `NN` | Referensi ke `users.id_user` |
| `token` | `VARCHAR(255)` | `UK`, `NN` | Token unik *magic link* |
| `created_at` | `DATETIME` | `NN` | Waktu token dibuat |
| `expires_at` | `DATETIME` | `NN` | Waktu kedaluwarsa token |
| `used_at` | `DATETIME` | `NULL` | Waktu token digunakan |

### 4. `categories`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_category` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik kategori laporan |
| `category_name` | `VARCHAR(100)` | `UK`, `NN` | Nama kategori kejadian |
| `description` | `TEXT` | `NULL` | Deskripsi kategori |

### 5. `locations`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_location` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik lokasi |
| `location_name` | `VARCHAR(100)` | `UK`, `NN` | Nama lokasi kejadian |
| `description` | `VARCHAR(255)` | `NULL` | Keterangan tambahan lokasi |

### 6. `reports`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_report` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik laporan |
| `id_user` | `INT` | `FK`, `NULL` | Referensi ke `users.id_user` (`NULL` untuk mode anonim) |
| `id_category` | `INT` | `FK`, `NN` | Referensi ke `categories.id_category` |
| `id_location` | `INT` | `FK`, `NN` | Referensi ke `locations.id_location` |
| `ticket_code` | `VARCHAR(30)` | `UK`, `NN` | Kode tiket pelacakan laporan |
| `report_mode` | `ENUM` | `NN` | Mode laporan (`identified` / `anonymous`) |
| `access_code` | `VARCHAR(255)` | `NULL` | Kode akses/PIN untuk laporan anonim |
| `qr_token` | `VARCHAR(255)` | `UK`, `NN` | Token unik untuk akses cepat via QR Code |
| `incident_date` | `DATE` | `NN` | Tanggal kejadian |
| `chronology` | `TEXT` | `NN` | Kronologi lengkap kejadian |
| `perpetrator_category` | `VARCHAR(50)` | `NN` | Kategori terlapor/pelaku |
| `perpetrator_description` | `TEXT` | `NULL` | Deskripsi tambahan terlapor |
| `concern_level` | `TINYINT` | `NN` | Tingkat kekhawatiran/urgensi pelapor |
| `status` | `ENUM` | `NN` | Status penanganan laporan saat ini |
| `priority` | `ENUM` | `NULL` | Tingkat prioritas kasus |
| `created_at` | `DATETIME` | `NN` | Waktu laporan dibuat |
| `updated_at` | `DATETIME` | `NULL` | Waktu laporan terakhir diperbarui |

### 7. `evidences`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_evidence` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik bukti lampiran |
| `id_report` | `INT` | `FK`, `NN` | Referensi ke `reports.id_report` |
| `file_name` | `VARCHAR(255)` | `NN` | Nama berkas asli |
| `file_path` | `VARCHAR(500)` | `NN` | Lokasi penyimpanan berkas |
| `file_type` | `VARCHAR(50)` | `NULL` | Tipe MIME / ekstensi berkas |
| `file_size` | `INT` | `NULL` | Ukuran berkas (byte) |
| `uploaded_at` | `DATETIME` | `NN` | Waktu unggah berkas |

### 8. `assignments`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_assignment` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik penugasan |
| `id_report` | `INT` | `FK`, `NN` | Referensi ke `reports.id_report` |
| `id_assignee` | `INT` | `FK`, `NN` | Referensi ke `users.id_user` (Satgas penerima tugas) |
| `assigned_by` | `INT` | `FK`, `NN` | Referensi ke `users.id_user` (Admin pemberi tugas) |
| `assigned_at` | `DATETIME` | `NN` | Waktu penugasan |
| `unassigned_at` | `DATETIME` | `NULL` | Waktu pencabutan/pengalihan tugas |
| `reason` | `TEXT` | `NULL` | Alasan penugasan atau pengalihan |

### 9. `report_verifications` *(Baru)*
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_verification` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik verifikasi |
| `id_report` | `INT` | `FK`, `NN` | Referensi ke `reports.id_report` |
| `verified_by` | `INT` | `FK`, `NN` | Referensi ke `users.id_user` (Satgas verifikator) |
| `is_info_complete` | `TINYINT(1)` | `NN` | Checklist kelengkapan informasi |
| `is_evidence_checked` | `TINYINT(1)` | `NN` | Checklist pemeriksaan bukti |
| `is_consistency_checked` | `TINYINT(1)` | `NN` | Checklist konsistensi kronologi |
| `verification_result` | `VARCHAR(50)` | `NN` | Hasil verifikasi |
| `verification_notes` | `TEXT` | `NULL` | Catatan verifikasi Satgas |
| `verified_at` | `DATETIME` | `NN` | Waktu verifikasi selesai |

### 10. `status_histories`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_history` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik riwayat status |
| `id_report` | `INT` | `FK`, `NN` | Referensi ke `reports.id_report` |
| `status` | `ENUM` | `NN` | Status yang tercatat pada riwayat |
| `changed_by` | `INT` | `FK`, `NULL` | Referensi ke `users.id_user` (`NULL` jika sistem/anonim) |
| `changed_at` | `DATETIME` | `NN` | Waktu perubahan status |
| `notes` | `TEXT` | `NULL` | Catatan perubahan status |

### 11. `messages`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_message` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik pesan |
| `id_report` | `INT` | `FK`, `NN` | Referensi ke `reports.id_report` |
| `id_sender` | `INT` | `FK`, `NULL` | Referensi ke `users.id_user` (`NULL` untuk pelapor anonim) |
| `sender_role` | `ENUM` | `NN` | Peran pengirim pesan |
| `message` | `TEXT` | `NULL` | Isi teks pesan |
| `attachment_name` | `VARCHAR(255)` | `NULL` | Nama lampiran pesan |
| `attachment_path` | `VARCHAR(500)` | `NULL` | Path berkas lampiran |
| `attachment_type` | `VARCHAR(50)` | `NULL` | Tipe MIME lampiran |
| `attachment_size` | `INT` | `NULL` | Ukuran lampiran (byte) |
| `sent_at` | `DATETIME` | `NN` | Waktu pesan dikirim |
| `read_at` | `DATETIME` | `NULL` | Waktu pesan dibaca |

### 12. `notifications` *(Baru)*
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_notification` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik notifikasi |
| `id_user` | `INT` | `FK`, `NN` | Referensi ke `users.id_user` (penerima notifikasi) |
| `id_report` | `INT` | `FK`, `NULL` | Referensi opsional ke `reports.id_report` |
| `type` | `VARCHAR(50)` | `NN` | Jenis notifikasi |
| `title` | `VARCHAR(200)` | `NN` | Judul notifikasi |
| `message` | `TEXT` | `NN` | Isi pesan notifikasi |
| `is_read` | `TINYINT(1)` | `NN` | Status sudah dibaca (`0` / `1`) |
| `read_at` | `DATETIME` | `NULL` | Waktu notifikasi dibaca |
| `created_at` | `DATETIME` | `NN` | Waktu notifikasi dibuat |

### 13. `education_categories`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_edu_category` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik kategori edukasi |
| `category_name` | `VARCHAR(100)` | `UK`, `NN` | Nama kategori konten edukasi |
| `description` | `VARCHAR(255)` | `NULL` | Deskripsi kategori edukasi |
| `created_at` | `DATETIME` | `NN` | Waktu kategori dibuat |

### 14. `education_contents`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_content` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik konten edukasi |
| `id_edu_category` | `INT` | `FK`, `NN` | Referensi ke `education_categories.id_edu_category` |
| `created_by` | `INT` | `FK`, `NULL` | Referensi ke `users.id_user` (Admin pembuat konten) |
| `title` | `VARCHAR(200)` | `NN` | Judul artikel/konten |
| `slug` | `VARCHAR(200)` | `UK`, `NN` | Slug URL unik |
| `content` | `TEXT` | `NN` | Isi konten edukasi |
| `thumbnail` | `VARCHAR(500)` | `NULL` | URL/path gambar thumbnail |
| `status` | `ENUM` | `NN` | Status publikasi (`draft`, `published`, `archived`) |
| `published_at` | `DATETIME` | `NULL` | Waktu publikasi |
| `created_at` | `DATETIME` | `NN` | Waktu konten dibuat |
| `updated_at` | `DATETIME` | `NULL` | Waktu pembaruan terakhir |

### 15. `emergency_contacts` *(Baru — Standalone)*
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_contact` | `INT` | `PK`, `NN`, `AUTO_INCREMENT` | ID unik kontak darurat |
| `service_name` | `VARCHAR(150)` | `NN` | Nama unit layanan / kontak darurat |
| `description` | `TEXT` | `NULL` | Deskripsi layanan |
| `location_address` | `VARCHAR(255)` | `NULL` | Alamat fisik layanan |
| `operational_hours` | `VARCHAR(100)` | `NULL` | Jam operasional layanan |
| `phone_number` | `VARCHAR(50)` | `NN` | Nomor telepon / hotline |
| `email` | `VARCHAR(100)` | `NULL` | Email layanan |
| `is_active` | `TINYINT(1)` | `NN` | Status aktif kontak (`1` aktif, `0` nonaktif) |
| `created_at` | `DATETIME` | `NN` | Waktu data dibuat |
| `updated_at` | `DATETIME` | `NULL` | Waktu pembaruan terakhir |

---