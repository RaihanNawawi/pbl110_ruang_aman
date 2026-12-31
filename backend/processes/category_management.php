<?php

/**
 * Handler manajemen kategori kasus (Admin create/update/delete).
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

function category_mgmt_redirect(string $page, array $extraParams = []): void
{
    $basePath = tracking_project_base_path();
    $params = array_merge(['page' => $page], $extraParams);
    header('Location: ' . $basePath . '/index.php?' . http_build_query($params), true, 302);
    exit;
}

function category_mgmt_handle_request(): void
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
    if ($action === 'create_category') {
        category_mgmt_save(false);
        return;
    }
    if ($action === 'update_category') {
        category_mgmt_save(true);
        return;
    }
    if ($action === 'delete_category') {
        category_mgmt_delete();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

function category_mgmt_save(bool $isUpdate): void
{
    $input = post_all();
    $rawId = $input['id_category'] ?? null;
    if ($isUpdate && !is_valid_int($rawId, 1)) {
        $_SESSION['category_mgmt_error'] = 'ID kategori tidak valid.';
        category_mgmt_redirect('manajemen-konten');
    }
    $categoryId = $isUpdate ? (int) $rawId : null;

    $validation = validate_request(
        $input,
        [
            'category_name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['string', 'max:5000'],
        ],
        [
            'category_name' => 'Nama kategori',
            'description' => 'Deskripsi',
        ]
    );

    $old = [
        'category_name' => is_string($input['category_name'] ?? null) ? trim($input['category_name']) : '',
        'description' => is_string($input['description'] ?? null) ? trim($input['description']) : '',
    ];
    $formParams = $isUpdate ? ['id' => $categoryId] : [];

    if (!$validation['valid']) {
        $_SESSION['category_mgmt_errors'] = $validation['errors'];
        $_SESSION['category_mgmt_old'] = $old;
        category_mgmt_redirect('form-kategori-kasus', $formParams);
    }

    try {
        $pdo = getDBConnection();

        if ($isUpdate) {
            $categoryCheck = $pdo->prepare('SELECT 1 FROM categories WHERE id_category = :id LIMIT 1');
            $categoryCheck->execute(['id' => $categoryId]);
            if ($categoryCheck->fetchColumn() === false) {
                $_SESSION['category_mgmt_error'] = 'Kategori tidak ditemukan.';
                category_mgmt_redirect('manajemen-konten');
            }
        }

        $duplicateSql = 'SELECT 1 FROM categories WHERE category_name = :category_name';
        $duplicateParams = ['category_name' => $old['category_name']];
        if ($isUpdate) {
            $duplicateSql .= ' AND id_category <> :id_category';
            $duplicateParams['id_category'] = $categoryId;
        }
        $duplicateCheck = $pdo->prepare($duplicateSql . ' LIMIT 1');
        $duplicateCheck->execute($duplicateParams);
        if ($duplicateCheck->fetchColumn() !== false) {
            $_SESSION['category_mgmt_errors'] = ['category_name' => 'Nama kategori tersebut sudah digunakan.'];
            $_SESSION['category_mgmt_old'] = $old;
            category_mgmt_redirect('form-kategori-kasus', $formParams);
        }

        if ($isUpdate) {
            $stmt = $pdo->prepare(
                'UPDATE categories
                 SET category_name = :category_name, description = :description
                 WHERE id_category = :id_category'
            );
            $stmt->execute([
                'category_name' => $old['category_name'],
                'description' => $old['description'] !== '' ? $old['description'] : null,
                'id_category' => $categoryId,
            ]);
            unset($_SESSION['category_mgmt_errors'], $_SESSION['category_mgmt_old']);
            $_SESSION['category_mgmt_success'] = 'Kategori kasus berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO categories (category_name, description)
                 VALUES (:category_name, :description)'
            );
            $stmt->execute([
                'category_name' => $old['category_name'],
                'description' => $old['description'] !== '' ? $old['description'] : null,
            ]);
            unset($_SESSION['category_mgmt_errors'], $_SESSION['category_mgmt_old']);
            $_SESSION['category_mgmt_success'] = 'Kategori kasus berhasil ditambahkan.';
        }

        category_mgmt_redirect('manajemen-konten');
    } catch (Throwable $exception) {
        error_log(($isUpdate ? 'Update' : 'Create') . ' case category failed: ' . $exception->getMessage());
        $_SESSION['category_mgmt_errors'] = ['_general' => 'Gagal menyimpan kategori kasus. Silakan coba lagi.'];
        $_SESSION['category_mgmt_old'] = $old;
        category_mgmt_redirect('form-kategori-kasus', $formParams);
    }
}

function category_mgmt_delete(): void
{
    $rawId = post_input('id_category');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['category_mgmt_error'] = 'ID kategori tidak valid.';
        category_mgmt_redirect('manajemen-konten');
    }
    $categoryId = (int) $rawId;

    try {
        $pdo = getDBConnection();
        $categoryCheck = $pdo->prepare('SELECT 1 FROM categories WHERE id_category = :id LIMIT 1');
        $categoryCheck->execute(['id' => $categoryId]);
        if ($categoryCheck->fetchColumn() === false) {
            $_SESSION['category_mgmt_error'] = 'Kategori tidak ditemukan.';
            category_mgmt_redirect('manajemen-konten');
        }

        $reportCheck = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE id_category = :id_category');
        $reportCheck->execute(['id_category' => $categoryId]);
        if ((int) $reportCheck->fetchColumn() > 0) {
            $_SESSION['category_mgmt_error'] = 'Kategori tidak dapat dihapus karena masih digunakan oleh laporan.';
            category_mgmt_redirect('manajemen-konten');
        }

        $deleteStmt = $pdo->prepare('DELETE FROM categories WHERE id_category = :id_category');
        $deleteStmt->execute(['id_category' => $categoryId]);
        $_SESSION['category_mgmt_success'] = 'Kategori kasus berhasil dihapus.';
    } catch (PDOException $exception) {
        error_log('Delete case category failed: ' . $exception->getMessage());
        $_SESSION['category_mgmt_error'] = (string) $exception->getCode() === '23000'
            ? 'Kategori tidak dapat dihapus karena masih digunakan oleh laporan.'
            : 'Gagal menghapus kategori kasus. Silakan coba lagi.';
    } catch (Throwable $exception) {
        error_log('Delete case category failed: ' . $exception->getMessage());
        $_SESSION['category_mgmt_error'] = 'Gagal menghapus kategori kasus. Silakan coba lagi.';
    }

    category_mgmt_redirect('manajemen-konten');
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    category_mgmt_handle_request();
}
