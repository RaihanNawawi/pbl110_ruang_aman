<?php

/**
 * Handler Pengiriman Laporan (Anonim & Teridentifikasi)
 * RuangAman — Report Submission Backend (PHP Native Procedural + PDO)
 *
 * Alur kerja:
 * 1. Validasi metode HTTP (hanya POST).
 * 2. Validasi CSRF token.
 * 3. Validasi input server-side.
 * 4. Validasi file bukti.
 * 5. Menyimpan laporan, status awal, dan bukti secara terintegrasi.
 * 6. Mengarahkan pelapor ke halaman berhasil sesuai mode laporan.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/evidence_upload.php';
require_once __DIR__ . '/../includes/notifications.php';

$storageConfig = require __DIR__ . '/../config/storage.php';


/**
 * Menghitung base path proyek agar redirect tetap bekerja.
 */
function report_project_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');

    foreach (['/backend/processes/', '/frontend/pages/'] as $marker) {
        $position = strpos($scriptName, $marker);

        if ($position !== false) {
            return substr($scriptName, 0, $position);
        }
    }

    $directory = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    return $directory === '' ? '' : $directory;
}


/**
 * Melakukan redirect HTTP 302.
 */
function report_redirect_to(string $page): void
{
    $basePath = report_project_base_path();

    header(
        'Location: ' . $basePath . '/index.php?page=' . urlencode($page),
        true,
        302
    );

    exit;
}


/**
 * Menghasilkan kode acak.
 */
function report_generate_random_code(int $length): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $bytes = random_bytes($length);
    $result = '';

    for ($i = 0; $i < $length; $i++) {
        $result .= $alphabet[ord($bytes[$i]) & 31];
    }

    return $result;
}


/**
 * Menghasilkan kode tiket unik.
 */
function report_generate_ticket_code(PDO $pdo, int $maxAttempts = 10): string
{
    $checkStmt = $pdo->prepare(
        'SELECT 1 FROM reports WHERE ticket_code = :ticket_code LIMIT 1'
    );

    $datePart = date('Ymd');

    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $candidate = 'RA-' . $datePart . '-' . report_generate_random_code(8);

        $checkStmt->execute([
            'ticket_code' => $candidate
        ]);

        if ($checkStmt->fetchColumn() === false) {
            return $candidate;
        }
    }

    throw new RuntimeException(
        'Gagal menghasilkan kode tiket unik setelah beberapa percobaan.'
    );
}


/**
 * Menghasilkan kode akses untuk laporan anonim.
 */
function report_generate_access_code(int $length = 10): string
{
    return report_generate_random_code($length);
}


/**
 * Memvalidasi kategori kasus terhadap tabel categories.
 */
function report_find_category_id(PDO $pdo, string $categoryInput): ?int
{
    $trimmed = trim($categoryInput);

    if ($trimmed === '') {
        return null;
    }

    if (ctype_digit($trimmed)) {
        $stmt = $pdo->prepare(
            'SELECT id_category FROM categories WHERE id_category = :id LIMIT 1'
        );

        $stmt->execute([
            'id' => (int) $trimmed
        ]);

        $row = $stmt->fetch();

        if ($row !== false) {
            return (int) $row['id_category'];
        }
    }

    $stmt = $pdo->prepare(
        'SELECT id_category FROM categories WHERE category_name = :name LIMIT 1'
    );

    $stmt->execute([
        'name' => $trimmed
    ]);

    $row = $stmt->fetch();

    return $row !== false ? (int) $row['id_category'] : null;
}


/**
 * Memvalidasi lokasi kejadian terhadap tabel locations.
 */
function report_find_location_id(PDO $pdo, string $locationInput): ?int
{
    $trimmed = trim($locationInput);

    if ($trimmed === '') {
        return null;
    }

    if (ctype_digit($trimmed)) {
        $stmt = $pdo->prepare(
            'SELECT id_location FROM locations WHERE id_location = :id LIMIT 1'
        );

        $stmt->execute([
            'id' => (int) $trimmed
        ]);

        $row = $stmt->fetch();

        if ($row !== false) {
            return (int) $row['id_location'];
        }
    }

    $stmt = $pdo->prepare(
        'SELECT id_location FROM locations WHERE location_name = :name LIMIT 1'
    );

    $stmt->execute([
        'name' => $trimmed
    ]);

    $row = $stmt->fetch();

    return $row !== false ? (int) $row['id_location'] : null;
}


