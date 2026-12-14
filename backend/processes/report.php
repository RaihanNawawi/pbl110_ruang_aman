<?php

/**
 * Handler Pengiriman Laporan (Anonim & Teridentifikasi)
 * RuangAman — Report Submission Backend (PHP Native Procedural + PDO)
 *
 * Alur kerja:
 * 1. Validasi metode HTTP (hanya POST).
 * 2. Validasi CSRF token menggunakan backend/includes/csrf.php.
 * 3. Validasi seluruh input server-side menggunakan backend/includes/request.php
 *    serta validasi kategori & lokasi terhadap tabel master database.
 * 4. Menyimpan laporan ke `reports` dan status awal ke `status_histories`
 *    secara atomik menggunakan PDO Transaction.
 * 5. Mengarahkan pelapor ke halaman berhasil sesuai mode laporan.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';

/**
 * Menghitung base path proyek agar redirect tetap bekerja baik di root server
 * (mis. php -S localhost:8000) maupun subdirektori XAMPP (mis. /pbl110_ruang_aman).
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
 * Melakukan redirect HTTP 302 ke route halaman pada index.php.
 */
function report_redirect_to(string $page): void
{
    $basePath = report_project_base_path();
    header('Location: ' . $basePath . '/index.php?page=' . urlencode($page), true, 302);
    exit;
}

/**
 * Menghasilkan string acak kriptografis menggunakan random_bytes() dari alfabet 32 karakter
 * tanpa huruf/angka yang mudah tertukar (0, O, 1, I).
 */
function report_generate_random_code(int $length): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tepat 32 karakter (bebas modulo bias)
    $bytes = random_bytes($length);
    $result = '';

    for ($i = 0; $i < $length; $i++) {
        $result .= $alphabet[ord($bytes[$i]) & 31];
    }

    return $result;
}

/**
 * Menghasilkan kode tiket unik (format RA-YYYYMMDD-XXXXXXXX, panjang 20 karakter <= VARCHAR(30)).
 */
function report_generate_ticket_code(PDO $pdo, int $maxAttempts = 10): string
{
    $checkStmt = $pdo->prepare('SELECT 1 FROM reports WHERE ticket_code = :ticket_code LIMIT 1');
    $datePart = date('Ymd');

    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $candidate = 'RA-' . $datePart . '-' . report_generate_random_code(8);
        $checkStmt->execute(['ticket_code' => $candidate]);

        if ($checkStmt->fetchColumn() === false) {
            return $candidate;
        }
    }

    throw new RuntimeException('Gagal menghasilkan kode tiket unik setelah beberapa percobaan.');
}

/**
 * Menghasilkan kode akses acak minimal 8 karakter (default 10 karakter) menggunakan random_bytes().
 * Nilai plaintext hanya ditampilkan sekali ke pelapor; yang disimpan ke database adalah hash-nya.
 */
function report_generate_access_code(int $length = 10): string
{
    return report_generate_random_code($length);
}

/**
 * Menghasilkan QR token acak 64 karakter hex (256-bit entropy) yang unik pada tabel reports.
 */
function report_generate_qr_token(PDO $pdo, int $maxAttempts = 10): string
{
    $checkStmt = $pdo->prepare('SELECT 1 FROM reports WHERE qr_token = :qr_token LIMIT 1');

    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $candidate = bin2hex(random_bytes(32));
        $checkStmt->execute(['qr_token' => $candidate]);

        if ($checkStmt->fetchColumn() === false) {
            return $candidate;
        }
    }

    throw new RuntimeException('Gagal menghasilkan QR token unik setelah beberapa percobaan.');
}

/**
 * Memvalidasi kategori kasus terhadap tabel master `categories` dan mengembalikan `id_category`.
 */
