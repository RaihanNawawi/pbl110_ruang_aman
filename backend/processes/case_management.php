<?php

/**
 * Handler Pengelolaan & Verifikasi Kasus (Admin & Satgas)
 * RuangAman — PHP Native Procedural & PDO
 *
 * Mendukung 2 aksi HTTP POST dengan proteksi CSRF dan RBAC:
 * - admin_update_case  : Admin mengelola penugasan, checklist, status, dan catatan penanganan.
 * - satgas_update_case : Satgas mencatat hasil verifikasi, tingkat urgensi, dan status penanganan.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';
require_once __DIR__ . '/../includes/notifications.php';

/**
 * Redirect ke halaman detail kasus sambil membawa parameter ticket dan tab jika tersedia.
 */
function case_mgmt_redirect(string $page, ?string $ticket = null, ?string $tab = null): void
{
    $basePath = tracking_project_base_path();
    $query = 'page=' . urlencode($page);
    if ($ticket !== null && trim($ticket) !== '') {
        $query .= '&ticket=' . urlencode(trim($ticket));
    }
    if ($tab !== null && $tab !== '') {
        $query .= '&tab=' . urlencode($tab);
    }

    header('Location: ' . $basePath . '/index.php?' . $query, true, 302);
    exit;
}

/**
 * Entry point HTTP POST untuk pengelolaan kasus Admin & Satgas.
 */
