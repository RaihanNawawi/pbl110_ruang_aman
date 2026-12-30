<?php

/**
 * Handler Pelacakan Laporan Anonim (Report Tracking)
 * RuangAman — PHP Native Procedural & PDO
 *
 * Menerima POST dari halaman lacak-laporan.php:
 * 1. Memastikan metode HTTP adalah POST (405 jika bukan).
 * 2. Memverifikasi CSRF token (403 jika tidak valid).
 * 3. Memvalidasi kode tiket & kode akses menggunakan request.php.
 * 4. Memverifikasi kode tiket & hash kode akses pada tabel reports.
 * 5. Menyimpan izin akses dan kode terverifikasi di session untuk melihat detail serta mengunduh bukti.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/report_tracking.php';

/**
 * Entry point HTTP POST untuk pelacakan laporan anonim.
 */
function track_report_handle_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    start_session();
    csrf_require_valid_request();

    $input = post_all();

    $validation = validate_request(
        $input,
        [
            'ticket' => ['required', 'string', 'max:30'],
            'access_code' => ['required', 'string', 'max:100'],
        ],
        [
            'ticket' => 'Kode tiket',
            'access_code' => 'Kode akses tiket',
        ]
    );

    $ticketValue = is_string($input['ticket'] ?? null) ? trim($input['ticket']) : '';
    $accessCode = is_string($input['access_code'] ?? null)
        ? trim($input['access_code'])
        : '';

    if (!$validation['valid']) {
        $_SESSION['track_report_errors'] = $validation['errors'];
        $_SESSION['track_report_old'] = ['ticket' => $ticketValue];
        tracking_redirect_to('lacak-laporan');
    }

    try {
        $pdo = getDBConnection();
        $verified = tracking_verify_anonymous_access(
            $pdo,
            $ticketValue,
            $accessCode
        );
    } catch (Throwable $exception) {
        error_log('Report tracking failed: ' . $exception->getMessage());
        $_SESSION['track_report_errors'] = [
            '_general' => 'Layanan pelacakan sedang tidak tersedia. Silakan coba beberapa saat lagi.',
        ];
        $_SESSION['track_report_old'] = ['ticket' => $ticketValue];
        tracking_redirect_to('lacak-laporan');
    }

    if ($verified === null) {
        $_SESSION['track_report_errors'] = [
            '_general' => 'Kode tiket atau kode akses tidak valid. Pastikan Anda menggunakan data dari laporan anonim.',
        ];
        $_SESSION['track_report_old'] = ['ticket' => $ticketValue];
        tracking_redirect_to('lacak-laporan');
    }

    unset($_SESSION['track_report_errors'], $_SESSION['track_report_old']);

    $_SESSION['tracked_report'] = [
        'id_report' => $verified['id_report'],
        'ticket_code' => $verified['ticket_code'],
        'report_mode' => $verified['report_mode'],
        'authorized_at' => time(),
        // Retain the verified secret server-side so the anonymous receipt can be downloaded again.
        'access_code' => $accessCode,
    ];

    tracking_redirect_to('detail-laporan');
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    !defined('TRACK_REPORT_NO_EXECUTE')
    && PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    track_report_handle_request();
}
