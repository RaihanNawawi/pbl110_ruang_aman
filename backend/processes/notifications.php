<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

start_session();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('405 Method Not Allowed');
}

$basePath = tracking_project_base_path();
require_login($basePath . '/index.php?page=login');
csrf_require_valid_request();

$user = get_authenticated_user();
$role = normalize_role($user['role']);
$userId = (int) $user['id_user'];
$action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : '';

if (!in_array($role, ['admin', 'satgas', 'pelapor'], true)) {
    render_forbidden('Role akun Anda tidak memiliki izin untuk mengakses notifikasi.');
}

try {
    $pdo = getDBConnection();

    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = CURRENT_TIMESTAMP
             WHERE id_user = :id_user
               AND is_read = 0'
        );
        $stmt->execute(['id_user' => $userId]);
        header('Location: ' . $basePath . '/index.php?page=dashboard-' . $role, true, 303);
        exit;
    }

    if ($action !== 'mark_read') {
        http_response_code(400);
        exit('400 Bad Request: Aksi notifikasi tidak valid.');
    }

    $rawNotificationId = $_POST['id_notification'] ?? null;
    if (
        !is_string($rawNotificationId)
        || !ctype_digit($rawNotificationId)
        || (int) $rawNotificationId < 1
    ) {
        http_response_code(400);
        exit('400 Bad Request: ID notifikasi tidak valid.');
    }

    $notificationStmt = $pdo->prepare(
        'SELECT n.id_report, n.type, r.ticket_code
         FROM notifications n
         LEFT JOIN reports r ON r.id_report = n.id_report
         WHERE n.id_notification = :id_notification
           AND n.id_user = :id_user
         LIMIT 1'
    );
    $notificationStmt->execute([
        'id_notification' => (int) $rawNotificationId,
        'id_user' => $userId,
    ]);
    $notification = $notificationStmt->fetch();

    if ($notification === false) {
        http_response_code(404);
        exit('404 Not Found');
    }

    $markReadStmt = $pdo->prepare(
        'UPDATE notifications
         SET is_read = 1, read_at = CURRENT_TIMESTAMP
         WHERE id_notification = :id_notification
           AND id_user = :id_user
           AND is_read = 0'
    );
    $markReadStmt->execute([
        'id_notification' => (int) $rawNotificationId,
        'id_user' => $userId,
    ]);

    $page = $role === 'admin' ? 'detail-laporan-admin' : 'detail-laporan';
    $ticket = is_string($notification['ticket_code'] ?? null)
        ? trim($notification['ticket_code'])
        : '';
    if ($ticket === '') {
        header('Location: ' . $basePath . '/index.php?page=dashboard-' . $role, true, 303);
        exit;
    }

    $url = $basePath . '/index.php?page=' . $page . '&ticket=' . rawurlencode($ticket);
    if ((string) $notification['type'] === 'new_message' && $role !== 'admin') {
        $url .= '&tab=percakapan';
    }
    header('Location: ' . $url, true, 303);
    exit;
} catch (RuntimeException $exception) {
    error_log('Notification action failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Notifikasi gagal diperbarui. Silakan coba kembali.');
}