/**
 * Memvalidasi seluruh input pengiriman laporan.
 */
function report_validate_submission(array $input, PDO $pdo): array
{
    $reportMode = is_string($input['report_mode'] ?? null)
        ? trim($input['report_mode'])
        : '';

    $perpetratorCategory = is_string($input['perpetrator_category'] ?? null)
        ? trim($input['perpetrator_category'])
        : '';

    $rules = [
        'report_mode' => ['required', 'string', 'in:anonymous,identified'],
        'category' => ['required', 'string', 'max:100'],
        'incident_date' => ['required', 'date:Y-m-d'],
        'location' => ['required', 'string', 'max:100'],
        'chronology' => ['required', 'string', 'min:10', 'max:1000'],
        'perpetrator_category' => [
            'required',
            'string',
            'in:Mahasiswa,Dosen,Tenaga kependidikan,Lainnya'
        ],
        'perpetrator_description' => ['required', 'string', 'min:3', 'max:500'],
        'concern_level' => ['required', 'int', 'between:1,5'],
    ];

    $labels = [
        'report_mode' => 'Jenis pelaporan',
        'reporter_name' => 'Nama pelapor',
        'identity_number' => 'NIM / NIP',
        'email' => 'Email aktif',
        'category' => 'Kategori kasus',
        'incident_date' => 'Tanggal kejadian',
        'location' => 'Lokasi kejadian',
        'chronology' => 'Kronologi kejadian',
        'perpetrator_category' => 'Kategori pelaku',
        'perpetrator_category_other' => 'Kategori pelaku lainnya',
        'perpetrator_description' => 'Informasi tentang pelaku',
        'concern_level' => 'Tingkat urgensi',
    ];

    if ($reportMode === 'identified') {
        $rules['reporter_name'] = ['required', 'string', 'min:2', 'max:100'];
        $rules['identity_number'] = ['required', 'string', 'min:3', 'max:50'];
        $rules['email'] = ['required', 'email', 'max:100'];
    }

    if ($perpetratorCategory === 'Lainnya') {
        $rules['perpetrator_category_other'] = [
            'required',
            'string',
            'min:2',
            'max:50'
        ];
    }

    $validation = validate_request($input, $rules, $labels);
    $errors = $validation['errors'];

    // Tanggal kejadian tidak boleh berada di masa depan.
    if (!validation_has_error($errors, 'incident_date')) {
        $incidentDate = trim((string) $input['incident_date']);

        if ($incidentDate > date('Y-m-d')) {
            $errors['incident_date'] =
                'Tanggal kejadian tidak boleh melebihi hari ini.';
        }
    }

    // Validasi kategori.
    $categoryId = null;

    if (!validation_has_error($errors, 'category')) {
        $categoryId = report_find_category_id(
            $pdo,
            (string) $input['category']
        );

        if ($categoryId === null) {
            $errors['category'] =
                'Kategori kasus tidak ditemukan pada data master.';
        }
    }

    // Validasi lokasi.
    $locationId = null;

    if (!validation_has_error($errors, 'location')) {
        $locationId = report_find_location_id(
            $pdo,
            (string) $input['location']
        );

        if ($locationId === null) {
            $errors['location'] =
                'Lokasi kejadian tidak ditemukan pada data master.';
        }
    }

    $concernLevelId = null;

    if (!validation_has_error($errors, 'concern_level')) {
        $concernLevelStmt = $pdo->prepare(
            'SELECT id_concern_level
             FROM concern_level
             WHERE level_value = :level_value
             LIMIT 1'
        );
        $concernLevelStmt->execute([
            'level_value' => (int) $input['concern_level'],
        ]);
        $concernLevelId = $concernLevelStmt->fetchColumn();

        if ($concernLevelId === false) {
            $errors['concern_level'] =
                'Tingkat urgensi tidak ditemukan pada data master.';
            $concernLevelId = null;
        } else {
            $concernLevelId = (int) $concernLevelId;
        }
    }

    // Validasi status akun untuk laporan teridentifikasi.
    if (
        $reportMode === 'identified'
        && !validation_has_error($errors, 'email')
    ) {
        $normalizedEmail = strtolower(trim((string) $input['email']));

        $userStmt = $pdo->prepare(
            'SELECT account_status FROM users WHERE email = :email LIMIT 1'
        );

        $userStmt->execute([
            'email' => $normalizedEmail
        ]);

        $existingUser = $userStmt->fetch();

        if (
            $existingUser !== false
            && (string) ($existingUser['account_status'] ?? '') !== 'active'
        ) {
            $errors['email'] =
                'Akun dengan email tersebut sedang tidak aktif.';
        }
    }

    if (count($errors) > 0) {
        return [
            'valid' => false,
            'errors' => $errors,
            'payload' => [],
        ];
    }

    $resolvedPerpetratorCategory = $perpetratorCategory === 'Lainnya'
        ? trim((string) $input['perpetrator_category_other'])
        : $perpetratorCategory;

    return [
        'valid' => true,
        'errors' => [],
        'payload' => [
            'report_mode' => $reportMode,
            'reporter_name' => $reportMode === 'identified'
                ? trim((string) $input['reporter_name'])
                : null,
            'identity_number' => $reportMode === 'identified'
                ? trim((string) $input['identity_number'])
                : null,
            'email' => $reportMode === 'identified'
                ? strtolower(trim((string) $input['email']))
                : null,
            'id_category' => $categoryId,
            'id_location' => $locationId,
            'incident_date' => trim((string) $input['incident_date']),
            'chronology' => trim((string) $input['chronology']),
            'perpetrator_category' => $resolvedPerpetratorCategory,
            'perpetrator_description' => trim(
                (string) $input['perpetrator_description']
            ),
            'id_concern_level' => $concernLevelId,
        ],
    ];
}


