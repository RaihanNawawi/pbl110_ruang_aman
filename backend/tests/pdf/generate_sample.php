<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This test must be run from the command line.\n");
}

$projectRoot = dirname(__DIR__, 3);
$autoloadPath = $projectRoot . '/vendor/autoload.php';

if (!is_file($autoloadPath)) {
    fwrite(STDERR, "Composer dependencies are missing. Run composer install from the project root.\n");
    exit(1);
}

require_once $autoloadPath;

$options = new \Dompdf\Options();
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isRemoteEnabled', false);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->setPaper('A4');
$dompdf->loadHtml(
    '<!doctype html>
    <html lang="id">
      <head>
        <meta charset="UTF-8">
        <style>
          body { font-family: "DejaVu Sans", sans-serif; color: #172033; font-size: 12px; }
          h1 { color: #145da0; font-size: 20px; }
          .label { color: #536176; font-size: 10px; text-transform: uppercase; }
          .value { margin: 4px 0 16px; }
          .notice { border: 1px solid #cbd5e1; padding: 12px; }
        </style>
      </head>
      <body>
        <h1>Bukti Laporan RuangAman - Uji Dompdf</h1>
        <p>Dokumen contoh ini dibuat untuk memverifikasi instalasi Dompdf.</p>
        <div class="label">Mode laporan</div>
        <div class="value">Anonim (contoh)</div>
        <div class="label">Kode tiket contoh</div>
        <div class="value">RA-20261230-TEST0001</div>
        <div class="label">Kronologi contoh</div>
        <div class="value">Ini adalah data uji, bukan laporan nyata. Teks laporan tampil dalam PDF.</div>
        <div class="notice">Simpan bukti laporan dengan aman. Data di dokumen ini hanya contoh.</div>
      </body>
    </html>',
    'UTF-8'
);
$dompdf->render();

$outputDirectory = __DIR__ . '/output';
if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    throw new RuntimeException('Unable to create the PDF test output directory.');
}

$outputPath = $outputDirectory . '/ruang-aman-dompdf-test.pdf';
$pdfBytes = $dompdf->output();

if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
    throw new RuntimeException('Dompdf output does not have a valid PDF signature.');
}

if (file_put_contents($outputPath, $pdfBytes) === false) {
    throw new RuntimeException('Unable to write the generated PDF test file.');
}

$outputSize = filesize($outputPath);
if ($outputSize === false) {
    throw new RuntimeException('Unable to read the generated PDF test file size.');
}

fwrite(STDOUT, "PDF generated successfully: {$outputPath}\n");
fwrite(STDOUT, "File size: {$outputSize} bytes\n");
