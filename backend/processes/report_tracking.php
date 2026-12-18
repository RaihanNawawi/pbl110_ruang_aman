<?php

require_once __DIR__ . '/../includes/database.php';

/**
 * Verify and retrieve a report for the public tracking page.
 *
 * @return array{report: array<string, mixed>, histories: array<int, array<string, mixed>>}|null
 */
function report_tracking_lookup(string $ticketCode, ?string $accessCode = null, ?string $email = null): ?array
{
    $pdo = getDBConnection();

    $stmt = $pdo->prepare(
        'SELECT r.*, c.category_name, l.location_name,
                u.email AS reporter_email, u.identity_number AS reporter_identity_number,
                u.academic_role AS reporter_academic_role, u.name AS reporter_name
         FROM reports r
         JOIN categories c ON c.id_category = r.id_category
         JOIN locations l ON l.id_location = r.id_location
         LEFT JOIN users u ON u.id_user = r.id_user
         WHERE r.ticket_code = :ticket_code
         LIMIT 1'
    );
    $stmt->execute(['ticket_code' => $ticketCode]);
    $report = $stmt->fetch();

    if (!is_array($report)) {
        return null;
    }

    if ($report['report_mode'] === 'anonymous') {
        $hash = $report['access_code'];
        if (!is_string($accessCode) || $accessCode === '' || !is_string($hash) || $hash === ''
            || !password_verify($accessCode, $hash)) {
            return null;
        }
    } elseif ($report['report_mode'] === 'identified') {
        $reporterEmail = $report['reporter_email'];
        if (!is_string($email) || $email === '' || !is_string($reporterEmail)
            || !hash_equals(strtolower($reporterEmail), strtolower(trim($email)))) {
            return null;
        }
    } else {
        return null;
    }

    $historyStmt = $pdo->prepare(
        'SELECT id_history, status, changed_at, notes
         FROM status_histories
         WHERE id_report = :id_report
         ORDER BY changed_at ASC, id_history ASC'
    );
    $historyStmt->execute(['id_report' => (int) $report['id_report']]);
    $histories = $historyStmt->fetchAll();

    $evidenceStmt = $pdo->prepare(
        'SELECT id_evidence, file_name, file_path, file_type, file_size, uploaded_at
         FROM evidences
         WHERE id_report = :id_report
         ORDER BY uploaded_at ASC, id_evidence ASC'
    );
    $evidenceStmt->execute(['id_report' => (int) $report['id_report']]);
    $evidences = $evidenceStmt->fetchAll();

    return [
        'report' => $report,
        'histories' => is_array($histories) ? $histories : [],
        'evidences' => is_array($evidences) ? $evidences : [],
    ];
}
