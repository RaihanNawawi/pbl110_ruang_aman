<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';
require_once __DIR__ . '/../includes/evidence_upload.php';

function report_mgmt_redirect(): void
{
    $basePath = tracking_project_base_path();
    header('Location: ' . $basePath . '/index.php?page=dashboard-admin#daftar-laporan', true, 302);
    exit;
}

function report_mgmt_handle_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    start_session();
    csrf_require_valid_request();
    require_role('Admin', tracking_project_base_path() . '/index.php?page=login-admin');

    $action = is_string(post_input('action')) ? trim((string) post_input('action')) : '';
    if ($action !== 'delete_report') {
        http_response_code(400);
        exit('400 Bad Request: Aksi tidak valid.');
    }

    report_mgmt_delete();
}

function report_mgmt_delete(): void
{
    $rawId = post_input('id_report');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['report_mgmt_error'] = 'ID laporan tidak valid.';
        report_mgmt_redirect();
    }
    $reportId = (int) $rawId;
    $evidencePaths = [];
    $pdo = null;
    $storageConfig = require __DIR__ . '/../config/storage.php';
    $storageDirectory = is_string($storageConfig['evidence_directory'] ?? null)
        ? $storageConfig['evidence_directory']
        : '';
    if ($storageDirectory === '') {
        error_log('Delete report aborted because evidence storage is not configured.');
        $_SESSION['report_mgmt_error'] = 'Gagal menghapus laporan karena penyimpanan bukti tidak tersedia.';
        report_mgmt_redirect();
    }

    try {
        $pdo = getDBConnection();
        $pdo->beginTransaction();

        $reportCheck = $pdo->prepare(
            'SELECT id_report FROM reports WHERE id_report = :id_report LIMIT 1 FOR UPDATE'
        );
        $reportCheck->execute(['id_report' => $reportId]);
        if ($reportCheck->fetchColumn() === false) {
            $pdo->rollBack();
            $_SESSION['report_mgmt_error'] = 'Laporan tidak ditemukan.';
            report_mgmt_redirect();
        }

        $evidenceStmt = $pdo->prepare(
            'SELECT file_path FROM evidences WHERE id_report = :id_report'
        );
        $evidenceStmt->execute(['id_report' => $reportId]);
        $evidencePaths = $evidenceStmt->fetchAll(PDO::FETCH_COLUMN);

        $deleteStmt = $pdo->prepare('DELETE FROM reports WHERE id_report = :id_report');
        $deleteStmt->execute(['id_report' => $reportId]);
        if ($deleteStmt->rowCount() !== 1) {
            throw new RuntimeException('Report row was not deleted.');
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Delete report failed: ' . $exception->getMessage());
        $_SESSION['report_mgmt_error'] = 'Gagal menghapus laporan. Silakan coba lagi.';
        report_mgmt_redirect();
    }

    $evidenceCleanupFailed = false;

    foreach ($evidencePaths as $evidencePath) {
        $filePath = is_string($evidencePath) ? $evidencePath : '';
        if ($filePath === '') {
            error_log('Delete report left an evidence file with an invalid path.');
            $evidenceCleanupFailed = true;
            continue;
        }
        if (!file_exists($filePath) && !is_link($filePath)) {
            continue;
        }

        $safePath = evidence_resolve_safe_path($filePath, $storageDirectory);
        if ($safePath === null) {
            error_log('Delete report refused to remove an evidence file outside configured storage.');
            $evidenceCleanupFailed = true;
            continue;
        }
        if (!unlink($safePath)) {
            error_log('Delete report could not remove evidence file: ' . $safePath);
            $evidenceCleanupFailed = true;
        }
    }

    $_SESSION['report_mgmt_success'] = 'Laporan berhasil dihapus.';
    if ($evidenceCleanupFailed) {
        $_SESSION['report_mgmt_error'] = 'Laporan berhasil dihapus, tetapi beberapa berkas bukti gagal dibersihkan. Hubungi pengelola sistem.';
    }

    report_mgmt_redirect();
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    report_mgmt_handle_request();
}
