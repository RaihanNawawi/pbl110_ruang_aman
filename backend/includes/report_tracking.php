<?php

/**
 * Helper Pelacakan & Detail Laporan (Report Tracking & Evidence Access)
 * RuangAman — PHP Native Procedural & PDO
 *
 * Menyediakan query PDO dan pemeriksaan otorisasi bersama untuk:
 * - backend/processes/track_report.php (verifikasi kode tiket + kode akses)
 * - frontend/pages/detail-laporan.php (tampilan detail laporan & lampiran)
 * - backend/processes/evidence.php (pratinjau & unduh bukti secara aman)
 */

require_once __DIR__ . '/authorization.php';

/**
 * Menghitung base path proyek agar URL redirect/endpoint konsisten di XAMPP maupun PHP built-in server.
 */
function tracking_project_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');

    foreach (['/backend/processes/', '/frontend/pages/'] as $marker) {
        $position = strpos($scriptName, $marker);
        if ($position !== false) {
            return substr($scriptName, 0, $position);
        }
    }

    $directory = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    return $directory === '' || $directory === '/' ? '' : $directory;
}

/**
 * Melakukan redirect HTTP 302 ke route halaman pada index.php.
 */
function tracking_redirect_to(string $page): void
{
    $basePath = tracking_project_base_path();
    header('Location: ' . $basePath . '/index.php?page=' . urlencode($page), true, 302);
    exit;
}

/**
 * Memverifikasi kode tiket dan kode akses untuk laporan anonim.
 * Mengembalikan data ringkas laporan jika valid, atau null jika tidak cocok.
 *
 * @return array{id_report: int, ticket_code: string, report_mode: string}|null
 */
function tracking_verify_anonymous_access(
    PDO $pdo,
    string $ticketCode,
    string $accessCode
): ?array {
    $normalizedTicket = strtoupper(trim($ticketCode));
    $trimmedAccessCode = trim($accessCode);

    if ($normalizedTicket === '' || $trimmedAccessCode === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id_report, ticket_code, report_mode, access_code
         FROM reports
         WHERE ticket_code = :ticket_code
           AND report_mode = :report_mode
         LIMIT 1'
    );
    $stmt->execute([
        'ticket_code' => $normalizedTicket,
        'report_mode' => 'anonymous',
    ]);

    $report = $stmt->fetch();
    if ($report === false) {
        return null;
    }

    $storedHash = $report['access_code'] ?? null;
    if (!is_string($storedHash) || $storedHash === '') {
        return null;
    }

    if (!password_verify($trimmedAccessCode, $storedHash)) {
        return null;
    }

    return [
        'id_report' => (int) $report['id_report'],
        'ticket_code' => (string) $report['ticket_code'],
        'report_mode' => (string) $report['report_mode'],
    ];
}

/**
 * Mengambil ID laporan yang berhak diakses dari session saat ini (atau parameter ticket).
 *
 * Prioritas otorisasi:
 * 1. Jika parameter ?ticket=... diberikan:
 *    - Admin yang login boleh melihat laporan apa pun.
 *    - Satgas yang login hanya boleh melihat laporan dengan penugasan aktif miliknya.
 *    - Pelapor yang login boleh melihat jika laporan miliknya (id_user cocok).
 *    - Session pelacakan anonim / hasil submit baru boleh melihat jika ticket_code cocok.
 * 2. Jika tanpa parameter ?ticket:
 *    - Menggunakan $_SESSION['tracked_report']['id_report'] (hasil verifikasi lacak-laporan).
 *    - Atau $_SESSION['report_submission_result']['id_report'] (baru selesai mengirim laporan).
 */
