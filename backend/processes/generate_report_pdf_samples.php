<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This test must be run from the command line.\n");
}

$projectRoot = dirname(__DIR__, 2);
$autoloadPath = $projectRoot . '/vendor/autoload.php';

if (!is_file($autoloadPath)) {
    fwrite(STDERR, "Composer dependencies are missing. Run composer install from the project root.\n");
    exit(1);
}

require_once $autoloadPath;
require_once $projectRoot . '/backend/includes/report_pdf.php';

$outputDirectory = __DIR__ . '/pdf-samples';
if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    throw new RuntimeException('Unable to create the PDF test output directory.');
}

$logoPath = $projectRoot . '/frontend/images/ruang_aman_logo.jpeg';
$trackingUrl = 'index.php?page=lacak-laporan';
$loginUrl = 'index.php?page=login';
$commonReport = [
    'submitted_at' => '30 Desember 2026, 14.00 WIB',
    'status' => 'Diterima',
    'category' => 'Cyberbullying (contoh)',
    'incident_date' => '29 Desember 2026',
    'location' => 'Media Digital / Online (contoh)',
    'concern_level' => 'Sedang (contoh)',
    'perpetrator_category' => 'Teman sebaya (contoh)',
    'chronology' => 'Ini adalah data uji, bukan laporan nyata. Teks kronologi hanya digunakan untuk menguji tampilan PDF.',
    'perpetrator_description' => 'Data contoh untuk pengujian template PDF.',
    'evidence_count' => 1,
];

$reports = [
    [
        'filename' => 'Bukti_Laporan_RuangAman_Anonim_Uji.pdf',
        'data' => $commonReport + [
            'report_mode' => 'anonymous',
            'ticket_code' => 'RA-20261230-TEST0001',
            'access_code' => 'TEST-ACCESS-123',
            'reporter_name' => '',
            'email' => '',
            'identity_number' => '',
        ],
    ],
    [
        'filename' => 'Bukti_Laporan_RuangAman_Teridentifikasi_Uji.pdf',
        'data' => $commonReport + [
            'report_mode' => 'identified',
            'ticket_code' => 'RA-20261230-TEST0002',
            'access_code' => '',
            'reporter_name' => 'Pelapor Contoh',
            'email' => 'pelapor.contoh@example.test',
            'identity_number' => 'NIM-TEST-0002',
        ],
    ],
];

foreach ($reports as $sample) {
    $html = report_pdf_render_html($sample['data'], $logoPath, $trackingUrl, $loginUrl);
    $requiredContent = $sample['data']['report_mode'] === 'anonymous'
        ? [
            $sample['data']['ticket_code'],
            $sample['data']['access_code'],
            'Lihat Status Laporan',
        ]
        : [
            $sample['data']['ticket_code'],
            $sample['data']['email'],
            $sample['data']['identity_number'],
            'Dashboard Pelapor',
        ];

    foreach ($requiredContent as $expectedText) {
        if (strpos($html, $expectedText) === false) {
            throw new RuntimeException('PDF test template is missing expected content: ' . $expectedText);
        }
    }

    if ($sample['data']['report_mode'] === 'anonymous') {
        $ticketPosition = strpos($html, '<tr><th>Kode Tiket</th>');
        $accessPosition = strpos($html, '<tr><th>Kode Akses Tiket</th>');
        $modePosition = strpos($html, '<tr><th>Mode Pelaporan</th>');

        if (
            $ticketPosition === false
            || $accessPosition === false
            || $modePosition === false
            || !($ticketPosition < $accessPosition && $accessPosition < $modePosition)
        ) {
            throw new RuntimeException('Anonymous PDF must place the access code directly below its ticket code.');
        }
    } else {
        $identityPosition = strpos($html, '<h2>Identitas Pelapor</h2>');
        $trackingPosition = strpos($html, '<h2>Pelacakan Laporan</h2>');
        $incidentPosition = strpos($html, '<h2>Informasi Kejadian</h2>');

        if (
            $identityPosition === false
            || $trackingPosition === false
            || $incidentPosition === false
            || !($identityPosition < $trackingPosition && $trackingPosition < $incidentPosition)
        ) {
            throw new RuntimeException('Identified PDF tracking instructions must follow reporter identity.');
        }
    }

    $pdfBytes = report_pdf_generate_bytes($html);
    $outputPath = $outputDirectory . '/' . $sample['filename'];

    if (file_put_contents($outputPath, $pdfBytes) === false) {
        throw new RuntimeException('Unable to write the generated PDF test file: ' . $outputPath);
    }

    $outputSize = filesize($outputPath);
    if ($outputSize === false) {
        throw new RuntimeException('Unable to read the generated PDF test file size: ' . $outputPath);
    }

    fwrite(STDOUT, "PDF generated successfully: {$outputPath} ({$outputSize} bytes)\n");
}
