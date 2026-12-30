<?php

/**
 * Membuat HTML dan byte PDF bukti pengiriman laporan.
 */

function report_pdf_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * @param array<string, mixed> $report
 */
function report_pdf_render_html(
    array $report,
    string $logoPath,
    string $trackingUrl,
    string $loginUrl
): string {
    $logoContents = file_get_contents($logoPath);
    if ($logoContents === false) {
        throw new RuntimeException('Logo RuangAman tidak dapat dibaca untuk PDF.');
    }

    $isAnonymous = ($report['report_mode'] ?? null) === 'anonymous';
    if (!$isAnonymous && ($report['report_mode'] ?? null) !== 'identified') {
        throw new InvalidArgumentException('Mode laporan untuk PDF tidak valid.');
    }

    $logoDataUri = 'data:image/jpeg;base64,' . base64_encode($logoContents);
    $ticketCode = report_pdf_escape((string) ($report['ticket_code'] ?? ''));
    $accessCodeRow = $isAnonymous
        ? '<tr><th>Kode Akses Tiket</th><td class="code">'
            . report_pdf_escape((string) ($report['access_code'] ?? ''))
            . '</td></tr>'
        : '';
    $modeLabel = $isAnonymous ? 'Anonim' : 'Teridentifikasi';

    if ($isAnonymous) {
        $identitySection = '<p>Identitas tidak dicantumkan untuk laporan anonim.</p>';
        $trackingSection = '<ol>
              <li>Buka <a href="' . report_pdf_escape($trackingUrl) . '">'
                . report_pdf_escape($trackingUrl) . '</a>.</li>
              <li>Pilih tab <strong>Anonim</strong>, lalu masukkan kode tiket dan kode akses di atas.</li>
              <li>Klik <strong>Lihat Status Laporan</strong> untuk memantau tindak lanjut Satgas.</li>
            </ol>
            <p class="notice">Jaga kerahasiaan kode tiket dan kode akses.</p>';
    } else {
        $identitySection = '<table class="details">
              <tr><th>Nama Pelapor</th><td>'
                . report_pdf_escape((string) ($report['reporter_name'] ?? '')) . '</td></tr>
              <tr><th>Email</th><td>'
                . report_pdf_escape((string) ($report['email'] ?? '')) . '</td></tr>
              <tr><th>NIM</th><td class="code">'
                . report_pdf_escape((string) ($report['identity_number'] ?? '')) . '</td></tr>
            </table>';
        $trackingSection = '<ol>
              <li>Buka <a href="' . report_pdf_escape($loginUrl) . '">'
                . report_pdf_escape($loginUrl) . '</a>.</li>
              <li>Masukkan email dan NIM pada bagian Identitas Pelapor. Untuk akun baru, NIM digunakan sebagai password awal.</li>
              <li>Klik <strong>Masuk</strong>. Anda akan diarahkan ke Dashboard Pelapor untuk memilih dan memantau laporan.</li>
            </ol>
            <p class="notice">Jika sudah memiliki akun, gunakan password akun yang berlaku. Jaga kerahasiaan PDF karena NIM tercetak.</p>';
    }

    $evidenceCount = isset($report['evidence_count']) && is_numeric($report['evidence_count'])
        ? max(0, (int) $report['evidence_count'])
        : 0;
    $evidenceLabel = $evidenceCount === 0
        ? 'Tidak ada lampiran'
        : $evidenceCount . ' file terlampir';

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
            <td class="brand"><div class="brand-name">RuangAman</div></td>
          </tr>
        </table>

        <h1>Bukti Pengiriman Laporan</h1>
        <h2>Data Penerimaan</h2>
        <table class="details">
          <tr><th>Kode Tiket</th><td class="code">' . $ticketCode . '</td></tr>
          ' . $accessCodeRow . '
          <tr><th>Mode Pelaporan</th><td>' . $modeLabel . '</td></tr>
          <tr><th>Waktu Pengiriman</th><td>' . report_pdf_escape((string) ($report['submitted_at'] ?? '')) . '</td></tr>
          <tr><th>Status</th><td>' . report_pdf_escape((string) ($report['status'] ?? 'Diterima')) . '</td></tr>
        </table>

        <h2>Identitas Pelapor</h2>
        ' . $identitySection . '

        <h2>Pelacakan Laporan</h2>
        ' . $trackingSection . '

        <h2>Informasi Kejadian</h2>
        <table class="details">
          <tr><th>Kategori</th><td>' . report_pdf_escape((string) ($report['category'] ?? '')) . '</td></tr>
          <tr><th>Tanggal Kejadian</th><td>' . report_pdf_escape((string) ($report['incident_date'] ?? '')) . '</td></tr>
          <tr><th>Lokasi</th><td>' . report_pdf_escape((string) ($report['location'] ?? '')) . '</td></tr>
          <tr><th>Tingkat Urgensi</th><td>' . report_pdf_escape((string) ($report['concern_level'] ?? '')) . '</td></tr>
          <tr><th>Kategori Pelaku</th><td>' . report_pdf_escape((string) ($report['perpetrator_category'] ?? '')) . '</td></tr>
          <tr><th>Kronologi</th><td>' . nl2br(report_pdf_escape((string) ($report['chronology'] ?? ''))) . '</td></tr>
          <tr><th>Informasi Pelaku</th><td>' . nl2br(report_pdf_escape((string) ($report['perpetrator_description'] ?? ''))) . '</td></tr>
          <tr><th>Lampiran</th><td>' . $evidenceLabel . '</td></tr>
        </table>

        <div class="footer">Bukti pengiriman ini bukan hasil verifikasi atau kesimpulan atas laporan.</div>
      </body>
    </html>';
}

function report_pdf_generate_bytes(string $html): string
{
    $options = new \Dompdf\Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', false);

    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->render();

    $pdfBytes = $dompdf->output();
    if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
        throw new RuntimeException('Dompdf tidak menghasilkan dokumen PDF yang valid.');
    }

    return $pdfBytes;
}