/**
 * Menyelesaikan atau membuat akun Pelapor.
 */
function report_resolve_identified_user(
    PDO $pdo,
    string $email,
    string $reporterName,
    string $identityNumber
): int {
    $stmt = $pdo->prepare(
        'SELECT id_user, name, identity_number, password, account_status
         FROM users
         WHERE email = :email
         LIMIT 1'
    );

    $stmt->execute([
        'email' => $email
    ]);

    $existingUser = $stmt->fetch();

    if ($existingUser !== false) {
        if ((string) ($existingUser['account_status'] ?? '') !== 'active') {
            throw new RuntimeException(
                'Akun pelapor dengan email tersebut tidak aktif.'
            );
        }

        $userId = (int) $existingUser['id_user'];
        $updates = [];
        $updateParams = ['id_user' => $userId];

        if (
            trim((string) ($existingUser['identity_number'] ?? '')) === ''
            && $identityNumber !== ''
        ) {
            $updates[] = 'identity_number = :identity_number';
            $updateParams['identity_number'] = $identityNumber;
        }

        if (trim((string) ($existingUser['name'] ?? '')) === '') {
            $updates[] = 'name = :name';
            $updateParams['name'] = $reporterName;
        }

        if (trim((string) ($existingUser['password'] ?? '')) === '') {
            $updates[] = 'password = :password';
            $updateParams['password'] = password_hash(
                $identityNumber,
                PASSWORD_DEFAULT
            );
        }

        if (count($updates) > 0) {
            $updateStmt = $pdo->prepare(
                'UPDATE users SET ' . implode(', ', $updates)
                . ' WHERE id_user = :id_user'
            );
            $updateStmt->execute($updateParams);
        }

        return $userId;
    }

    $roleStmt = $pdo->prepare(
        'SELECT id_role FROM roles
         WHERE LOWER(role_name) = :role_name
         LIMIT 1'
    );

    $roleStmt->execute([
        'role_name' => 'pelapor'
    ]);

    $pelaporRoleId = $roleStmt->fetchColumn();

    if ($pelaporRoleId === false) {
        throw new RuntimeException(
            'Role Pelapor tidak ditemukan pada tabel master roles.'
        );
    }

    $insertUserStmt = $pdo->prepare(
        'INSERT INTO users (
            id_role,
            name,
            email,
            password,
            identity_number,
            account_status
        ) VALUES (
            :id_role,
            :name,
            :email,
            :password,
            :identity_number,
            :account_status
        )'
    );

    $insertUserStmt->execute([
        'id_role' => (int) $pelaporRoleId,
        'name' => $reporterName,
        'email' => $email,
        'password' => password_hash($identityNumber, PASSWORD_DEFAULT),
        'identity_number' => $identityNumber,
        'account_status' => 'active',
    ]);

    return (int) $pdo->lastInsertId();
}