function report_find_category_id(PDO $pdo, string $categoryInput): ?int
{
    $trimmed = trim($categoryInput);
    if ($trimmed === '') {
        return null;
    }

    if (ctype_digit($trimmed)) {
        $stmt = $pdo->prepare('SELECT id_category FROM categories WHERE id_category = :id LIMIT 1');
        $stmt->execute(['id' => (int) $trimmed]);
        $row = $stmt->fetch();
        if ($row !== false) {
            return (int) $row['id_category'];
        }
    }

    $stmt = $pdo->prepare('SELECT id_category FROM categories WHERE category_name = :name LIMIT 1');
    $stmt->execute(['name' => $trimmed]);
    $row = $stmt->fetch();

    return $row !== false ? (int) $row['id_category'] : null;
}

/**
 * Memvalidasi lokasi kejadian terhadap tabel master `locations` dan mengembalikan `id_location`.
 */
function report_find_location_id(PDO $pdo, string $locationInput): ?int
{
    $trimmed = trim($locationInput);
    if ($trimmed === '') {
        return null;
    }

    if (ctype_digit($trimmed)) {
        $stmt = $pdo->prepare('SELECT id_location FROM locations WHERE id_location = :id LIMIT 1');
        $stmt->execute(['id' => (int) $trimmed]);
        $row = $stmt->fetch();
        if ($row !== false) {
            return (int) $row['id_location'];
        }
    }

    $stmt = $pdo->prepare('SELECT id_location FROM locations WHERE location_name = :name LIMIT 1');
    $stmt->execute(['name' => $trimmed]);
    $row = $stmt->fetch();

    return $row !== false ? (int) $row['id_location'] : null;
}

/**
 * Memvalidasi seluruh input pengiriman laporan di sisi server, termasuk referensi tabel master.
 *
 * @return array{valid: bool, errors: array<string, string>, payload: array<string, mixed>}
 */
function report_validate_submission(array $input, PDO $pdo): array
{
    $reportMode = is_string($input['report_mode'] ?? null) ? trim($input['report_mode']) : '';
    $perpetratorCategory = is_string($input['perpetrator_category'] ?? null)
        ? trim($input['perpetrator_category'])
        : '';

    $rules = [
        'report_mode' => ['required', 'string', 'in:anonymous,identified'],
        'category' => ['required', 'string', 'max:100'],
        'incident_date' => ['required', 'date:Y-m-d'],
        'location' => ['required', 'string', 'max:100'],
        'chronology' => ['required', 'string', 'min:10', 'max:1000'],
        'perpetrator_category' => ['required', 'string', 'in:Mahasiswa,Dosen,Tenaga kependidikan,Lainnya'],
        'perpetrator_description' => ['required', 'string', 'min:3', 'max:500'],
        'concern_level' => ['required', 'int', 'between:1,5'],
    ];

    $labels = [
        'report_mode' => 'Jenis pelaporan',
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
        $rules['identity_number'] = ['required', 'string', 'min:3', 'max:50'];
        $rules['email'] = ['required', 'email', 'max:100'];
    }

    if ($perpetratorCategory === 'Lainnya') {
        $rules['perpetrator_category_other'] = ['required', 'string', 'min:2', 'max:50'];
    }

    $validation = validate_request($input, $rules, $labels);
    $errors = $validation['errors'];

    // Pastikan tanggal kejadian tidak berada di masa depan.
    if (!validation_has_error($errors, 'incident_date')) {
        $incidentDate = trim((string) $input['incident_date']);
        if ($incidentDate > date('Y-m-d')) {
            $errors['incident_date'] = 'Tanggal kejadian tidak boleh melebihi hari ini.';
        }
    }

    // Validasi kategori kasus terhadap tabel master `categories`.
    $categoryId = null;
    if (!validation_has_error($errors, 'category')) {
        $categoryId = report_find_category_id($pdo, (string) $input['category']);
        if ($categoryId === null) {
            $errors['category'] = 'Kategori kasus tidak ditemukan pada data master.';
        }
    }

    // Validasi lokasi kejadian terhadap tabel master `locations`.
    $locationId = null;
    if (!validation_has_error($errors, 'location')) {
        $locationId = report_find_location_id($pdo, (string) $input['location']);
        if ($locationId === null) {
            $errors['location'] = 'Lokasi kejadian tidak ditemukan pada data master.';
        }
    }

    // Untuk laporan teridentifikasi, tolak jika email terdaftar dengan status akun nonaktif.
    if ($reportMode === 'identified' && !validation_has_error($errors, 'email')) {
        $normalizedEmail = strtolower(trim((string) $input['email']));
        $userStmt = $pdo->prepare('SELECT account_status FROM users WHERE email = :email LIMIT 1');
        $userStmt->execute(['email' => $normalizedEmail]);
        $existingUser = $userStmt->fetch();

        if ($existingUser !== false && (string) ($existingUser['account_status'] ?? '') !== 'active') {
            $errors['email'] = 'Akun dengan email tersebut sedang tidak aktif.';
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
            'identity_number' => $reportMode === 'identified' ? trim((string) $input['identity_number']) : null,
            'email' => $reportMode === 'identified' ? strtolower(trim((string) $input['email'])) : null,
            'id_category' => $categoryId,
            'id_location' => $locationId,
            'incident_date' => trim((string) $input['incident_date']),
            'chronology' => trim((string) $input['chronology']),
            'perpetrator_category' => $resolvedPerpetratorCategory,
            'perpetrator_description' => trim((string) $input['perpetrator_description']),
            'concern_level' => (int) trim((string) $input['concern_level']),
        ],
    ];
}