function case_mgmt_handle_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    start_session();
    csrf_require_valid_request();

    $action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : '';

    if ($action === 'admin_update_case') {
        case_mgmt_handle_admin_update();
        return;
    }

    if ($action === 'satgas_update_case') {
        case_mgmt_handle_satgas_update();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

/**
 * Memproses penugasan Satgas dan pembaruan status laporan oleh Admin.
 */
function case_mgmt_handle_admin_update(): void
{
    require_role('Admin', tracking_project_base_path() . '/index.php?page=login-admin');
    $adminUser = get_authenticated_user();
    $adminId = (int) $adminUser['id_user'];

    $rawReportId = post_input('id_report');
    $ticket = is_string(post_input('ticket')) ? trim((string) post_input('ticket')) : '';
    $rawStatusId = post_input('id_status');
    $rawAssigneeId = post_input('id_assignee');
    $verificationNotes = is_string(post_input('verification_notes')) ? trim((string) post_input('verification_notes')) : '';
    $checks = post_input('checks', []);
    if (!is_array($checks)) {
        $checks = [];
    }
    $isInfoComplete = in_array('informasi', $checks, true) ? 1 : 0;
    $isEvidenceChecked = in_array('bukti', $checks, true) ? 1 : 0;
    $isConsistencyChecked = in_array('kronologi', $checks, true) ? 1 : 0;

    if (!is_valid_int($rawReportId, 1)) {
        $_SESSION['case_mgmt_error'] = 'ID laporan tidak valid.';
        case_mgmt_redirect('dashboard-admin');
    }

    $reportId = (int) $rawReportId;

    if (!is_valid_int($rawStatusId, 1)) {
        $_SESSION['case_mgmt_error'] = 'Status laporan tidak valid.';
        case_mgmt_redirect('detail-laporan-admin', $ticket, 'kelola');
    }
    $statusId = (int) $rawStatusId;

    $assigneeId = null;
    if (is_filled($rawAssigneeId)) {
        if (!is_valid_int($rawAssigneeId, 1)) {
            $_SESSION['case_mgmt_error'] = 'Pilihan petugas Satgas tidak valid.';
            case_mgmt_redirect('detail-laporan-admin', $ticket, 'kelola');
        }
        $assigneeId = (int) $rawAssigneeId;
    }

    if ($verificationNotes === '' || string_length($verificationNotes) > 500) {
        $_SESSION['case_mgmt_error'] = 'Catatan penanganan wajib diisi (maksimal 500 karakter).';
        case_mgmt_redirect('detail-laporan-admin', $ticket, 'kelola');
    }

    $redirectTab = 'kelola';

    try {
        $pdo = getDBConnection();

        // Verifikasi laporan dan status tersedia di database.
        $reportStmt = $pdo->prepare(
            'SELECT r.id_report, r.ticket_code, r.id_status, s.status_name
             FROM reports r
             INNER JOIN status s ON s.id_status = r.id_status
             WHERE r.id_report = :id
             LIMIT 1'
        );
        $reportStmt->execute(['id' => $reportId]);
        $reportRow = $reportStmt->fetch();
        if ($reportRow === false) {
            $_SESSION['case_mgmt_error'] = 'Laporan tidak ditemukan.';
            case_mgmt_redirect('dashboard-admin');
        }
        $ticket = (string) $reportRow['ticket_code'];

        $statusCheck = $pdo->prepare('SELECT status_name FROM status WHERE id_status = :id LIMIT 1');
        $statusCheck->execute(['id' => $statusId]);
        $statusName = $statusCheck->fetchColumn();
        if ($statusName === false) {
            $_SESSION['case_mgmt_error'] = 'Status laporan tidak terdaftar.';
            case_mgmt_redirect('detail-laporan-admin', $ticket, 'kelola');
        }

        if ($assigneeId !== null) {
            $satgasCheck = $pdo->prepare(
                "SELECT 1
                 FROM users u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE u.id_user = :id_user
                   AND LOWER(r.role_name) = 'satgas'
                   AND u.account_status = 'active'
                 LIMIT 1"
            );
            $satgasCheck->execute(['id_user' => $assigneeId]);
            if ($satgasCheck->fetchColumn() === false) {
                $_SESSION['case_mgmt_error'] = 'Petugas Satgas tidak ditemukan atau tidak aktif.';
                case_mgmt_redirect('detail-laporan-admin', $ticket, 'kelola');
            }
        }

        $pdo->beginTransaction();

        $updateReportStmt = $pdo->prepare(
            'UPDATE reports SET id_status = :id_status WHERE id_report = :id_report'
        );
        $updateReportStmt->execute([
            'id_status' => $statusId,
            'id_report' => $reportId,
        ]);

        if ((int) $reportRow['id_status'] !== $statusId) {
            notification_create_for_reporter(
                $pdo,
                $reportId,
                'status_updated',
                'Status laporan diperbarui',
                'Status laporan ' . $ticket . ' berubah dari '
                    . (string) $reportRow['status_name'] . ' menjadi ' . (string) $statusName . '.'
            );
        }

        if ($assigneeId !== null) {
            // Cek penugasan aktif saat ini.
            $currentAssignStmt = $pdo->prepare(
                'SELECT id_assignment, id_assignee
                 FROM assignments
                 WHERE id_report = :id_report AND unassigned_at IS NULL
                 ORDER BY assigned_at DESC
                 LIMIT 1'
            );
            $currentAssignStmt->execute(['id_report' => $reportId]);
            $currentAssign = $currentAssignStmt->fetch();

            if ($currentAssign === false || (int) $currentAssign['id_assignee'] !== $assigneeId) {
                if ($currentAssign !== false) {
                    $unassignStmt = $pdo->prepare(
                        'UPDATE assignments SET unassigned_at = NOW() WHERE id_report = :id_report AND unassigned_at IS NULL'
                    );
                    $unassignStmt->execute(['id_report' => $reportId]);
                }

                $insertAssignStmt = $pdo->prepare(
                    'INSERT INTO assignments (id_report, id_assignee, assigned_by)
                     VALUES (:id_report, :id_assignee, :assigned_by)'
                );
                $insertAssignStmt->execute([
                    'id_report' => $reportId,
                    'id_assignee' => $assigneeId,
                    'assigned_by' => $adminId,
                ]);
                notification_create(
                    $pdo,
                    $assigneeId,
                    $reportId,
                    'report_assigned',
                    'Laporan ditugaskan',
                    'Laporan ' . $ticket . ' ditugaskan kepada Anda.'
                );
            }
        }

        $verifyStmt = $pdo->prepare(
            'INSERT INTO report_verifications (
                id_report,
                verified_by,
                is_info_complete,
                is_evidence_checked,
                is_consistency_checked,
                verification_result,
                verification_notes
             ) VALUES (
                :id_report,
                :verified_by,
                :is_info_complete,
                :is_evidence_checked,
                :is_consistency_checked,
                :verification_result,
                :verification_notes
             )'
        );
        $verifyStmt->execute([
            'id_report' => $reportId,
            'verified_by' => $adminId,
            'is_info_complete' => $isInfoComplete,
            'is_evidence_checked' => $isEvidenceChecked,
            'is_consistency_checked' => $isConsistencyChecked,
            'verification_result' => 'checklist_updated',
            'verification_notes' => $verificationNotes,
        ]);

        $pdo->commit();
        $_SESSION['case_mgmt_success'] = 'Perubahan kasus, checklist verifikasi, dan catatan penanganan berhasil disimpan.';
        $redirectTab = 'riwayat';
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin case update failed: ' . $exception->getMessage());
        $_SESSION['case_mgmt_error'] = 'Gagal menyimpan perubahan kasus. Silakan coba lagi.';
    }

    case_mgmt_redirect('detail-laporan-admin', $ticket, $redirectTab);
}

