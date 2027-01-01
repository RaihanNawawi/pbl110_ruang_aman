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

/**
 * @param array<int, array<string, mixed>> $reports
 * @param array<string, mixed> $summary
 */
function report_pdf_render_admin_recap_html(
    array $reports,
    array $summary,
    string $periodLabel,
    string $categoryLabel,
    string $generatedAt,
    string $logoPath
): string {
    $logoContents = file_get_contents($logoPath);
    if ($logoContents === false) {
        throw new RuntimeException('Logo RuangAman tidak dapat dibaca untuk PDF.');
    }

    $logoDataUri = 'data:image/jpeg;base64,' . base64_encode($logoContents);
    $statusRows = '';
    foreach (($summary['status_distribution'] ?? []) as $item) {
        $statusRows .= '<tr>
          <td>' . report_pdf_escape((string) ($item['label'] ?? '')) . '</td>
          <td class="number">' . (int) ($item['count'] ?? 0) . '</td>
          <td class="number">' . report_pdf_escape((string) ($item['percent'] ?? 0)) . '%</td>
        </tr>';
    }
    if ($statusRows === '') {
        $statusRows = '<tr><td colspan="3" class="empty">Tidak ada data status.</td></tr>';
    }

    $categoryRows = '';
    foreach (($summary['category_distribution'] ?? []) as $item) {
        $categoryRows .= '<tr>
          <td>' . report_pdf_escape((string) ($item['label'] ?? '')) . '</td>
          <td class="number">' . (int) ($item['count'] ?? 0) . '</td>
          <td class="number">' . report_pdf_escape((string) ($item['percent'] ?? 0)) . '%</td>
        </tr>';
    }
    if ($categoryRows === '') {
        $categoryRows = '<tr><td colspan="3" class="empty">Tidak ada data kategori.</td></tr>';
    }

    $trendRows = '';
    foreach (($summary['monthly_trend'] ?? []) as $item) {
        $trendRows .= '<tr>
          <td>' . report_pdf_escape((string) ($item['label'] ?? '')) . '</td>
          <td class="number">' . (int) ($item['count'] ?? 0) . '</td>
        </tr>';
    }
    if ($trendRows === '') {
        $trendRows = '<tr><td colspan="2" class="empty">Tidak ada data tren.</td></tr>';
    }

    $satgasRows = '';
    foreach (($summary['satgas_distribution'] ?? []) as $item) {
        $satgasRows .= '<tr>
          <td>' . report_pdf_escape((string) ($item['name'] ?? '')) . '</td>
          <td class="number">' . (int) ($item['total_assigned'] ?? 0) . '</td>
          <td class="number">' . (int) ($item['active_cases'] ?? 0) . '</td>
          <td class="number">' . (int) ($item['completed_cases'] ?? 0) . '</td>
          <td class="number">' . (int) ($item['completion_percent'] ?? 0) . '%</td>
        </tr>';
    }
    if ($satgasRows === '') {
        $satgasRows = '<tr><td colspan="5" class="empty">Belum ada data penugasan Satgas.</td></tr>';
    }

    $reportRows = '';
    foreach ($reports as $report) {
        $createdAt = (string) ($report['created_at'] ?? '');
        $createdTimestamp = $createdAt !== '' ? strtotime($createdAt) : false;
        $formattedCreatedAt = $createdTimestamp === false ? '-' : date('d-m-Y H:i', $createdTimestamp);
        $urgencyValue = trim((string) ($report['urgency'] ?? ''));
        $urgencyLabel = $urgencyValue !== '' ? $urgencyValue . ' / 5' : '-';
        $reportRows .= '<tr>
          <td class="code">' . report_pdf_escape((string) ($report['ticket'] ?? '')) . '</td>
          <td>' . report_pdf_escape((string) ($report['category'] ?? '')) . '</td>
          <td>' . report_pdf_escape((string) ($report['status'] ?? '')) . '</td>
          <td>' . report_pdf_escape($urgencyLabel) . '</td>
          <td>' . report_pdf_escape($formattedCreatedAt) . '</td>
        </tr>';
    }
    if ($reportRows === '') {
        $reportRows = '<tr><td colspan="5" class="empty">Tidak ada laporan pada filter yang dipilih.</td></tr>';
    }

    return '<!doctype html>
    <html lang="id">
      <head>
        <meta charset="UTF-8">
        <style>
          @page { margin: 28px 34px; }
          body { font-family: "DejaVu Sans", sans-serif; color: #172033; font-size: 9px; line-height: 1.45; }
          .header { width: 100%; border-bottom: 1px solid #1769aa; padding-bottom: 7px; }
          .logo-cell { width: 45px; }
          .logo { width: 38px; height: 40px; vertical-align: middle; }
          .brand { vertical-align: middle; padding-left: 7px; }
          .brand-name { color: #145da0; font-size: 16px; font-weight: bold; }
          h1 { font-size: 15px; margin: 14px 0 3px; color: #172033; }
          h2 { font-size: 11px; margin: 14px 0 5px; color: #145da0; }
          .subtitle { color: #536176; margin: 0 0 10px; }
          .metadata, .summary, .details { width: 100%; border-collapse: collapse; }
          .metadata td { padding: 2px 0; }
          .summary { margin: 10px 0; }
          .summary td { width: 20%; border: 1px solid #d5deea; background: #f8fafc; padding: 7px; vertical-align: top; }
          .summary-label { color: #536176; font-size: 8px; }
          .summary-value { color: #172033; font-size: 13px; font-weight: bold; margin-top: 2px; }
          .details th, .details td { text-align: left; vertical-align: top; border: 1px solid #d5deea; padding: 5px; }
          .details th { background: #f1f5f9; color: #334155; }
          .details thead { display: table-header-group; }
          .details tr { page-break-inside: avoid; }
          .number { text-align: right !important; }
          .code { font-family: "DejaVu Sans Mono", monospace; font-weight: bold; color: #145da0; }
          .empty { color: #536176; text-align: center !important; padding: 10px !important; }
          .notice { margin-top: 12px; color: #536176; font-size: 8px; }
        </style>
      </head>
      <body>
        <table class="header">
          <tr>
            <td class="logo-cell"><img class="logo" src="' . $logoDataUri . '" alt="Logo RuangAman"></td>
            <td class="brand"><div class="brand-name">RuangAman</div></td>
          </tr>
        </table>
        <h1>Rekapitulasi Kasus</h1>
        <table class="metadata">
          <tr><td><strong>Waktu unduh:</strong> ' . report_pdf_escape($generatedAt) . '</td></tr>
        </table>
        <table class="summary">
          <tr>
            <td><div class="summary-label">Total laporan</div><div class="summary-value">' . (int) ($summary['total'] ?? 0) . '</div></td>
            <td><div class="summary-label">Diterima</div><div class="summary-value">' . (int) ($summary['diterima'] ?? 0) . '</div></td>
            <td><div class="summary-label">Diverifikasi</div><div class="summary-value">' . (int) ($summary['diverifikasi'] ?? 0) . '</div></td>
            <td><div class="summary-label">Diproses</div><div class="summary-value">' . (int) ($summary['diproses'] ?? 0) . '</div></td>
            <td><div class="summary-label">Selesai</div><div class="summary-value">' . (int) ($summary['selesai'] ?? 0) . '</div></td>
          </tr>
        </table>
        <h2>Distribusi Status</h2>
        <table class="details">
          <thead><tr><th>Status</th><th>Jumlah</th><th>Persentase</th></tr></thead>
          <tbody>' . $statusRows . '</tbody>
        </table>
        <h2>Distribusi Kategori</h2>
        <table class="details">
          <thead><tr><th>Kategori</th><th>Jumlah</th><th>Persentase</th></tr></thead>
          <tbody>' . $categoryRows . '</tbody>
        </table>
        <h2>Tren Laporan Bulanan (6 bulan terakhir)</h2>
        <table class="details">
          <thead><tr><th>Bulan</th><th>Jumlah laporan</th></tr></thead>
          <tbody>' . $trendRows . '</tbody>
        </table>
        <h2>Distribusi Penugasan Satgas Saat Ini</h2>
        <p class="subtitle">Bagian ini merangkum penugasan aktif dan tidak mengikuti filter periode/kategori di atas.</p>
        <table class="details">
          <thead><tr><th>Satgas</th><th>Total tugas</th><th>Dalam penanganan</th><th>Selesai</th><th>Tingkat penyelesaian</th></tr></thead>
          <tbody>' . $satgasRows . '</tbody>
        </table>
        <h2>Rincian Laporan</h2>
        <table class="details">
          <thead><tr><th>Kode tiket</th><th>Kategori</th><th>Status</th><th>Urgensi</th><th>Waktu laporan</th></tr></thead>
          <tbody>' . $reportRows . '</tbody>
        </table>
        <p class="notice">Dokumen ini berisi informasi laporan yang bersifat rahasia. Simpan dan bagikan hanya kepada pihak yang berwenang.</p>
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
