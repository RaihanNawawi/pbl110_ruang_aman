SET NAMES utf8mb4;

CREATE TABLE `status` (
    `id_status` INT NOT NULL AUTO_INCREMENT,
    `status_name` VARCHAR(50) NOT NULL,
    `description` TEXT NOT NULL,
    PRIMARY KEY (`id_status`),
    UNIQUE KEY `uk_status_status_name` (`status_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `concern_level` (
    `id_concern_level` INT NOT NULL AUTO_INCREMENT,
    `level_value` TINYINT NOT NULL,
    `level_name` VARCHAR(50) NOT NULL,
    `description` TEXT NOT NULL,
    PRIMARY KEY (`id_concern_level`),
    UNIQUE KEY `uk_concern_level_value` (`level_value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `status` (`id_status`, `status_name`, `description`) VALUES
(1, 'Diterima', 'Laporan berhasil dikirim dan telah tercatat di sistem.'),
(2, 'Diverifikasi', 'Laporan sedang ditinjau untuk memeriksa informasi dan kelengkapannya.'),
(3, 'Diproses', 'Laporan sedang ditindaklanjuti oleh petugas.'),
(4, 'Selesai', 'Penanganan laporan telah diselesaikan.');

INSERT INTO `concern_level` (`id_concern_level`, `level_value`, `level_name`, `description`) VALUES
(1, 1, 'Rendah', 'Tidak ada bahaya langsung; kebutuhan informasi atau dukungan awal.'),
(2, 2, 'Sedang', 'Situasi mengganggu kenyamanan atau keamanan dan perlu ditindaklanjuti.'),
(3, 3, 'Tinggi', 'Dampak serius atau berulang yang perlu mendapat penanganan segera.'),
(4, 4, 'Sangat tinggi', 'Risiko tinggi terhadap keamanan yang membutuhkan respons cepat.'),
(5, 5, 'Darurat', 'Ada bahaya langsung atau kebutuhan pertolongan segera.');

ALTER TABLE `reports`
    ADD COLUMN `id_status` INT NULL AFTER `id_location`,
    ADD COLUMN `id_concern_level` INT NULL AFTER `id_status`;

UPDATE `reports` r
INNER JOIN `status` s
    ON s.`status_name` = CASE r.`status`
        WHEN 'submitted' THEN 'Diterima'
        WHEN 'in_verification' THEN 'Diverifikasi'
        WHEN 'in_progress' THEN 'Diproses'
        WHEN 'waiting_info' THEN 'Diproses'
        WHEN 'resolved' THEN 'Selesai'
        WHEN 'archived' THEN 'Selesai'
    END
INNER JOIN `concern_level` cl
    ON cl.`level_value` = r.`concern_level`
SET
    r.`id_status` = s.`id_status`,
    r.`id_concern_level` = cl.`id_concern_level`;

ALTER TABLE `reports`
    MODIFY COLUMN `id_status` INT NOT NULL,
    MODIFY COLUMN `id_concern_level` INT NOT NULL,
    DROP INDEX `uk_reports_qr_token`,
    ADD KEY `idx_reports_id_status` (`id_status`),
    ADD KEY `idx_reports_id_concern_level` (`id_concern_level`),
    ADD CONSTRAINT `fk_reports_status`
        FOREIGN KEY (`id_status`) REFERENCES `status` (`id_status`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_reports_concern_level`
        FOREIGN KEY (`id_concern_level`) REFERENCES `concern_level` (`id_concern_level`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    DROP COLUMN `qr_token`,
    DROP COLUMN `priority`,
    DROP COLUMN `concern_level`,
    DROP COLUMN `status`,
    DROP COLUMN `updated_at`;

DROP TABLE `status_histories`;
