<?php

/**
 * Handler manajemen status kasus (Admin create/update/delete).
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

function status_mgmt_redirect(string $page, array $extraParams = []): void
{
    if ($page === 'manajemen-konten' && !isset($extraParams['tab'])) {
        $extraParams['tab'] = 'statuses';
    }
    $basePath = tracking_project_base_path();
    $params = array_merge(['page' => $page], $extraParams);
    header('Location: ' . $basePath . '/index.php?' . http_build_query($params), true, 302);
    exit;
}

function status_mgmt_is_core_name(string $statusName): bool
{
    return in_array(
        strtolower(trim($statusName)),
        ['diterima', 'diverifikasi', 'diproses', 'selesai'],
        true
    );
}

function status_mgmt_handle_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    start_session();
    csrf_require_valid_request();
    require_role('Admin', tracking_project_base_path() . '/index.php?page=login-admin');

    $action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : '';
    if ($action === 'create_status') {
        status_mgmt_save(false);
        return;
    }
    if ($action === 'update_status') {
        status_mgmt_save(true);
        return;
    }
    if ($action === 'delete_status') {
        status_mgmt_delete();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

function status_mgmt_save(bool $isUpdate): void
{
    $input = post_all();
    $rawId = $input['id_status'] ?? null;
    if ($isUpdate && !is_valid_int($rawId, 1)) {
        $_SESSION['status_mgmt_error'] = 'ID status tidak valid.';
        status_mgmt_redirect('manajemen-konten');
    }
    $statusId = $isUpdate ? (int) $rawId : null;

    $validation = validate_request(
        $input,
        [
            'status_name' => ['required', 'string', 'min:2', 'max:50'],
            'description' => ['required', 'string', 'max:5000'],
        ],
        [
            'status_name' => 'Nama status',
            'description' => 'Deskripsi',
        ]
    );

    $old = [
        'status_name' => is_string($input['status_name'] ?? null) ? trim($input['status_name']) : '',
        'description' => is_string($input['description'] ?? null) ? trim($input['description']) : '',
    ];
    $formParams = $isUpdate ? ['id' => $statusId] : [];

    if (!$validation['valid']) {
        $_SESSION['status_mgmt_errors'] = $validation['errors'];
        $_SESSION['status_mgmt_old'] = $old;
        status_mgmt_redirect('form-status-kasus', $formParams);
    }

    try {
        $pdo = getDBConnection();

        if ($isUpdate) {
            $statusCheck = $pdo->prepare(
                'SELECT status_name FROM status WHERE id_status = :id_status LIMIT 1'
            );
            $statusCheck->execute(['id_status' => $statusId]);
            $currentName = $statusCheck->fetchColumn();
            if ($currentName === false) {
                $_SESSION['status_mgmt_error'] = 'Status kasus tidak ditemukan.';
                status_mgmt_redirect('manajemen-konten');
            }
            $currentName = (string) $currentName;
            if (status_mgmt_is_core_name($currentName) && strcasecmp($old['status_name'], $currentName) !== 0) {
                $_SESSION['status_mgmt_errors'] = ['status_name' => 'Nama status inti sistem tidak dapat diubah.'];
                $_SESSION['status_mgmt_old'] = $old;
                status_mgmt_redirect('form-status-kasus', $formParams);
            }
        }

        $duplicateSql = 'SELECT 1 FROM status WHERE status_name = :status_name';
        $duplicateParams = ['status_name' => $old['status_name']];
        if ($isUpdate) {
            $duplicateSql .= ' AND id_status <> :id_status';
            $duplicateParams['id_status'] = $statusId;
        }
        $duplicateCheck = $pdo->prepare($duplicateSql . ' LIMIT 1');
        $duplicateCheck->execute($duplicateParams);
        if ($duplicateCheck->fetchColumn() !== false) {
            $_SESSION['status_mgmt_errors'] = ['status_name' => 'Nama status tersebut sudah digunakan.'];
            $_SESSION['status_mgmt_old'] = $old;
            status_mgmt_redirect('form-status-kasus', $formParams);
        }

        if ($isUpdate) {
            $stmt = $pdo->prepare(
                'UPDATE status
                 SET status_name = :status_name, description = :description
                 WHERE id_status = :id_status'
            );
            $stmt->execute([
                'status_name' => $old['status_name'],
                'description' => $old['description'],
                'id_status' => $statusId,
            ]);
            unset($_SESSION['status_mgmt_errors'], $_SESSION['status_mgmt_old']);
            $_SESSION['status_mgmt_success'] = 'Status kasus berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO status (status_name, description)
                 VALUES (:status_name, :description)'
            );
            $stmt->execute([
                'status_name' => $old['status_name'],
                'description' => $old['description'],
            ]);
            unset($_SESSION['status_mgmt_errors'], $_SESSION['status_mgmt_old']);
            $_SESSION['status_mgmt_success'] = 'Status kasus berhasil ditambahkan.';
        }

        status_mgmt_redirect('manajemen-konten');
    } catch (Throwable $exception) {
        error_log(($isUpdate ? 'Update' : 'Create') . ' case status failed: ' . $exception->getMessage());
        $_SESSION['status_mgmt_errors'] = ['_general' => 'Gagal menyimpan status kasus. Silakan coba lagi.'];
        $_SESSION['status_mgmt_old'] = $old;
        status_mgmt_redirect('form-status-kasus', $formParams);
    }
}

function status_mgmt_delete(): void
{
    $rawId = post_input('id_status');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['status_mgmt_error'] = 'ID status tidak valid.';
        status_mgmt_redirect('manajemen-konten');
    }
    $statusId = (int) $rawId;

    try {
        $pdo = getDBConnection();
        $statusCheck = $pdo->prepare(
            'SELECT status_name FROM status WHERE id_status = :id_status LIMIT 1'
        );
        $statusCheck->execute(['id_status' => $statusId]);
        $statusName = $statusCheck->fetchColumn();
        if ($statusName === false) {
            $_SESSION['status_mgmt_error'] = 'Status kasus tidak ditemukan.';
            status_mgmt_redirect('manajemen-konten');
        }
        if (status_mgmt_is_core_name((string) $statusName)) {
            $_SESSION['status_mgmt_error'] = 'Status inti sistem tidak dapat dihapus.';
            status_mgmt_redirect('manajemen-konten');
        }

        $reportCheck = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE id_status = :id_status');
        $reportCheck->execute(['id_status' => $statusId]);
        if ((int) $reportCheck->fetchColumn() > 0) {
            $_SESSION['status_mgmt_error'] = 'Status tidak dapat dihapus karena masih digunakan oleh laporan.';
            status_mgmt_redirect('manajemen-konten');
        }

        $deleteStmt = $pdo->prepare('DELETE FROM status WHERE id_status = :id_status');
        $deleteStmt->execute(['id_status' => $statusId]);
        $_SESSION['status_mgmt_success'] = 'Status kasus berhasil dihapus.';
    } catch (PDOException $exception) {
        error_log('Delete case status failed: ' . $exception->getMessage());
        $_SESSION['status_mgmt_error'] = (string) $exception->getCode() === '23000'
            ? 'Status tidak dapat dihapus karena masih digunakan oleh laporan.'
            : 'Gagal menghapus status kasus. Silakan coba lagi.';
    } catch (Throwable $exception) {
        error_log('Delete case status failed: ' . $exception->getMessage());
        $_SESSION['status_mgmt_error'] = 'Gagal menghapus status kasus. Silakan coba lagi.';
    }

    status_mgmt_redirect('manajemen-konten');
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    status_mgmt_handle_request();
}
