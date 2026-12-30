<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/report_tracking.php';

$projectRoot = dirname(__DIR__, 2);
$autoloadPath = $projectRoot . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    error_log('Composer autoloader is missing; cannot generate report PDF.');
    http_response_code(503);
    exit('Bukti laporan tidak dapat dibuat saat ini.');
}

require_once $autoloadPath;
require_once __DIR__ . '/../includes/report_pdf.php';

start_session();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Method Not Allowed');
}

$submission = is_array($_SESSION['report_submission_result'] ?? null)
    ? $_SESSION['report_submission_result']
    : null;
$reportId = (int) ($submission['id_report'] ?? 0);
$ticketCode = is_string($submission['ticket_code'] ?? null)
    ? $submission['ticket_code']
    : '';
$reportMode = is_string($submission['report_mode'] ?? null)
    ? $submission['report_mode']
    : '';

if (
    $reportId <= 0
    || $ticketCode === ''
    || !in_array($reportMode, ['anonymous', 'identified'], true)
) {
    http_response_code(403);
    exit('Akses bukti laporan tidak tersedia.');
}

if (
    $reportMode === 'anonymous'
    && (!is_string($submission['access_code'] ?? null) || $submission['access_code'] === '')
) {
    http_response_code(403);
    exit('Kode akses bukti laporan tidak tersedia.');
}

if (
    $reportMode === 'identified'
    && (
        !is_string($submission['reporter_name'] ?? null)
        || !is_string($submission['email'] ?? null)
        || !is_string($submission['identity_number'] ?? null)
    )
) {
    http_response_code(403);
    exit('Data identitas laporan tidak tersedia.');
}

try {
    $pdo = getDBConnection();
    $authorizedReportId = tracking_get_authorized_report_id($pdo, $ticketCode);
    if (
        $authorizedReportId !== $reportId
        || !tracking_can_access_report($pdo, $reportId)
    ) {
        http_response_code(403);
        exit('Akses bukti laporan ditolak.');
    }

    $report = tracking_fetch_report_detail($pdo, $reportId);
} catch (RuntimeException | PDOException $exception) {
    error_log('Unable to load report for PDF: ' . $exception->getMessage());
    http_response_code(503);
    exit('Bukti laporan tidak dapat dibuat saat ini.');
}

if (
    $report === null
    || (string) $report['ticket_code'] !== $ticketCode
    || (string) $report['report_mode'] !== $reportMode
) {
    http_response_code(404);
    exit('Data laporan tidak ditemukan.');
}

$submittedUserId = $submission['id_user'] ?? null;
$storedUserId = $report['id_user'] ?? null;
if (
    ($reportMode === 'anonymous' && $storedUserId !== null)
    || (
        $reportMode === 'identified'
        && ($submittedUserId === null || (int) $storedUserId !== (int) $submittedUserId)
    )
) {
    http_response_code(403);
    exit('Akses bukti laporan ditolak.');
}

$basePath = tracking_project_base_path();
$trackingUrl = $basePath . '/index.php?page=lacak-laporan';
$loginUrl = $basePath . '/index.php?page=login';
$logoPath = $projectRoot . '/frontend/images/ruang_aman_logo.jpeg';

$pdfData = [
    'report_mode' => $reportMode,
    'ticket_code' => $ticketCode,
    'access_code' => $submission['access_code'] ?? '',
    'submitted_at' => tracking_format_indonesian_date(
        is_string($report['created_at'] ?? null) ? $report['created_at'] : null,
        true
    ),
    'status' => (string) ($report['status_name'] ?? 'Diterima'),
    'reporter_name' => $submission['reporter_name'] ?? '',
    'email' => $submission['email'] ?? '',
    'identity_number' => $submission['identity_number'] ?? '',
    'category' => (string) ($report['category_name'] ?? ''),
    'incident_date' => tracking_format_indonesian_date(
        is_string($report['incident_date'] ?? null) ? $report['incident_date'] : null
    ),
    'location' => (string) ($report['location_name'] ?? ''),
    'concern_level' => (string) ($report['level_name'] ?? ''),
    'perpetrator_category' => (string) ($report['perpetrator_category'] ?? ''),
    'chronology' => (string) ($report['chronology'] ?? ''),
    'perpetrator_description' => (string) ($report['perpetrator_description'] ?? ''),
    'evidence_count' => is_array($report['evidences'] ?? null)
        ? count($report['evidences'])
        : 0,
];

try {
    $html = report_pdf_render_html($pdfData, $logoPath, $trackingUrl, $loginUrl);
    session_write_close();
    $pdfBytes = report_pdf_generate_bytes($html);
} catch (Throwable $exception) {
    error_log('Unable to render report PDF: ' . $exception->getMessage());
    http_response_code(500);
    exit('Bukti laporan gagal dibuat.');
}

$filename = $reportMode === 'anonymous'
    ? 'Bukti_Laporan_RuangAman_Anonim.pdf'
    : 'Bukti_Laporan_RuangAman_Teridentifikasi.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
echo $pdfBytes;
exit;