/**
 * Menyimpan laporan dan file bukti dalam satu proses.
 */
function report_store_submission(
    PDO $pdo,
    array $payload,
    ?callable $beforeCommitHook = null,
    array $evidenceFiles = [],
    array $storageConfig = []
): array {
    $movedFiles = [];

    $pdo->beginTransaction();

    try {
        $reportMode = (string) $payload['report_mode'];
        $userId = null;

        if ($reportMode === 'identified') {
            $userId = report_resolve_identified_user(
                $pdo,
                (string) $payload['email'],
                (string) $payload['reporter_name'],
                (string) $payload['identity_number']
            );
        }

        $ticketCode = report_generate_ticket_code($pdo);

        $statusStmt = $pdo->prepare(
            'SELECT id_status FROM status WHERE status_name = :status_name LIMIT 1'
        );
        $statusStmt->execute([
            'status_name' => 'Diterima',
        ]);
        $statusId = $statusStmt->fetchColumn();

        if ($statusId === false) {
            throw new RuntimeException(
                'Status awal "Diterima" tidak ditemukan pada data master.'
            );
        }

        $plainAccessCode = null;
        $hashedAccessCode = null;

        if ($reportMode === 'anonymous') {
            $plainAccessCode = report_generate_access_code(10);
            $hashedAccessCode = password_hash(
                $plainAccessCode,
                PASSWORD_DEFAULT
            );
        }

        $insertReportStmt = $pdo->prepare(
            'INSERT INTO reports (
                id_user,
                id_category,
                id_location,
                id_status,
                id_concern_level,
                ticket_code,
                report_mode,
                access_code,
                incident_date,
                chronology,
                perpetrator_category,
                perpetrator_description
            ) VALUES (
                :id_user,
                :id_category,
                :id_location,
                :id_status,
                :id_concern_level,
                :ticket_code,
                :report_mode,
                :access_code,
                :incident_date,
                :chronology,
                :perpetrator_category,
                :perpetrator_description
            )'
        );

        $insertReportStmt->execute([
            'id_user' => $userId,
            'id_category' => (int) $payload['id_category'],
            'id_location' => (int) $payload['id_location'],
            'id_status' => (int) $statusId,
            'id_concern_level' => (int) $payload['id_concern_level'],
            'ticket_code' => $ticketCode,
            'report_mode' => $reportMode,
            'access_code' => $hashedAccessCode,
            'incident_date' => (string) $payload['incident_date'],
            'chronology' => (string) $payload['chronology'],
            'perpetrator_category' =>
                (string) $payload['perpetrator_category'],
            'perpetrator_description' =>
                (string) $payload['perpetrator_description'],
        ]);

        $reportId = (int) $pdo->lastInsertId();

        if ($userId !== null) {
            notification_create(
                $pdo,
                $userId,
                $reportId,
                'report_received',
                'Laporan diterima',
                'Laporan ' . $ticketCode . ' berhasil dikirim dan sedang menunggu verifikasi.'
            );
        }
        notification_create_for_role(
            $pdo,
            'admin',
            $reportId,
            'new_report',
            'Laporan baru masuk',
            'Laporan ' . $ticketCode . ' baru diterima dan menunggu peninjauan.'
        );

        // Simpan file bukti dan metadata ke database.
        evidence_store_uploads(
            $pdo,
            $reportId,
            $evidenceFiles,
            $storageConfig,
            $movedFiles
        );

        if ($beforeCommitHook !== null) {
            $beforeCommitHook($pdo, $reportId);
        }

        $pdo->commit();

        return [
            'id_report' => $reportId,
            'id_user' => $userId,
            'report_mode' => $reportMode,
            'ticket_code' => $ticketCode,
            'access_code' => $plainAccessCode,
            'reporter_name' => $reportMode === 'identified'
                ? (string) $payload['reporter_name']
                : null,
            'email' => $reportMode === 'identified'
                ? (string) $payload['email']
                : null,
            'identity_number' => $reportMode === 'identified'
                ? (string) $payload['identity_number']
                : null,
            'submitted_at' => date('Y-m-d H:i:s'),
        ];

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Hapus file fisik jika transaksi database gagal.
        evidence_cleanup_files($movedFiles);

        throw $exception;
    }
}


