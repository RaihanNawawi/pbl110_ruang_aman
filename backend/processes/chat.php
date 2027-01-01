<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';
require_once __DIR__ . '/../includes/notifications.php';

start_session();

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
$wantsJson = is_string($acceptHeader) && strpos($acceptHeader, 'application/json') !== false;
$respondJson = static function (int $statusCode, array $payload): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

$user = get_authenticated_user();
$role = $user === null ? '' : normalize_role($user['role']);
if (!in_array($role, ['', 'pelapor', 'satgas'], true)) {
    if ($wantsJson) {
        $respondJson(403, ['error' => 'Anda tidak memiliki izin untuk mengakses percakapan ini.']);
    }
    render_forbidden('Anda tidak memiliki izin untuk mengakses percakapan ini.');
}

if ($requestMethod === 'GET') {
    $ticket = is_string($_GET['ticket'] ?? null) ? trim($_GET['ticket']) : '';
    if ($ticket === '') {
        $respondJson(400, ['error' => 'Permintaan percakapan tidak valid.']);
    }

    try {
        $pdo = getDBConnection();
        $reportId = tracking_get_authorized_report_id($pdo, $ticket);
        if ($reportId === null || !tracking_can_access_report($pdo, $reportId)) {
            $respondJson(403, ['error' => 'Anda tidak memiliki izin untuk mengakses percakapan ini.']);
        }

        $messagesStmt = $pdo->prepare(
            'SELECT id_message, id_sender, sender_role, message, sent_at
             FROM messages
             WHERE id_report = :id_report
               AND message IS NOT NULL
               AND message <> \'\'
             ORDER BY id_message ASC'
        );
        $messagesStmt->execute(['id_report' => $reportId]);
        $messages = $messagesStmt->fetchAll();

        $senderRole = $role === 'satgas' ? 'satgas' : 'pelapor';
        $unreadStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM messages
             WHERE id_report = :id_report
               AND sender_role <> :sender_role
               AND read_at IS NULL
               AND message IS NOT NULL
               AND message <> \'\''
        );
        $unreadStmt->execute([
            'id_report' => $reportId,
            'sender_role' => $senderRole,
        ]);

        $senderId = $user === null ? null : (int) $user['id_user'];
        foreach ($messages as &$messageRow) {
            $messageRow['is_own'] = (string) $messageRow['sender_role'] === $senderRole
                && ($senderId === null
                    ? $messageRow['id_sender'] === null
                    : (int) $messageRow['id_sender'] === $senderId);
        }
        unset($messageRow);

        $respondJson(200, [
            'messages' => $messages,
            'unread_count' => (int) $unreadStmt->fetchColumn(),
        ]);
    } catch (RuntimeException $exception) {
        error_log('Chat message fetch failed: ' . $exception->getMessage());
        $respondJson(500, ['error' => 'Pesan gagal dimuat.']);
    }
}

if ($requestMethod !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('405 Method Not Allowed');
}

