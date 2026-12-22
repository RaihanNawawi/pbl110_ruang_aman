SET NAMES utf8mb4;
START TRANSACTION;

-- 1. roles (wajib)
INSERT INTO `roles` (`id_role`, `role_name`) VALUES
  (1, 'Admin'),
  (2, 'Satgas'),
  (3, 'Pelapor')
ON DUPLICATE KEY UPDATE `id_role` = `id_role`;

-- 2. categories
INSERT INTO `categories` (`id_category`, `category_name`) VALUES
(1, 'Verbal'),
(2, 'Nonverbal'),
(3, 'Cyberbullying')
ON DUPLICATE KEY UPDATE `id_category` = `id_category`;

-- 3. education_categories
INSERT INTO `education_categories` (`id_edu_category`, `category_name`) VALUES
(1, 'Bentuk Kekerasan'),
(2, 'Pencegahan'),
(3, 'Prosedur Pelaporan'),
(4, 'Dukungan Korban')
ON DUPLICATE KEY UPDATE `id_edu_category` = `id_edu_category`;

-- 4. locations
INSERT INTO `locations` (`id_location`, `location_name`) VALUES
(1, 'Ruang Kelas'),
(2, 'Laboratorium'),
(3, 'Perpustakaan'),
(4, 'Kantin'),
(5, 'Toilet'),
(6, 'Area Kampus Lainnya'),
(7, 'Media Digital / Online'),
(8, 'Lokasi Lainnya')
ON DUPLICATE KEY UPDATE `id_location` = `id_location`;

COMMIT;

-- Pemeriksaan hasil
SELECT * FROM `roles` ORDER BY `id_role`;