/**
 * Menyaring field form untuk disimpan sebagai old input.
 */
function report_extract_old_input(array $input): array
{
    $allowedFields = [
        'report_mode',
        'reporter_name',
        'identity_number',
        'email',
        'category',
        'incident_date',
        'location',
        'chronology',
        'perpetrator_category',
        'perpetrator_category_other',
        'perpetrator_description',
        'concern_level',
    ];

    $old = [];

    foreach ($allowedFields as $field) {
        if (isset($input[$field]) && is_string($input[$field])) {
            $old[$field] = $input[$field];
        }
    }

    return $old;
}


/**
 * Entry point pemrosesan HTTP POST.
 */
function report_handle_request(): void
{
    global $storageConfig;

    start_session();

    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    csrf_require_valid_request();

    $rawInput = post_all();

    try {
        $pdo = getDBConnection();

    } catch (RuntimeException $exception) {
        error_log(
            'Report submission DB connection failed: '
            . $exception->getMessage()
        );

        $_SESSION['report_form_errors'] = [
            '_general' =>
                'Layanan database sedang tidak tersedia. Silakan coba beberapa saat lagi.',
        ];

        $_SESSION['report_form_old'] =
            report_extract_old_input($rawInput);

        report_redirect_to('report-form');
    }

    // Validasi input laporan.
    $validation = report_validate_submission($rawInput, $pdo);

    if (!$validation['valid']) {
        $_SESSION['report_form_errors'] = $validation['errors'];

        $_SESSION['report_form_old'] =
            report_extract_old_input($rawInput);

        report_redirect_to('report-form');
    }

    // Validasi file bukti.
    try {
        $evidenceFiles = evidence_validate_uploads(
            $_FILES['evidences'] ?? [],
            $storageConfig
        );

    } catch (Throwable $exception) {
        $_SESSION['report_form_errors'] = [
            '_general' => $exception->getMessage(),
        ];

        $_SESSION['report_form_old'] =
            report_extract_old_input($rawInput);

        report_redirect_to('report-form');
    }

    // Simpan laporan beserta file bukti.
    try {
        $result = report_store_submission(
            $pdo,
            $validation['payload'],
            null,
            $evidenceFiles,
            $storageConfig
        );

    } catch (Throwable $exception) {
        error_log(
            'Report submission transaction failed: '
            . $exception->getMessage()
        );

        $_SESSION['report_form_errors'] = [
            '_general' =>
                'Terjadi kesalahan saat menyimpan laporan. Silakan coba kembali.',
        ];

        $_SESSION['report_form_old'] =
            report_extract_old_input($rawInput);

        report_redirect_to('report-form');
    }

    unset(
        $_SESSION['report_form_errors'],
        $_SESSION['report_form_old']
    );

    $_SESSION['report_submission_result'] = $result;

    report_redirect_to('berhasil');
}


/**
 * Menjalankan handler jika file diakses secara langsung.
 */
$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);

if (
    !defined('REPORT_HANDLER_NO_EXECUTE')
    && PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    report_handle_request();
}