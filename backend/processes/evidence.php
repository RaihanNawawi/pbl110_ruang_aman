<?php

/**
 * Endpoint Pratinjau & Unduh Bukti Pendukung Secara Aman
 * RuangAman — PHP Native Procedural & PDO
 *
 * File bukti disimpan di luar direktori publik (backend/config/storage.php).
 * Endpoint ini memverifikasi otorisasi pelapor/Admin/Satgas, mencegah path traversal,
 * memverifikasi MIME type, lalu mengirimkan berkas dengan header keamanan.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/report_tracking.php';

/**
 * Memastikan path file bukti benar-benar berada di dalam direktori penyimpanan yang dikonfigurasi.
 */
function evidence_resolve_safe_path(string $filePath, string $storageDirectory): ?string
{
    $realStorageDir = realpath($storageDirectory);
    $realFilePath = realpath($filePath);

    if ($realStorageDir === false || $realFilePath === false || !is_file($realFilePath)) {
        return null;
    }

    $normalizedBase = rtrim(str_replace('\\', '/', $realStorageDir), '/') . '/';
    $normalizedTarget = str_replace('\\', '/', $realFilePath);

    if (stripos($normalizedTarget, $normalizedBase) !== 0) {
        return null;
    }

    return $realFilePath;
}

/**
 * Entry point HTTP GET untuk pratinjau atau unduh file bukti.
 */
function evidence_handle_request(): void
{
    if (!is_get_request()) {
        http_response_code(405);
        header('Allow: GET');
        exit('405 Method Not Allowed');
    }

    start_session();

    $rawId = get_input('id');
    if (!is_valid_int($rawId, 1)) {
        http_response_code(400);
        exit('400 Bad Request: ID bukti tidak valid.');
    }

    $evidenceId = (int) $rawId;

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare(
            'SELECT id_evidence, id_report, file_name, file_path, file_type, file_size
             FROM evidences
             WHERE id_evidence = :id_evidence
             LIMIT 1'
        );
        $stmt->execute(['id_evidence' => $evidenceId]);
        $evidence = $stmt->fetch();
    } catch (Throwable $exception) {
        error_log('Evidence lookup failed: ' . $exception->getMessage());
        http_response_code(500);
        exit('500 Internal Server Error');
    }

    if ($evidence === false) {
        http_response_code(404);
        exit('404 Not Found: Bukti tidak ditemukan.');
    }

    if (!tracking_can_access_report($pdo, (int) $evidence['id_report'])) {
        http_response_code(403);
        exit('403 Forbidden: Anda tidak memiliki izin untuk mengakses bukti ini.');
    }

    $storageConfig = require __DIR__ . '/../config/storage.php';
    $safePath = evidence_resolve_safe_path(
        (string) $evidence['file_path'],
        (string) ($storageConfig['evidence_directory'] ?? '')
    );

    if ($safePath === null) {
        http_response_code(404);
        exit('404 Not Found: Berkas bukti tidak tersedia di penyimpanan.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo !== false ? finfo_file($finfo, $safePath) : false;
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowedMimes = $storageConfig['allowed_mime_types'] ?? ['image/jpeg', 'image/png', 'application/pdf'];
    if (!is_string($detectedMime) || !in_array($detectedMime, $allowedMimes, true)) {
        http_response_code(403);
        exit('403 Forbidden: Tipe berkas tidak diizinkan.');
    }

    $downloadMode = get_input('download') === '1';
    $disposition = $downloadMode ? 'attachment' : 'inline';
    $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) $evidence['file_name']));
    if (!is_string($safeFileName) || $safeFileName === '') {
        $safeFileName = 'bukti-' . $evidenceId;
    }

    $fileSize = filesize($safePath);

    header('Content-Type: ' . $detectedMime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeFileName . '"');
    if ($fileSize !== false) {
        header('Content-Length: ' . $fileSize);
    }

    readfile($safePath);
    exit;
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    !defined('EVIDENCE_HANDLER_NO_EXECUTE')
    && PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    evidence_handle_request();
}
