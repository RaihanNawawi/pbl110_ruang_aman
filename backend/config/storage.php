<?php

return [
    // Lokasi penyimpanan bukti di luar folder htdocs
    'evidence_directory' => dirname(__DIR__, 4)
        . DIRECTORY_SEPARATOR
        . 'ruangaman_storage'
        . DIRECTORY_SEPARATOR
        . 'evidences',

    // Batas ukuran maksimal setiap file: 10 MB
    'max_file_size' => 10 * 1024 * 1024,

    // Batas jumlah file bukti dalam satu laporan
    'max_file_count' => 5,

    // Ekstensi file yang diperbolehkan
    'allowed_extensions' => [
        'jpg',
        'jpeg',
        'png',
        'pdf'
    ],

    // MIME type yang diperbolehkan
    'allowed_mime_types' => [
        'image/jpeg',
        'image/png',
        'application/pdf'
    ],
];