/**
 * Menyelesaikan atau membuat akun Pelapor pada tabel `users` untuk laporan teridentifikasi.
 * Harus dipanggil di dalam PDO Transaction agar ikut di-rollback jika penyimpanan laporan gagal.
 */
function report_resolve_identified_user(PDO $pdo, string $email, string $identityNumber): int
{
    $stmt = $pdo->prepare(
        'SELECT id_user, identity_number, account_status
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $existingUser = $stmt->fetch();

    if ($existingUser !== false) {
        if ((string) ($existingUser['account_status'] ?? '') !== 'active') {
            throw new RuntimeException('Akun pelapor dengan email tersebut tidak aktif.');
        }

        $userId = (int) $existingUser['id_user'];

        // Lengkapi NIM/NIP jika sebelumnya masih kosong.
        if (trim((string) ($existingUser['identity_number'] ?? '')) === '' && $identityNumber !== '') {
            $updateStmt = $pdo->prepare(
                'UPDATE users SET identity_number = :identity_number WHERE id_user = :id_user'
            );
            $updateStmt->execute([
                'identity_number' => $identityNumber,
                'id_user' => $userId,
            ]);
        }

        return $userId;
    }

    $roleStmt = $pdo->prepare('SELECT id_role FROM roles WHERE LOWER(role_name) = :role_name LIMIT 1');
    $roleStmt->execute(['role_name' => 'pelapor']);
    $pelaporRoleId = $roleStmt->fetchColumn();

    if ($pelaporRoleId === false) {
        throw new RuntimeException('Role Pelapor tidak ditemukan pada tabel master roles.');
    }

    // Akun Pelapor menggunakan autentikasi passwordless (magic link), sehingga password = NULL.
    $insertUserStmt = $pdo->prepare(
        'INSERT INTO users (id_role, email, identity_number, account_status)
         VALUES (:id_role, :email, :identity_number, :account_status)'
    );
    $insertUserStmt->execute([
        'id_role' => (int) $pelaporRoleId,
        'email' => $email,
        'identity_number' => $identityNumber,
        'account_status' => 'active',
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Menyimpan laporan ke `reports` dan status awal `'submitted'` ke `status_histories`
 * di dalam satu PDO Transaction agar atomik dan konsisten.
 *
 * @param array<string, mixed> $payload
 * @param callable|null $beforeCommitHook Hook opsional (hanya untuk pengujian rollback transaction).
 * @return array<string, mixed>
 */
function report_store_submission(PDO $pdo, array $payload, ?callable $beforeCommitHook = null): array
{
    $pdo->beginTransaction();

    try {
        $reportMode = (string) $payload['report_mode'];
        $userId = null;

        if ($reportMode === 'identified') {
            $userId = report_resolve_identified_user(
                $pdo,
                (string) $payload['email'],
                (string) $payload['identity_number']
            );
        }

        $ticketCode = report_generate_ticket_code($pdo);
        $qrToken = report_generate_qr_token($pdo);

        // Kode akses dibuat untuk laporan anonim dan disimpan sebagai hash (bukan plaintext).
        $plainAccessCode = null;
        $hashedAccessCode = null;
        if ($reportMode === 'anonymous') {
            $plainAccessCode = report_generate_access_code(10);
            $hashedAccessCode = password_hash($plainAccessCode, PASSWORD_DEFAULT);
        }

        $insertReportStmt = $pdo->prepare(
            'INSERT INTO reports (
                id_user,
                id_category,
                id_location,
                ticket_code,
                report_mode,
                access_code,
                qr_token,
                incident_date,
                chronology,
                perpetrator_category,
                perpetrator_description,
                concern_level,
                status
            ) VALUES (
                :id_user,
                :id_category,
                :id_location,
                :ticket_code,
                :report_mode,
                :access_code,
                :qr_token,
                :incident_date,
                :chronology,
                :perpetrator_category,
                :perpetrator_description,
                :concern_level,
                :status
            )'
        );

        $insertReportStmt->execute([
            'id_user' => $userId,
            'id_category' => (int) $payload['id_category'],
            'id_location' => (int) $payload['id_location'],
            'ticket_code' => $ticketCode,
            'report_mode' => $reportMode,
            'access_code' => $hashedAccessCode,
            'qr_token' => $qrToken,
            'incident_date' => (string) $payload['incident_date'],
            'chronology' => (string) $payload['chronology'],
            'perpetrator_category' => (string) $payload['perpetrator_category'],
            'perpetrator_description' => (string) $payload['perpetrator_description'],
            'concern_level' => (int) $payload['concern_level'],
            'status' => 'submitted',
        ]);

        $reportId = (int) $pdo->lastInsertId();

        $initialNotes = $reportMode === 'anonymous'
            ? 'Laporan anonim berhasil dikirim oleh pelapor.'
            : 'Laporan teridentifikasi berhasil dikirim oleh pelapor.';

        $insertHistoryStmt = $pdo->prepare(
            'INSERT INTO status_histories (id_report, status, changed_by, notes)
             VALUES (:id_report, :status, :changed_by, :notes)'
        );
        $insertHistoryStmt->execute([
            'id_report' => $reportId,
            'status' => 'submitted',
            'changed_by' => $userId,
            'notes' => $initialNotes,
        ]);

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
            'qr_token' => $qrToken,
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

/**
 * Menyaring field form yang aman untuk disimpan sebagai old input pada flash session.
 *
 * @return array<string, string>
 */
function report_extract_old_input(array $input): array
{
    $allowedFields = [
        'report_mode',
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
 * Entry point pemrosesan HTTP POST untuk pengiriman laporan.
 */
function report_handle_request(): void
{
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
        error_log('Report submission DB connection failed: ' . $exception->getMessage());
        $_SESSION['report_form_errors'] = [
            '_general' => 'Layanan database sedang tidak tersedia. Silakan coba beberapa saat lagi.',
        ];
        $_SESSION['report_form_old'] = report_extract_old_input($rawInput);
        report_redirect_to('report-form');
    }

    $validation = report_validate_submission($rawInput, $pdo);

    if (!$validation['valid']) {
        $_SESSION['report_form_errors'] = $validation['errors'];
        $_SESSION['report_form_old'] = report_extract_old_input($rawInput);
        report_redirect_to('report-form');
    }

    try {
        $result = report_store_submission($pdo, $validation['payload']);
    } catch (Throwable $exception) {
        error_log('Report submission transaction failed: ' . $exception->getMessage());
        $_SESSION['report_form_errors'] = [
            '_general' => 'Terjadi kesalahan saat menyimpan laporan. Silakan coba kembali.',
        ];
        $_SESSION['report_form_old'] = report_extract_old_input($rawInput);
        report_redirect_to('report-form');
    }

    unset($_SESSION['report_form_errors'], $_SESSION['report_form_old']);

    $_SESSION['report_submission_result'] = $result;

    $targetPage = $result['report_mode'] === 'identified' ? 'berhasil-identitas' : 'berhasil';
    report_redirect_to($targetPage);
}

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