/**
 * Memproses hasil verifikasi dan pembaruan status/urgensi laporan oleh Satgas.
 */
function case_mgmt_handle_satgas_update(): void
{
    require_role('Satgas', tracking_project_base_path() . '/index.php?page=login-satgas');
    $satgasUser = get_authenticated_user();
    $satgasId = (int) $satgasUser['id_user'];

    $rawReportId = post_input('id_report');
    $ticket = is_string(post_input('ticket')) ? trim((string) post_input('ticket')) : '';
    $rawStatusId = post_input('id_status');
    $rawConcernId = post_input('id_concern_level');
    $result = is_string(post_input('verification_result')) ? trim((string) post_input('verification_result')) : 'verified';
    $notes = is_string(post_input('verification_notes')) ? trim((string) post_input('verification_notes')) : '';
    $redirectTab = 'kelola';

    if (!is_valid_int($rawReportId, 1)) {
        $_SESSION['case_mgmt_error'] = 'ID laporan tidak valid.';
        case_mgmt_redirect('dashboard-satgas');
    }
    $reportId = (int) $rawReportId;

    if (!is_valid_int($rawStatusId, 1) || !is_valid_int($rawConcernId, 1)) {
        $_SESSION['case_mgmt_error'] = 'Status atau tingkat urgensi tidak valid.';
        case_mgmt_redirect('detail-laporan', $ticket, 'kelola');
    }

    if (!in_array($result, ['verified', 'clarification'], true)) {
        $result = 'verified';
    }

    if ($notes === '' || string_length($notes) > 500) {
        $_SESSION['case_mgmt_error'] = 'Catatan penanganan wajib diisi (maksimal 500 karakter).';
        case_mgmt_redirect('detail-laporan', $ticket, 'kelola');
    }

    try {
        $pdo = getDBConnection();

        // Pastikan Satgas ini benar-benar ditugaskan aktif pada laporan tersebut.
        $assignCheck = $pdo->prepare(
            'SELECT r.ticket_code, r.id_status, s.status_name
             FROM assignments a
             INNER JOIN reports r ON r.id_report = a.id_report
             INNER JOIN status s ON s.id_status = r.id_status
             WHERE a.id_report = :id_report
               AND a.id_assignee = :id_assignee
               AND a.unassigned_at IS NULL
             LIMIT 1'
        );
        $assignCheck->execute([
            'id_report' => $reportId,
            'id_assignee' => $satgasId,
        ]);
        $assignedReport = $assignCheck->fetch();

        if ($assignedReport === false) {
            render_forbidden('Anda tidak ditugaskan untuk menangani laporan ini.');
        }
        $ticket = (string) $assignedReport['ticket_code'];

        $statusId = (int) $rawStatusId;
        $concernId = (int) $rawConcernId;

        $statusCheck = $pdo->prepare('SELECT id_status, status_name FROM status WHERE id_status = :id LIMIT 1');
        $statusCheck->execute(['id' => $statusId]);
        $selectedStatus = $statusCheck->fetch();
        $concernCheck = $pdo->prepare('SELECT 1 FROM concern_level WHERE id_concern_level = :id LIMIT 1');
        $concernCheck->execute(['id' => $concernId]);

        if ($selectedStatus === false || $concernCheck->fetchColumn() === false) {
            $_SESSION['case_mgmt_error'] = 'Status atau tingkat urgensi tidak terdaftar di database.';
            case_mgmt_redirect('detail-laporan', $ticket, 'kelola');
        }
        $selectedStatusName = (string) $selectedStatus['status_name'];

        // Jika Satgas menyimpan hasil verifikasi ('verified') sementara dropdown masih di "Diterima",
        // otomatis naikkan status ke "Diverifikasi" agar progres laporan langsung ter-update.
        if ($result === 'verified' && strcasecmp((string) $selectedStatusName, 'Diterima') === 0) {
            $verifiedStatus = $pdo->query(
                "SELECT id_status, status_name FROM status WHERE LOWER(status_name) = 'diverifikasi' LIMIT 1"
            )->fetch();
            if ($verifiedStatus !== false) {
                $statusId = (int) $verifiedStatus['id_status'];
                $selectedStatusName = (string) $verifiedStatus['status_name'];
            }
        }

        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare(
            'UPDATE reports
             SET id_status = :id_status,
                 id_concern_level = :id_concern_level
             WHERE id_report = :id_report'
        );
        $updateStmt->execute([
            'id_status' => $statusId,
            'id_concern_level' => $concernId,
            'id_report' => $reportId,
        ]);

        if ((int) $assignedReport['id_status'] !== $statusId) {
            notification_create_for_reporter(
                $pdo,
                $reportId,
                'status_updated',
                'Status laporan diperbarui',
                'Status laporan ' . $ticket . ' berubah dari '
                    . (string) $assignedReport['status_name'] . ' menjadi ' . $selectedStatusName . '.'
            );
        }

        // Preserve the Admin-managed checklist when Satgas adds a handling note.
        $latestChecklistStmt = $pdo->prepare(
            'SELECT is_info_complete, is_evidence_checked, is_consistency_checked
             FROM report_verifications
             WHERE id_report = :id_report
             ORDER BY verified_at DESC, id_verification DESC
             LIMIT 1'
        );
        $latestChecklistStmt->execute(['id_report' => $reportId]);
        $latestChecklist = $latestChecklistStmt->fetch() ?: [];

        $verifyStmt = $pdo->prepare(
            'INSERT INTO report_verifications (
                id_report,
                verified_by,
                is_info_complete,
                is_evidence_checked,
                is_consistency_checked,
                verification_result,
                verification_notes
             ) VALUES (
                :id_report,
                :verified_by,
                :is_info_complete,
                :is_evidence_checked,
                :is_consistency_checked,
                :verification_result,
                :verification_notes
             )'
        );
        $verifyStmt->execute([
            'id_report' => $reportId,
            'verified_by' => $satgasId,
            'is_info_complete' => (int) ($latestChecklist['is_info_complete'] ?? 0),
            'is_evidence_checked' => (int) ($latestChecklist['is_evidence_checked'] ?? 0),
            'is_consistency_checked' => (int) ($latestChecklist['is_consistency_checked'] ?? 0),
            'verification_result' => $result,
            'verification_notes' => $notes,
        ]);

        $pdo->commit();
        $_SESSION['case_mgmt_success'] = 'Hasil verifikasi dan status penanganan berhasil disimpan.';
        $redirectTab = 'riwayat';
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Satgas verification update failed: ' . $exception->getMessage());
        $_SESSION['case_mgmt_error'] = 'Gagal menyimpan verifikasi kasus. Silakan coba lagi.';
    }

    case_mgmt_redirect('detail-laporan', $ticket, $redirectTab);
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    !defined('CASE_MGMT_NO_EXECUTE')
    && PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    case_mgmt_handle_request();
}
