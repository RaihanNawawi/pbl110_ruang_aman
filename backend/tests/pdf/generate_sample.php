<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This test must be run from the command line.\n");
}

$projectRoot = dirname(__DIR__, 3);
$autoloadPath = $projectRoot . '/vendor/autoload.php';
$logoPath = $projectRoot . '/frontend/images/ruang_aman_logo.jpeg';

if (!is_file($autoloadPath)) {
    fwrite(STDERR, "Composer dependencies are missing. Run composer install from the project root.\n");
    exit(1);
}

if (!is_file($logoPath)) {
    throw new RuntimeException('The RuangAman logo required by the PDF test was not found.');
}

require_once $autoloadPath;

$logoContents = file_get_contents($logoPath);
if ($logoContents === false) {
    throw new RuntimeException('Unable to read the RuangAman logo for the PDF test.');
}

$logoDataUri = 'data:image/jpeg;base64,' . base64_encode($logoContents);
$trackingUrl = 'https://pbl110ruangaman.vercel.app/?page=lacak-laporan';
$loginUrl = 'https://pbl110ruangaman.vercel.app/?page=login';
$outputDirectory = __DIR__ . '/output';

if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    throw new RuntimeException('Unable to create the PDF test output directory.');
}

function pdf_test_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pdf_test_render(array $report, string $logoDataUri, string $trackingUrl, string $loginUrl): string
{
    $isAnonymous = $report['report_mode'] === 'anonymous';
    $modeLabel = $isAnonymous ? 'Anonim' : 'Teridentifikasi';
    $accessCodeRow = $isAnonymous
        ? '<tr><th>Kode Akses Tiket</th><td class="code">' . pdf_test_escape($report['access_code']) . '</td></tr>'
        : '';
    $identitySection = $isAnonymous
        ? '<p>Identitas tidak dicantumkan untuk laporan anonim.</p>'
        : '<table class="details">
             <tr><th>Nama Pelapor</th><td>' . pdf_test_escape($report['reporter_name']) . '</td></tr>
             <tr><th>Email</th><td>' . pdf_test_escape($report['email']) . '</td></tr>
             <tr><th>NIM</th><td class="code">' . pdf_test_escape($report['identity_number']) . '</td></tr>
           </table>';

    $trackingSection = $isAnonymous
        ? '<ol>
             <li>Buka <a href="' . pdf_test_escape($trackingUrl) . '">' . pdf_test_escape($trackingUrl) . '</a></li>
             <li>Pilih tab <strong>Anonim</strong>, lalu masukkan kode tiket dan kode akses di atas.</li>
             <li>Klik <strong>Lihat Status Laporan</strong> untuk memantau tindak lanjut Satgas.</li>
           </ol>
           <p class="notice">Jaga kerahasiaan kode tiket dan kode akses.</p>'
        : '<ol>
             <li>Buka <a href="' . pdf_test_escape($loginUrl) . '">' . pdf_test_escape($loginUrl) . '</a>.</li>
             <li>Masukkan email dan NIM pada bagian Identitas Pelapor. Untuk akun baru, NIM digunakan sebagai password awal.</li>
             <li>Klik <strong>Masuk</strong>. Anda akan diarahkan ke Dashboard Pelapor untuk melihat dan memantau laporan.</li>
           </ol>
           <p class="notice">Jika sudah memiliki akun, gunakan password akun yang berlaku.</p>';

    return '<!doctype html>
    <html lang="id">
      <head>
        <meta charset="UTF-8">
        <style>
          @page { margin: 30px 42px; }
          body { font-family: "DejaVu Sans", sans-serif; color: #172033; font-size: 10px; line-height: 1.5; }
          .header { width: 100%; border-bottom: 1px solid #1769aa; padding-bottom: 7px; }
          .logo-cell { width: 45px; }
          .logo { width: 38px; height: 40px; vertical-align: middle; }
          .brand { vertical-align: middle; padding-left: 7px; }
          .brand-name { color: #145da0; font-size: 16px; font-weight: bold; }
          h1 { font-size: 15px; margin: 12px 0 10px; color: #172033; }
          h2 { font-size: 11px; margin: 13px 0 6px; color: #145da0; }
          .details { width: 100%; border-collapse: collapse; }
          .details th, .details td { text-align: left; vertical-align: top; border: 1px solid #d5deea; padding: 6px; }
          .details th { width: 31%; background: #f1f5f9; color: #334155; }
          .code { font-family: "DejaVu Sans Mono", monospace; font-weight: bold; color: #145da0; }
          .notice { border: 1px solid #cbd5e1; background: #f8fafc; padding: 7px; }
          ol { padding-left: 20px; }
          li { margin-bottom: 3px; }
          a { color: #145da0; }
          .footer { margin-top: 14px; border-top: 1px solid #d5deea; padding-top: 6px; color: #536176; font-size: 8px; }
        </style>
      </head>
      <body>
        <table class="header">
          <tr>
            <td class="logo-cell"><img class="logo" src="' . $logoDataUri . '" alt="Logo RuangAman"></td>
            <td class="brand">
              <div class="brand-name">RuangAman</div>
            </td>
          </tr>
        </table>

        <h1>Bukti Pengiriman Laporan</h1>

        <h2>Data Penerimaan</h2>
        <table class="details">
          <tr><th>Kode Tiket</th><td class="code">' . pdf_test_escape($report['ticket_code']) . '</td></tr>
          ' . $accessCodeRow . '
          <tr><th>Mode Pelaporan</th><td>' . $modeLabel . '</td></tr>
          <tr><th>Waktu Pengiriman</th><td>' . pdf_test_escape($report['submitted_at']) . '</td></tr>
        </table>

        <h2>Identitas Pelapor</h2>
        ' . $identitySection . '

        <h2>Pelacakan Laporan</h2>
        ' . $trackingSection . '

        <h2>Informasi Kejadian</h2>
        <table class="details">
          <tr><th>Kategori</th><td>' . pdf_test_escape($report['category']) . '</td></tr>
          <tr><th>Tanggal Kejadian</th><td>' . pdf_test_escape($report['incident_date']) . '</td></tr>
          <tr><th>Lokasi</th><td>' . pdf_test_escape($report['location']) . '</td></tr>
          <tr><th>Tingkat Urgensi</th><td>' . pdf_test_escape($report['concern_level']) . '</td></tr>
          <tr><th>Kategori Pelaku</th><td>' . pdf_test_escape($report['perpetrator_category']) . '</td></tr>
          <tr><th>Kronologi</th><td>' . nl2br(pdf_test_escape($report['chronology'])) . '</td></tr>
          <tr><th>Informasi Pelaku</th><td>' . pdf_test_escape($report['perpetrator_description']) . '</td></tr>
          <tr><th>Lampiran</th><td>' . pdf_test_escape($report['evidence_files']) . '</td></tr>
        </table>

        <div class="footer">Bukti pengiriman ini bukan hasil verifikasi atau kesimpulan atas laporan.</div>
      </body>
    </html>';
}

function pdf_test_write(array $report, string $filename, string $logoDataUri, string $trackingUrl, string $loginUrl, string $outputDirectory): void
{
    $options = new \Dompdf\Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', false);

    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->loadHtml(pdf_test_render($report, $logoDataUri, $trackingUrl, $loginUrl), 'UTF-8');
    $dompdf->render();

    $pdfBytes = $dompdf->output();
    if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
        throw new RuntimeException("Dompdf output for {$filename} does not have a valid PDF signature.");
    }

    $outputPath = $outputDirectory . '/' . $filename;
    if (file_put_contents($outputPath, $pdfBytes) === false) {
        throw new RuntimeException("Unable to write the generated PDF test file: {$outputPath}");
    }

    $outputSize = filesize($outputPath);
    if ($outputSize === false) {
        throw new RuntimeException("Unable to read the generated PDF test file size: {$outputPath}");
    }

    fwrite(STDOUT, "PDF generated successfully: {$outputPath} ({$outputSize} bytes)\n");
}

$commonReport = [
    'submitted_at' => '30 Desember 2026, 14.00 WIB',
    'category' => 'Cyberbullying (contoh)',
    'incident_date' => '29 Desember 2026',
    'location' => 'Media Digital / Online (contoh)',
    'concern_level' => 'Sedang (contoh)',
    'perpetrator_category' => 'Teman sebaya (contoh)',
    'chronology' => 'Ini adalah data uji, bukan laporan nyata. Teks kronologi hanya digunakan untuk menguji tampilan PDF.',
    'perpetrator_description' => 'Data contoh untuk pengujian template PDF.',
    'evidence_files' => 'contoh-bukti.png (contoh)',
];

$anonymousReport = $commonReport + [
    'report_mode' => 'anonymous',
    'ticket_code' => 'RA-20261230-TEST0001',
    'access_code' => 'TEST-ACCESS-123',
    'reporter_name' => '',
    'email' => '',
    'identity_number' => '',
];

$identifiedReport = $commonReport + [
    'report_mode' => 'identified',
    'ticket_code' => 'RA-20261230-TEST0002',
    'access_code' => '',
    'reporter_name' => 'Pelapor Contoh',
    'email' => 'pelapor.contoh@example.test',
    'identity_number' => 'NIM-TEST-0002',
];

pdf_test_write($anonymousReport, 'Bukti_Laporan_RuangAman_Anonim_Uji.pdf', $logoDataUri, $trackingUrl, $loginUrl, $outputDirectory);
pdf_test_write($identifiedReport, 'Bukti_Laporan_RuangAman_Teridentifikasi_Uji.pdf', $logoDataUri, $trackingUrl, $loginUrl, $outputDirectory);