function tracking_get_authorized_report_id(PDO $pdo, ?string $requestedTicket = null): ?int
{
    auth_ensure_session();

    $authUser = get_authenticated_user();
    $tracked = isset($_SESSION['tracked_report']) && is_array($_SESSION['tracked_report'])
        ? $_SESSION['tracked_report']
        : null;
    $submitted = isset($_SESSION['report_submission_result']) && is_array($_SESSION['report_submission_result'])
        ? $_SESSION['report_submission_result']
        : null;

    if ($requestedTicket !== null && trim($requestedTicket) !== '') {
        $normalizedTicket = strtoupper(trim($requestedTicket));
        $stmt = $pdo->prepare(
            'SELECT id_report, id_user, ticket_code
             FROM reports
             WHERE ticket_code = :ticket_code
             LIMIT 1'
        );
        $stmt->execute(['ticket_code' => $normalizedTicket]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $reportId = (int) $row['id_report'];

        if ($authUser !== null) {
            $role = normalize_role($authUser['role']);
            if ($role === 'admin') {
                return $reportId;
            }
            if ($role === 'satgas') {
                $assignmentStmt = $pdo->prepare(
                    'SELECT 1
                     FROM assignments
                     WHERE id_report = :id_report
                       AND id_assignee = :id_assignee
                       AND unassigned_at IS NULL
                     LIMIT 1'
                );
                $assignmentStmt->execute([
                    'id_report' => $reportId,
                    'id_assignee' => (int) $authUser['id_user'],
                ]);
                if ($assignmentStmt->fetchColumn() !== false) {
                    return $reportId;
                }
                return null;
            }
            if ($role === 'pelapor' && $row['id_user'] !== null && (int) $row['id_user'] === (int) $authUser['id_user']) {
                return $reportId;
            }
        }

        if ($tracked !== null && strcasecmp((string) ($tracked['ticket_code'] ?? ''), $normalizedTicket) === 0) {
            return $reportId;
        }

        if ($submitted !== null && strcasecmp((string) ($submitted['ticket_code'] ?? ''), $normalizedTicket) === 0) {
            return $reportId;
        }

        return null;
    }

    if ($tracked !== null && isset($tracked['id_report']) && (int) $tracked['id_report'] > 0) {
        return (int) $tracked['id_report'];
    }

    if ($submitted !== null && isset($submitted['id_report']) && (int) $submitted['id_report'] > 0) {
        return (int) $submitted['id_report'];
    }

    return null;
}

/**
 * Memeriksa apakah pengguna/session saat ini berhak mengakses laporan (dan bukti lampirannya).
 */
function tracking_can_access_report(PDO $pdo, int $reportId): bool
{
    if ($reportId <= 0) {
        return false;
    }

    auth_ensure_session();

    $authUser = get_authenticated_user();
    if ($authUser !== null) {
        $role = normalize_role($authUser['role']);
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'satgas') {
            $stmt = $pdo->prepare(
                'SELECT 1
                 FROM assignments
                 WHERE id_report = :id_report
                   AND id_assignee = :id_assignee
                   AND unassigned_at IS NULL
                 LIMIT 1'
            );
            $stmt->execute([
                'id_report' => $reportId,
                'id_assignee' => (int) $authUser['id_user'],
            ]);
            if ($stmt->fetchColumn() !== false) {
                return true;
            }
            return false;
        }

        if ($role === 'pelapor') {
            $stmt = $pdo->prepare('SELECT id_user FROM reports WHERE id_report = :id_report LIMIT 1');
            $stmt->execute(['id_report' => $reportId]);
            $ownerId = $stmt->fetchColumn();

            if ($ownerId !== false && $ownerId !== null && (int) $ownerId === (int) $authUser['id_user']) {
                return true;
            }
        }
    }

    $tracked = $_SESSION['tracked_report'] ?? null;
    if (is_array($tracked) && (int) ($tracked['id_report'] ?? 0) === $reportId) {
        return true;
    }

    $submitted = $_SESSION['report_submission_result'] ?? null;
    if (is_array($submitted) && (int) ($submitted['id_report'] ?? 0) === $reportId) {
        return true;
    }

    return false;
}

/**
 * Mengambil detail lengkap laporan beserta master status, daftar bukti, dan petugas Satgas aktif.
 *
 * @return array<string, mixed>|null
 */
function tracking_fetch_report_detail(PDO $pdo, int $reportId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT
            r.id_report,
            r.id_user,
            r.ticket_code,
            r.report_mode,
            r.incident_date,
            r.chronology,
            r.perpetrator_category,
            r.perpetrator_description,
            r.created_at,
            c.category_name,
            l.location_name,
            s.id_status,
            s.status_name,
            s.description AS status_description,
            cl.level_value,
            cl.level_name,
            cl.description AS concern_description,
            u.name AS reporter_name,
            u.email AS reporter_email,
            u.identity_number AS reporter_identity_number
         FROM reports r
         INNER JOIN categories c ON c.id_category = r.id_category
         INNER JOIN locations l ON l.id_location = r.id_location
         INNER JOIN status s ON s.id_status = r.id_status
         INNER JOIN concern_level cl ON cl.id_concern_level = r.id_concern_level
         LEFT JOIN users u ON u.id_user = r.id_user
         WHERE r.id_report = :id_report
         LIMIT 1'
    );
    $stmt->execute(['id_report' => $reportId]);
    $report = $stmt->fetch();

    if ($report === false) {
        return null;
    }

    $evidencesStmt = $pdo->prepare(
        'SELECT id_evidence, file_name, file_path, file_type, file_size, uploaded_at
         FROM evidences
         WHERE id_report = :id_report
         ORDER BY id_evidence ASC'
    );
    $evidencesStmt->execute(['id_report' => $reportId]);
    $evidences = $evidencesStmt->fetchAll();

    $statuses = $pdo->query(
        'SELECT id_status, status_name, description
         FROM status
         ORDER BY id_status ASC'
    )->fetchAll();

    $assigneeStmt = $pdo->prepare(
        'SELECT u.name AS assignee_name, a.assigned_at
         FROM assignments a
         INNER JOIN users u ON u.id_user = a.id_assignee
         WHERE a.id_report = :id_report
           AND a.unassigned_at IS NULL
         ORDER BY a.assigned_at DESC
         LIMIT 1'
    );
    $assigneeStmt->execute(['id_report' => $reportId]);
    $assignee = $assigneeStmt->fetch();

    $report['evidences'] = is_array($evidences) ? $evidences : [];
    $report['statuses'] = is_array($statuses) ? $statuses : [];
    $report['assignee'] = $assignee !== false ? $assignee : null;

    return $report;
}

/**
 * Memformat ukuran file dalam byte ke satuan B / KB / MB.
 */
function tracking_format_file_size(?int $bytes): string
{
    if ($bytes === null || $bytes < 0) {
        return '-';
    }

    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 2, ',', '.') . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }

    return $bytes . ' B';
}

/**
 * Memformat tanggal YYYY-MM-DD (atau datetime) ke format bahasa Indonesia.
 */
function tracking_format_indonesian_date(?string $dateString, bool $withTime = false): string
{
    if ($dateString === null || trim($dateString) === '') {
        return '-';
    }

    $timestamp = strtotime($dateString);
    if ($timestamp === false) {
        return $dateString;
    }

    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $day = (int) date('j', $timestamp);
    $month = $months[(int) date('n', $timestamp)] ?? date('m', $timestamp);
    $year = date('Y', $timestamp);

    if ($withTime) {
        return sprintf('%d %s %s, %s WIB', $day, $month, $year, date('H:i', $timestamp));
    }

    return sprintf('%d %s %s', $day, $month, $year);
}