if (!csrf_verify_request()) {
    if ($wantsJson) {
        $respondJson(403, ['error' => 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.']);
    }
    csrf_require_valid_request();
}

$ticket = is_string($_POST['ticket'] ?? null) ? trim($_POST['ticket']) : '';
$message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
$action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : 'send';
if ($ticket === '') {
    if ($wantsJson) {
        $respondJson(400, ['error' => 'Kode tiket tidak valid.']);
    }
    http_response_code(400);
    exit('400 Bad Request');
}

$redirectToConversation = static function () use ($ticket): void {
    $url = tracking_project_base_path()
        . '/index.php?page=detail-laporan&ticket='
        . rawurlencode($ticket)
        . '&tab=percakapan';
    header('Location: ' . $url, true, 303);
    exit;
};

try {
    $pdo = getDBConnection();
    $reportId = tracking_get_authorized_report_id($pdo, $ticket);

    if ($reportId === null || !tracking_can_access_report($pdo, $reportId)) {
        if ($wantsJson) {
            $respondJson(403, ['error' => 'Anda tidak memiliki izin untuk mengirim pesan pada laporan ini.']);
        }
        render_forbidden('Anda tidak memiliki izin untuk mengirim pesan pada laporan ini.');
    }

    $senderRole = $role === 'satgas' ? 'satgas' : 'pelapor';
    if ($action === 'mark_read') {
        $markReadStmt = $pdo->prepare(
            'UPDATE messages
             SET read_at = CURRENT_TIMESTAMP
             WHERE id_report = :id_report
               AND sender_role <> :sender_role
               AND read_at IS NULL'
        );
        $markReadStmt->execute([
            'id_report' => $reportId,
            'sender_role' => $senderRole,
        ]);
        if ($wantsJson) {
            $respondJson(200, ['success' => true]);
        }
        $redirectToConversation();
    }

    if ($action === 'edit' || $action === 'delete') {
        $rawMessageId = $_POST['message_id'] ?? null;
        if (!is_string($rawMessageId) || !ctype_digit($rawMessageId) || (int) $rawMessageId <= 0) {
            if ($wantsJson) {
                $respondJson(422, ['error' => 'Pesan yang dipilih tidak valid.']);
            }
            http_response_code(400);
            exit('400 Bad Request');
        }

        $senderId = $user === null ? null : (int) $user['id_user'];
        $ownerCondition = $senderId === null ? 'id_sender IS NULL' : 'id_sender = :id_sender';
        $ownerParams = [
            'id_message' => (int) $rawMessageId,
            'id_report' => $reportId,
            'sender_role' => $senderRole,
        ];
        if ($senderId !== null) {
            $ownerParams['id_sender'] = $senderId;
        }

        $ownedMessageStmt = $pdo->prepare(
            'SELECT id_message, id_sender, sender_role, message, sent_at
             FROM messages
             WHERE id_message = :id_message
               AND id_report = :id_report
               AND sender_role = :sender_role
               AND ' . $ownerCondition . '
               AND message IS NOT NULL
               AND message <> \'\'
             LIMIT 1'
        );
        $ownedMessageStmt->execute($ownerParams);
        $ownedMessage = $ownedMessageStmt->fetch();
        if ($ownedMessage === false) {
            if ($wantsJson) {
                $respondJson(404, ['error' => 'Pesan tidak ditemukan atau bukan milik Anda.']);
            }
            http_response_code(404);
            exit('404 Not Found');
        }

        if ($action === 'delete') {
            $deleteStmt = $pdo->prepare(
                'DELETE FROM messages
                 WHERE id_message = :id_message
                   AND id_report = :id_report
                   AND sender_role = :sender_role
                   AND ' . $ownerCondition
            );
            $deleteStmt->execute($ownerParams);
            if ($wantsJson) {
                $respondJson(200, ['deleted_id' => (int) $rawMessageId]);
            }
            $redirectToConversation();
        }

        $updatedMessage = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
        $updatedLength = preg_match_all('/./us', $updatedMessage, $updatedCharacters);
        if (
            $updatedMessage === ''
            || $updatedLength === false
            || $updatedLength > 2000
            || strlen($updatedMessage) > 8000
        ) {
            if ($wantsJson) {
                $respondJson(422, ['error' => 'Pesan wajib diisi dan maksimal 2.000 karakter.']);
            }
            $_SESSION['chat_error'] = 'Pesan wajib diisi dan maksimal 2.000 karakter.';
            $redirectToConversation();
        }

        $updateParams = $ownerParams;
        $updateParams['message'] = $updatedMessage;
        $updateStmt = $pdo->prepare(
            'UPDATE messages
             SET message = :message
             WHERE id_message = :id_message
               AND id_report = :id_report
               AND sender_role = :sender_role
               AND ' . $ownerCondition
        );
        $updateStmt->execute($updateParams);
        $ownedMessage['message'] = $updatedMessage;
        if ($wantsJson) {
            $ownedMessage['is_own'] = true;
            $respondJson(200, ['message' => $ownedMessage]);
        }
        $redirectToConversation();
    }

    if ($action !== 'send') {
        if ($wantsJson) {
            $respondJson(400, ['error' => 'Aksi percakapan tidak valid.']);
        }
        http_response_code(400);
        exit('400 Bad Request');
    }

    $messageLength = preg_match_all('/./us', $message, $messageCharacters);
    if (
        $message === ''
        || $messageLength === false
        || $messageLength > 2000
        || strlen($message) > 8000
    ) {
        if ($wantsJson) {
            $respondJson(422, ['error' => 'Pesan wajib diisi dan maksimal 2.000 karakter.']);
        }
        $_SESSION['chat_error'] = 'Pesan wajib diisi dan maksimal 2.000 karakter.';
        $redirectToConversation();
    }

    $senderId = $user === null ? null : (int) $user['id_user'];
    $pdo->beginTransaction();
    $insertMessage = $pdo->prepare(
        'INSERT INTO messages (id_report, id_sender, sender_role, message)
         VALUES (:id_report, :id_sender, :sender_role, :message)'
    );
    $insertMessage->execute([
        'id_report' => $reportId,
        'id_sender' => $senderId,
        'sender_role' => $senderRole,
        'message' => $message,
    ]);
    $messageId = (int) $pdo->lastInsertId();

    if ($senderRole === 'pelapor') {
        notification_create_for_assignees(
            $pdo,
            $reportId,
            'new_message',
            'Pesan baru pada laporan',
            'Ada pesan baru pada laporan ' . $ticket . '.'
        );
    } else {
        notification_create_for_reporter(
            $pdo,
            $reportId,
            'new_message',
            'Pesan baru dari Satgas',
            'Satgas mengirim pesan baru pada laporan ' . $ticket . '.'
        );
    }

    $savedMessageStmt = $pdo->prepare(
        'SELECT id_message, id_sender, sender_role, message, sent_at
         FROM messages
         WHERE id_message = :id_message AND id_report = :id_report
         LIMIT 1'
    );
    $savedMessageStmt->execute([
        'id_message' => $messageId,
        'id_report' => $reportId,
    ]);
    $savedMessage = $savedMessageStmt->fetch();
    if ($savedMessage === false) {
        throw new RuntimeException('Pesan yang disimpan tidak dapat dimuat.');
    }
    $pdo->commit();

    if ($wantsJson) {
        $savedMessage['is_own'] = true;
        $respondJson(201, ['message' => $savedMessage]);
    }
    $redirectToConversation();
} catch (RuntimeException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Chat message action failed: ' . $exception->getMessage());
    $failureMessage = $action === 'edit'
        ? 'Pesan gagal diedit. Silakan coba kembali.'
        : ($action === 'delete'
            ? 'Pesan gagal dihapus. Silakan coba kembali.'
            : ($action === 'mark_read'
                ? 'Status pesan gagal diperbarui.'
                : 'Pesan gagal dikirim. Silakan coba kembali.'));
    if ($wantsJson) {
        $respondJson(500, ['error' => $failureMessage]);
    }
    $_SESSION['chat_error'] = $failureMessage;
    $redirectToConversation();
}
