<?php

/**
 * Menyimpan notifikasi untuk satu pengguna.
 */
function notification_create(
    PDO $pdo,
    int $userId,
    ?int $reportId,
    string $type,
    string $title,
    string $message
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (id_user, id_report, type, title, message)
         VALUES (:id_user, :id_report, :type, :title, :message)'
    );
    $stmt->execute([
        'id_user' => $userId,
        'id_report' => $reportId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
    ]);
}

/**
 * Mengirim notifikasi kepada seluruh pengguna aktif dengan role tertentu.
 */
function notification_create_for_role(
    PDO $pdo,
    string $role,
    ?int $reportId,
    string $type,
    string $title,
    string $message
): void {
    $stmt = $pdo->prepare(
        'SELECT u.id_user
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         WHERE LOWER(r.role_name) = :role
           AND u.account_status = \'active\''
    );
    $stmt->execute(['role' => strtolower($role)]);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $userId) {
        notification_create($pdo, (int) $userId, $reportId, $type, $title, $message);
    }
}

/**
 * Mengirim notifikasi kepada pelapor yang memiliki akun.
 */
function notification_create_for_reporter(
    PDO $pdo,
    int $reportId,
    string $type,
    string $title,
    string $message
): void {
    $stmt = $pdo->prepare(
        'SELECT id_user FROM reports WHERE id_report = :id_report LIMIT 1'
    );
    $stmt->execute(['id_report' => $reportId]);
    $userId = $stmt->fetchColumn();

    if ($userId !== false && $userId !== null) {
        notification_create($pdo, (int) $userId, $reportId, $type, $title, $message);
    }
}

/**
 * Mengirim notifikasi kepada Satgas yang sedang ditugaskan pada laporan.
 */
function notification_create_for_assignees(
    PDO $pdo,
    int $reportId,
    string $type,
    string $title,
    string $message
): void {
    $stmt = $pdo->prepare(
        'SELECT DISTINCT u.id_user
         FROM assignments a
         INNER JOIN users u ON u.id_user = a.id_assignee
         INNER JOIN roles r ON r.id_role = u.id_role
         WHERE a.id_report = :id_report
           AND a.unassigned_at IS NULL
           AND LOWER(r.role_name) = \'satgas\'
           AND u.account_status = \'active\''
    );
    $stmt->execute(['id_report' => $reportId]);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $userId) {
        notification_create($pdo, (int) $userId, $reportId, $type, $title, $message);
    }
}

/**
 * Mengambil notifikasi terbaru dan jumlah notifikasi yang belum dibaca.
 *
 * @return array{notifications: array<int, array<string, mixed>>, unread_count: int}
 */
function notification_fetch_for_user(PDO $pdo, int $userId): array
{
    $unreadStmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM notifications
         WHERE id_user = :id_user
           AND is_read = 0'
    );
    $unreadStmt->execute(['id_user' => $userId]);

    $notificationsStmt = $pdo->prepare(
        'SELECT
            n.id_notification,
            n.id_report,
            n.type,
            n.title,
            n.message,
            n.is_read,
            n.created_at,
            r.ticket_code
         FROM notifications n
         LEFT JOIN reports r ON r.id_report = n.id_report
         WHERE n.id_user = :id_user
         ORDER BY n.created_at DESC, n.id_notification DESC
         LIMIT 20'
    );
    $notificationsStmt->execute(['id_user' => $userId]);
    $rows = $notificationsStmt->fetchAll();

    foreach ($rows as &$row) {
        $row['id_notification'] = (int) $row['id_notification'];
        $row['is_read'] = (bool) $row['is_read'];
        $row['id_report'] = $row['id_report'] === null ? null : (int) $row['id_report'];
    }
    unset($row);

    return [
        'notifications' => $rows,
        'unread_count' => (int) $unreadStmt->fetchColumn(),
    ];
}
