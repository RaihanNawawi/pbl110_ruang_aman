<?php

/**
 * Handler Manajemen Pengguna (Admin CRUD dan edit profil sendiri)
 * RuangAman — PHP Native Procedural & PDO
 *
 * Mendukung aksi HTTP POST dengan proteksi CSRF dan RBAC (khusus Admin):
 * - create_user   : Membuat akun baru (Admin / Satgas / Pelapor) dengan password di-hash.
 * - update_user   : Memperbarui nama, email, role, NIM/NIP, status, dan (opsional) password.
 * - update_profile: Memperbarui data profil akun yang sedang login.
 * - delete_user   : Menghapus akun yang tidak sedang digunakan dalam riwayat penanganan.
 * - toggle_status : Mengaktifkan atau menonaktifkan akun pengguna.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

function user_mgmt_redirect(string $page, array $extraParams = []): void
{
    $basePath = tracking_project_base_path();
    $params = array_merge(['page' => $page], $extraParams);
    header('Location: ' . $basePath . '/index.php?' . http_build_query($params), true, 302);
    exit;
}

function user_mgmt_handle_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    start_session();
    csrf_require_valid_request();

    $action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : '';

    if ($action === 'update_profile') {
        require_role(
            ['Admin', 'Satgas', 'Pelapor'],
            tracking_project_base_path() . '/index.php?page=login'
        );
        user_mgmt_update_profile();
        return;
    }

    require_role('Admin', tracking_project_base_path() . '/index.php?page=login-admin');

    if ($action === 'create_user') {
        user_mgmt_create();
        return;
    }

    if ($action === 'update_user') {
        user_mgmt_update();
        return;
    }

    if ($action === 'delete_user') {
        user_mgmt_delete();
        return;
    }

    if ($action === 'toggle_status') {
        user_mgmt_toggle_status();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

function user_mgmt_create(): void
{
    $input = post_all();
    $validation = validate_request(
        $input,
        [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100'],
            'id_role' => ['required', 'int'],
            'identity_number' => ['string', 'max:50'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'account_status' => ['required', 'string', 'in:active,inactive'],
        ],
        [
            'name' => 'Nama lengkap',
            'email' => 'Email',
            'id_role' => 'Role',
            'identity_number' => 'NIM / NIP',
            'password' => 'Password',
            'account_status' => 'Status akun',
        ]
    );

    $old = [
        'name' => is_string($input['name'] ?? null) ? trim($input['name']) : '',
        'email' => is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '',
        'id_role' => is_string($input['id_role'] ?? null) ? trim($input['id_role']) : '',
        'identity_number' => is_string($input['identity_number'] ?? null) ? trim($input['identity_number']) : '',
        'account_status' => is_string($input['account_status'] ?? null) ? trim($input['account_status']) : 'active',
    ];

    if (!$validation['valid']) {
        $_SESSION['user_mgmt_errors'] = $validation['errors'];
        $_SESSION['user_mgmt_old'] = $old;
        user_mgmt_redirect('form-pengguna');
    }

    try {
        $pdo = getDBConnection();

        $roleCheck = $pdo->prepare('SELECT 1 FROM roles WHERE id_role = :id_role LIMIT 1');
        $roleCheck->execute(['id_role' => (int) $old['id_role']]);
        if ($roleCheck->fetchColumn() === false) {
            $_SESSION['user_mgmt_errors'] = ['id_role' => 'Role yang dipilih tidak valid.'];
            $_SESSION['user_mgmt_old'] = $old;
            user_mgmt_redirect('form-pengguna');
        }

        $emailCheck = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $emailCheck->execute(['email' => $old['email']]);
        if ($emailCheck->fetchColumn() !== false) {
            $_SESSION['user_mgmt_errors'] = ['email' => 'Email tersebut sudah terdaftar.'];
            $_SESSION['user_mgmt_old'] = $old;
            user_mgmt_redirect('form-pengguna');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (id_role, name, email, password, identity_number, account_status)
             VALUES (:id_role, :name, :email, :password, :identity_number, :account_status)'
        );
        $stmt->execute([
            'id_role' => (int) $old['id_role'],
            'name' => $old['name'],
            'email' => $old['email'],
            'password' => password_hash((string) $input['password'], PASSWORD_DEFAULT),
            'identity_number' => $old['identity_number'] !== '' ? $old['identity_number'] : null,
            'account_status' => $old['account_status'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        $_SESSION['user_mgmt_success'] = 'Pengguna baru berhasil ditambahkan.';
        user_mgmt_redirect('detail-pengguna', ['id' => $newId]);
    } catch (Throwable $exception) {
        error_log('Create user failed: ' . $exception->getMessage());
        $_SESSION['user_mgmt_errors'] = ['_general' => 'Gagal menyimpan pengguna baru.'];
        $_SESSION['user_mgmt_old'] = $old;
        user_mgmt_redirect('form-pengguna');
    }
}

function user_mgmt_update_profile(): void
{
    $input = post_all();
    $user = get_authenticated_user();
    $userId = (int) ($user['id_user'] ?? 0);
    $newPasswordProvided = is_filled($input['password'] ?? null);

    $rules = [
        'name' => ['required', 'string', 'min:2', 'max:100'],
        'email' => ['required', 'string', 'email', 'max:100'],
        'identity_number' => ['string', 'max:50'],
        'password' => ['string', 'min:8', 'max:100'],
        'current_password' => ['string', 'max:100'],
        'confirm_password' => ['string', 'max:100'],
    ];

    if ($newPasswordProvided) {
        $rules['current_password'][] = 'required';
        $rules['confirm_password'][] = 'required';
    }

    $validation = validate_request($input, $rules, [
        'name' => 'Nama lengkap',
        'email' => 'Email',
        'identity_number' => 'NIM / NIP',
        'password' => 'Password baru',
        'current_password' => 'Password saat ini',
        'confirm_password' => 'Konfirmasi password baru',
    ]);

    $old = [
        'name' => is_string($input['name'] ?? null) ? trim($input['name']) : '',
        'email' => is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '',
        'identity_number' => is_string($input['identity_number'] ?? null)
            ? trim($input['identity_number'])
            : '',
    ];

    if (!$validation['valid']) {
        $_SESSION['user_mgmt_errors'] = $validation['errors'];
        $_SESSION['user_mgmt_old'] = $old;
        user_mgmt_redirect('edit-profil');
    }

    $newPassword = $newPasswordProvided && is_string($input['password'] ?? null)
        ? $input['password']
        : '';
    $currentPassword = is_string($input['current_password'] ?? null)
        ? $input['current_password']
        : '';
    $confirmPassword = is_string($input['confirm_password'] ?? null)
        ? $input['confirm_password']
        : '';

    if ($newPasswordProvided && !hash_equals($newPassword, $confirmPassword)) {
        $_SESSION['user_mgmt_errors'] = ['confirm_password' => 'Konfirmasi password baru tidak cocok.'];
        $_SESSION['user_mgmt_old'] = $old;
        user_mgmt_redirect('edit-profil');
    }

    $email = $old['email'];
    $name = $old['name'];
    $identityNumber = $old['identity_number'];

    try {
        $pdo = getDBConnection();
        $pdo->beginTransaction();

        $currentUserStatement = $pdo->prepare(
            'SELECT u.password, u.account_status, r.role_name
             FROM users u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE u.id_user = :id_user
             FOR UPDATE'
        );
        $currentUserStatement->execute(['id_user' => $userId]);
        $currentUser = $currentUserStatement->fetch();

        if (
            !$currentUser
            || (string) $currentUser['account_status'] !== 'active'
            || strcasecmp((string) $currentUser['role_name'], (string) ($user['role'] ?? '')) !== 0
        ) {
            $pdo->rollBack();
            unset($_SESSION['user']);
            $_SESSION['auth_error'] = 'Akun tidak lagi aktif. Silakan masuk kembali.';
            user_mgmt_redirect('login');
        }

        $emailCheck = $pdo->prepare(
            'SELECT 1 FROM users WHERE email = :email AND id_user <> :id_user LIMIT 1'
        );
        $emailCheck->execute(['email' => $email, 'id_user' => $userId]);
        if ($emailCheck->fetchColumn() !== false) {
            $pdo->rollBack();
            $_SESSION['user_mgmt_errors'] = ['email' => 'Email sudah digunakan oleh pengguna lain.'];
            $_SESSION['user_mgmt_old'] = $old;
            user_mgmt_redirect('edit-profil');
        }

        if ($newPasswordProvided) {
            $storedPassword = $currentUser['password'] ?? null;
            if (!is_string($storedPassword) || !password_verify($currentPassword, $storedPassword)) {
                $pdo->rollBack();
                $_SESSION['user_mgmt_errors'] = ['current_password' => 'Password saat ini tidak sesuai.'];
                $_SESSION['user_mgmt_old'] = $old;
                user_mgmt_redirect('edit-profil');
            }

            if (password_verify($newPassword, $storedPassword)) {
                $pdo->rollBack();
                $_SESSION['user_mgmt_errors'] = ['password' => 'Password baru harus berbeda dari password saat ini.'];
                $_SESSION['user_mgmt_old'] = $old;
                user_mgmt_redirect('edit-profil');
            }

            $updateStatement = $pdo->prepare(
                'UPDATE users
                 SET name = :name,
                     email = :email,
                     identity_number = :identity_number,
                     password = :password
                 WHERE id_user = :id_user'
            );
            $updateStatement->execute([
                'name' => $name,
                'email' => $email,
                'identity_number' => $identityNumber !== '' ? $identityNumber : null,
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                'id_user' => $userId,
            ]);
        } else {
            $updateStatement = $pdo->prepare(
                'UPDATE users
                 SET name = :name,
                     email = :email,
                     identity_number = :identity_number
                 WHERE id_user = :id_user'
            );
            $updateStatement->execute([
                'name' => $name,
                'email' => $email,
                'identity_number' => $identityNumber !== '' ? $identityNumber : null,
                'id_user' => $userId,
            ]);
        }

        $pdo->commit();
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['identity_number'] = $identityNumber;

        if ($newPasswordProvided && !session_regenerate_id(true)) {
            error_log('Failed to regenerate session after profile password change.');
            $_SESSION = [];
            session_destroy();
            http_response_code(500);
            exit('Profil diperbarui, tetapi sesi tidak dapat diamankan. Silakan masuk kembali.');
        }

        $_SESSION['profile_update_success'] = 'Profil berhasil diperbarui.';
        user_mgmt_redirect('dashboard');
    } catch (RuntimeException | PDOException $exception) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Update profile failed: ' . $exception->getMessage());
        $_SESSION['user_mgmt_errors'] = ['_general' => 'Gagal memperbarui profil. Silakan coba lagi.'];
        $_SESSION['user_mgmt_old'] = $old;
        user_mgmt_redirect('edit-profil');
    }
}

function user_mgmt_update(): void
{
    $input = post_all();
    $rawId = $input['id_user'] ?? null;
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['user_mgmt_error'] = 'ID pengguna tidak valid.';
        user_mgmt_redirect('manajemen-pengguna');
    }
    $userId = (int) $rawId;

    $rules = [
        'name' => ['required', 'string', 'min:2', 'max:100'],
        'email' => ['required', 'string', 'email', 'max:100'],
        'id_role' => ['required', 'int'],
        'identity_number' => ['string', 'max:50'],
        'account_status' => ['required', 'string', 'in:active,inactive'],
    ];
    if (is_filled($input['password'] ?? null)) {
        $rules['password'] = ['string', 'min:6', 'max:100'];
    }

    $validation = validate_request($input, $rules, [
        'name' => 'Nama lengkap',
        'email' => 'Email',
        'id_role' => 'Role',
        'identity_number' => 'NIM / NIP',
        'password' => 'Password baru',
        'account_status' => 'Status akun',
    ]);

    if (!$validation['valid']) {
        $_SESSION['user_mgmt_errors'] = $validation['errors'];
        user_mgmt_redirect('form-pengguna', ['id' => $userId]);
    }

    $name = trim((string) $input['name']);
    $email = strtolower(trim((string) $input['email']));
    $roleId = (int) $input['id_role'];
    $identityNumber = is_string($input['identity_number'] ?? null) ? trim($input['identity_number']) : '';
    $accountStatus = trim((string) $input['account_status']);

    $currentAdmin = get_authenticated_user();
    if ($currentAdmin !== null && (int) $currentAdmin['id_user'] === $userId && $accountStatus !== 'active') {
        $_SESSION['user_mgmt_errors'] = ['account_status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'];
        user_mgmt_redirect('form-pengguna', ['id' => $userId]);
    }

    try {
        $pdo = getDBConnection();

        $emailCheck = $pdo->prepare('SELECT 1 FROM users WHERE email = :email AND id_user <> :id_user LIMIT 1');
        $emailCheck->execute(['email' => $email, 'id_user' => $userId]);
        if ($emailCheck->fetchColumn() !== false) {
            $_SESSION['user_mgmt_errors'] = ['email' => 'Email sudah digunakan oleh pengguna lain.'];
            user_mgmt_redirect('form-pengguna', ['id' => $userId]);
        }

        if (is_filled($input['password'] ?? null)) {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET id_role = :id_role,
                     name = :name,
                     email = :email,
                     password = :password,
                     identity_number = :identity_number,
                     account_status = :account_status
                 WHERE id_user = :id_user'
            );
            $stmt->execute([
                'id_role' => $roleId,
                'name' => $name,
                'email' => $email,
                'password' => password_hash((string) $input['password'], PASSWORD_DEFAULT),
                'identity_number' => $identityNumber !== '' ? $identityNumber : null,
                'account_status' => $accountStatus,
                'id_user' => $userId,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET id_role = :id_role,
                     name = :name,
                     email = :email,
                     identity_number = :identity_number,
                     account_status = :account_status
                 WHERE id_user = :id_user'
            );
            $stmt->execute([
                'id_role' => $roleId,
                'name' => $name,
                'email' => $email,
                'identity_number' => $identityNumber !== '' ? $identityNumber : null,
                'account_status' => $accountStatus,
                'id_user' => $userId,
            ]);
        }

        $_SESSION['user_mgmt_success'] = 'Data pengguna berhasil diperbarui.';
        user_mgmt_redirect('detail-pengguna', ['id' => $userId]);
    } catch (Throwable $exception) {
        error_log('Update user failed: ' . $exception->getMessage());
        $_SESSION['user_mgmt_errors'] = ['_general' => 'Gagal memperbarui data pengguna.'];
        user_mgmt_redirect('form-pengguna', ['id' => $userId]);
    }
}

function user_mgmt_delete(): void
{
    $rawId = post_input('id_user');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['user_mgmt_error'] = 'ID pengguna tidak valid.';
        user_mgmt_redirect('manajemen-pengguna');
    }
    $userId = (int) $rawId;

    $currentAdmin = get_authenticated_user();
    if ($currentAdmin !== null && (int) $currentAdmin['id_user'] === $userId) {
        $_SESSION['user_mgmt_error'] = 'Anda tidak dapat menghapus akun yang sedang digunakan.';
        user_mgmt_redirect('manajemen-pengguna');
    }

    try {
        $pdo = getDBConnection();
        $userCheck = $pdo->prepare('SELECT 1 FROM users WHERE id_user = :id_user LIMIT 1');
        $userCheck->execute(['id_user' => $userId]);
        if ($userCheck->fetchColumn() === false) {
            $_SESSION['user_mgmt_error'] = 'Pengguna tidak ditemukan.';
            user_mgmt_redirect('manajemen-pengguna');
        }

        $historyCheck = $pdo->prepare(
            'SELECT
                EXISTS(SELECT 1 FROM assignments WHERE id_assignee = :assignee_id) AS is_assignee,
                EXISTS(SELECT 1 FROM assignments WHERE assigned_by = :assigner_id) AS is_assigner,
                EXISTS(SELECT 1 FROM report_verifications WHERE verified_by = :verifier_id) AS is_verifier'
        );
        $historyCheck->execute([
            'assignee_id' => $userId,
            'assigner_id' => $userId,
            'verifier_id' => $userId,
        ]);
        $hasCaseHistory = $historyCheck->fetch(PDO::FETCH_ASSOC);
        if (
            (int) ($hasCaseHistory['is_assignee'] ?? 0) === 1
            || (int) ($hasCaseHistory['is_assigner'] ?? 0) === 1
            || (int) ($hasCaseHistory['is_verifier'] ?? 0) === 1
        ) {
            $_SESSION['user_mgmt_error'] = 'Pengguna tidak dapat dihapus karena tercatat dalam riwayat penugasan atau verifikasi kasus. Nonaktifkan akun sebagai gantinya.';
            user_mgmt_redirect('manajemen-pengguna');
        }

        $deleteStmt = $pdo->prepare('DELETE FROM users WHERE id_user = :id_user');
        $deleteStmt->execute(['id_user' => $userId]);
        if ($deleteStmt->rowCount() !== 1) {
            $_SESSION['user_mgmt_error'] = 'Pengguna tidak ditemukan.';
            user_mgmt_redirect('manajemen-pengguna');
        }

        $_SESSION['user_mgmt_success'] = 'Pengguna berhasil dihapus.';
    } catch (PDOException $exception) {
        error_log('Delete user failed: ' . $exception->getMessage());
        $_SESSION['user_mgmt_error'] = (string) $exception->getCode() === '23000'
            ? 'Pengguna tidak dapat dihapus karena masih terkait dengan data lain.'
            : 'Gagal menghapus pengguna. Silakan coba lagi.';
    } catch (Throwable $exception) {
        error_log('Delete user failed: ' . $exception->getMessage());
        $_SESSION['user_mgmt_error'] = 'Gagal menghapus pengguna. Silakan coba lagi.';
    }

    user_mgmt_redirect('manajemen-pengguna');
}

function user_mgmt_toggle_status(): void
{
    $rawId = post_input('id_user');
    $newStatus = is_string(post_input('account_status')) ? trim((string) post_input('account_status')) : '';

    if (!is_valid_int($rawId, 1) || !in_array($newStatus, ['active', 'inactive'], true)) {
        $_SESSION['user_mgmt_error'] = 'Permintaan perubahan status tidak valid.';
        user_mgmt_redirect('manajemen-pengguna');
    }

    $userId = (int) $rawId;
    $currentAdmin = get_authenticated_user();
    if ($currentAdmin !== null && (int) $currentAdmin['id_user'] === $userId && $newStatus !== 'active') {
        $_SESSION['user_mgmt_error'] = 'Anda tidak dapat menonaktifkan akun Anda sendiri.';
        user_mgmt_redirect('detail-pengguna', ['id' => $userId]);
    }

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('UPDATE users SET account_status = :status WHERE id_user = :id_user');
        $stmt->execute([
            'status' => $newStatus,
            'id_user' => $userId,
        ]);
        $_SESSION['user_mgmt_success'] = $newStatus === 'active'
            ? 'Akun pengguna berhasil diaktifkan.'
            : 'Akun pengguna berhasil dinonaktifkan.';
    } catch (Throwable $exception) {
        error_log('Toggle user status failed: ' . $exception->getMessage());
        $_SESSION['user_mgmt_error'] = 'Gagal mengubah status akun.';
    }

    user_mgmt_redirect('detail-pengguna', ['id' => $userId]);
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    !defined('USER_MGMT_NO_EXECUTE')
    && PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    user_mgmt_handle_request();
}
