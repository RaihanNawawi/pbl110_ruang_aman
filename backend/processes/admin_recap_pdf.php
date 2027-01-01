<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/dashboard_data.php';
require_once __DIR__ . '/../includes/report_tracking.php';

$projectRoot = dirname(__DIR__, 2);
$autoloadPath = $projectRoot . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    error_log('Composer autoloader is missing; cannot generate Admin recap PDF.');
    http_response_code(503);
    exit('Rekapitulasi kasus tidak dapat dibuat saat ini.');
}

require_once $autoloadPath;
require_once __DIR__ . '/../includes/report_pdf.php';

start_session();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Method Not Allowed');
}

$basePath = tracking_project_base_path();
require_role('Admin', $basePath . '/index.php?page=login-admin');
$user = get_authenticated_user();
if ($user === null) {
    http_response_code(403);
    exit('Akses rekapitulasi ditolak.');
}

$allowedPeriods = ['semua', 'bulan-ini', 'bulan-lalu', '3-bulan', 'tahun-ini'];
$requestedPeriod = isset($_GET['periode']) && is_string($_GET['periode'])
    ? $_GET['periode']
    : 'semua';
$selectedPeriod = in_array($requestedPeriod, $allowedPeriods, true) ? $requestedPeriod : 'semua';
$periodLabels = [
    'semua' => 'Semua Periode',
    'bulan-ini' => 'Bulan Ini',
    'bulan-lalu' => 'Bulan Lalu',
    '3-bulan' => '3 Bulan Terakhir',
    'tahun-ini' => 'Tahun Ini',
];
$requestedCategory = isset($_GET['kategori']) && is_string($_GET['kategori'])
    ? trim($_GET['kategori'])
    : '';
$selectedCategory = '';
$categoryLabel = 'Semua Kategori';

try {
    $pdo = getDBConnection();
    $profileStmt = $pdo->prepare(
        'SELECT u.name, r.role_name
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         WHERE u.id_user = :id_user
           AND u.account_status = :account_status
         LIMIT 1'
    );
    $profileStmt->execute([
        'id_user' => (int) $user['id_user'],
        'account_status' => 'active',
    ]);
    $profile = $profileStmt->fetch();
    if (!$profile || normalize_role((string) $profile['role_name']) !== 'admin') {
        unset($_SESSION['user']);
        header('Location: ' . $basePath . '/index.php?page=login-admin', true, 302);
        exit;
    }

    foreach (dashboard_fetch_categories($pdo) as $masterCategory) {
        if (strtolower(trim($masterCategory)) === strtolower($requestedCategory)) {
            $selectedCategory = $masterCategory;
            $categoryLabel = $masterCategory;
            break;
        }
    }

    $recap = dashboard_fetch_admin_recap($pdo, $selectedPeriod, $selectedCategory);
    $reports = dashboard_fetch_admin_recap_reports($pdo, $selectedPeriod, $selectedCategory);
} catch (RuntimeException | PDOException $exception) {
    error_log('Unable to load Admin recap for PDF: ' . $exception->getMessage());
    http_response_code(503);
    exit('Rekapitulasi kasus tidak dapat dibuat saat ini.');
}

$generatedAt = date('d-m-Y H:i');
$logoPath = $projectRoot . '/frontend/images/ruang_aman_logo.jpeg';

try {
    $html = report_pdf_render_admin_recap_html(
        $reports,
        $recap,
        $periodLabels[$selectedPeriod],
        $categoryLabel,
        $generatedAt,
        $logoPath
    );
    session_write_close();
    $pdfBytes = report_pdf_generate_bytes($html);
} catch (Throwable $exception) {
    error_log('Unable to render Admin recap PDF: ' . $exception->getMessage());
    http_response_code(500);
    exit('Rekapitulasi kasus gagal dibuat.');
}

$filename = 'Rekapitulasi_Kasus_Admin_' . date('Ymd_His') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
echo $pdfBytes;
exit;
