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

-- 5. Status laporan
INSERT INTO `status` (`id_status`, `status_name`, `description`) VALUES
(1, 'Diterima', 'Laporan berhasil dikirim dan telah tercatat di sistem.'),
(2, 'Diverifikasi', 'Laporan sedang ditinjau untuk memeriksa informasi dan kelengkapannya.'),
(3, 'Diproses', 'Laporan sedang ditindaklanjuti oleh petugas.'),
(4, 'Selesai', 'Penanganan laporan telah diselesaikan.')
ON DUPLICATE KEY UPDATE `id_status` = `id_status`;

-- 6. Tingkat urgensi laporan
INSERT INTO `concern_level` (`id_concern_level`, `level_value`, `level_name`, `description`) VALUES
(1, 1, 'Rendah', 'Tidak ada bahaya langsung; kebutuhan informasi atau dukungan awal.'),
(2, 2, 'Sedang', 'Situasi mengganggu kenyamanan atau keamanan dan perlu ditindaklanjuti.'),
(3, 3, 'Tinggi', 'Dampak serius atau berulang yang perlu mendapat penanganan segera.'),
(4, 4, 'Sangat tinggi', 'Risiko tinggi terhadap keamanan yang membutuhkan respons cepat.'),
(5, 5, 'Darurat', 'Ada bahaya langsung atau kebutuhan pertolongan segera.')
ON DUPLICATE KEY UPDATE `id_concern_level` = `id_concern_level`;

COMMIT;

-- Pemeriksaan hasil
SELECT * FROM `roles` ORDER BY `id_role`;