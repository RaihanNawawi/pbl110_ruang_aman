SET NAMES utf8mb4;
START TRANSACTION;

-- Batam Siaga 112: https://batam.go.id/batam-siaga-112/
INSERT INTO `emergency_contacts`
    (`service_name`, `description`, `location_address`, `phone_number`, `is_active`)
SELECT
    'Ambulans Darurat - Batam Siaga 112',
    'Hubungi Batam Siaga untuk kegawatdaruratan medis dan permintaan ambulans di Kota Batam. Sampaikan lokasi kejadian dengan jelas.',
    'Wilayah layanan: Kota Batam, Kepulauan Riau',
    '112',
    1
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `emergency_contacts`
    WHERE `service_name` = 'Ambulans Darurat - Batam Siaga 112'
);

-- Call Center Polri 110: https://polri.go.id/kontak/call-center-110
INSERT INTO `emergency_contacts`
    (`service_name`, `description`, `location_address`, `phone_number`, `is_active`)
SELECT
    'Polisi - Call Center Polri 110',
    'Hubungi Call Center Polri untuk laporan atau permintaan bantuan kepolisian. Panggilan ke 110 tidak dipungut biaya.',
    'Wilayah layanan: Kota Batam, Kepulauan Riau',
    '110',
    1
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `emergency_contacts`
    WHERE `service_name` = 'Polisi - Call Center Polri 110'
);

-- Kontak umum dan alamat kampus: https://www.polibatam.ac.id/kontak/
INSERT INTO `emergency_contacts`
    (`service_name`, `description`, `location_address`, `phone_number`, `email`, `is_active`)
SELECT
    'Satgas PPKS/PPKPT Politeknik Negeri Batam',
    'Hubungi kanal umum resmi Polibatam dan minta disambungkan ke Satgas PPKPT/PPKS. Nomor telepon ini adalah kontak umum kampus, bukan hotline langsung Satgas.',
    'Jl. Ahmad Yani, Batam Kota, Kota Batam, Kepulauan Riau, Indonesia',
    '+62-778-469858 ext.1017',
    'info@polibatam.ac.id',
    1
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `emergency_contacts`
    WHERE `service_name` = 'Satgas PPKS/PPKPT Politeknik Negeri Batam'
);

COMMIT;

SELECT
    `id_contact`,
    `service_name`,
    `phone_number`,
    `location_address`,
    `is_active`
FROM `emergency_contacts`
WHERE `service_name` IN (
    'Ambulans Darurat - Batam Siaga 112',
    'Polisi - Call Center Polri 110',
    'Satgas PPKS/PPKPT Politeknik Negeri Batam'
)
ORDER BY `id_contact`;
