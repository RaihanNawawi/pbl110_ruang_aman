-- DB-03: Seed data master tables RuangAman (DRAF)
-- Sebelum dijalankan: cocokkan nama tabel, kolom, dan ID dengan
-- database/schema.sql (DB-01/DB-02). Draf ini mengasumsikan kolom `id` dan `name`.
-- Aman dijalankan ulang selama `id` berupa PRIMARY KEY.

SET NAMES utf8mb4;
START TRANSACTION;

-- 1. roles (wajib)
INSERT INTO `roles` (`id`, `name`) VALUES
  (1, 'Admin'),
  (2, 'Satgas'),
  (3, 'Pelapor')
ON DUPLICATE KEY UPDATE `id` = `id`;

-- 2. categories
-- Nilai diambil dari frontend/pages/detail-kejadian.php.
-- Hapus tanda komentar HANYA setelah disetujui tim Planning.
-- INSERT INTO `categories` (`id`, `name`) VALUES
--   (1, 'Verbal'),
--   (2, 'Nonverbal'),
--   (3, 'Cyberbullying')
-- ON DUPLICATE KEY UPDATE `id` = `id`;

-- 3. education_categories
-- Nilai diambil dari frontend/pages/edukasi.php. Tunggu persetujuan.
-- INSERT INTO `education_categories` (`id`, `name`) VALUES
--   (1, 'Bentuk Kekerasan'),
--   (2, 'Pencegahan'),
--   (3, 'Prosedur Pelaporan'),
--   (4, 'Dukungan Korban')
-- ON DUPLICATE KEY UPDATE `id` = `id`;

-- 4. locations
-- Nilai diambil dari frontend/pages/detail-kejadian.php. Tunggu persetujuan.
-- INSERT INTO `locations` (`id`, `name`) VALUES
--   (1, 'Ruang Kelas'),
--   (2, 'Laboratorium'),
--   (3, 'Perpustakaan'),
--   (4, 'Kantin'),
--   (5, 'Toilet'),
--   (6, 'Area Kampus Lainnya'),
--   (7, 'Media Digital / Online'),
--   (8, 'Lokasi Lainnya')
-- ON DUPLICATE KEY UPDATE `id` = `id`;

COMMIT;

-- Pemeriksaan hasil
SELECT * FROM `roles` ORDER BY `id`;