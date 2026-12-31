<?php

/**
 * Handler manajemen kategori edukasi (Admin create/update/delete).
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

function education_category_mgmt_redirect(string $page, array $extraParams = []): void
{
    if ($page === 'manajemen-konten' && !isset($extraParams['tab'])) {
        $extraParams['tab'] = 'education';
    }
    $basePath = tracking_project_base_path();
    $params = array_merge(['page' => $page], $extraParams);
    header('Location: ' . $basePath . '/index.php?' . http_build_query($params), true, 302);
    exit;
}

function education_category_mgmt_handle_request(): void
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
    if ($action === 'create_education_category') {
        education_category_mgmt_save(false);
        return;
    }
    if ($action === 'update_education_category') {
        education_category_mgmt_save(true);
        return;
    }
    if ($action === 'delete_education_category') {
        education_category_mgmt_delete();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

function education_category_mgmt_save(bool $isUpdate): void
{
    $input = post_all();
    $rawId = $input['id_edu_category'] ?? null;
    if ($isUpdate && !is_valid_int($rawId, 1)) {
        $_SESSION['education_category_mgmt_error'] = 'ID kategori edukasi tidak valid.';
        education_category_mgmt_redirect('manajemen-konten');
    }
    $categoryId = $isUpdate ? (int) $rawId : null;

    $validation = validate_request(
        $input,
        [
            'category_name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['string', 'max:255'],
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
        $_SESSION['education_category_mgmt_errors'] = $validation['errors'];
        $_SESSION['education_category_mgmt_old'] = $old;
        education_category_mgmt_redirect('form-kategori-edukasi', $formParams);
    }

    try {
        $pdo = getDBConnection();
        if ($isUpdate) {
            $exists = $pdo->prepare(
                'SELECT 1 FROM education_categories WHERE id_edu_category = :id LIMIT 1'
            );
            $exists->execute(['id' => $categoryId]);
            if ($exists->fetchColumn() === false) {
                $_SESSION['education_category_mgmt_error'] = 'Kategori edukasi tidak ditemukan.';
                education_category_mgmt_redirect('manajemen-konten');
            }
        }

        $duplicateSql = 'SELECT 1 FROM education_categories WHERE category_name = :category_name';
        $duplicateParams = ['category_name' => $old['category_name']];
        if ($isUpdate) {
            $duplicateSql .= ' AND id_edu_category <> :id_edu_category';
            $duplicateParams['id_edu_category'] = $categoryId;
        }
        $duplicateCheck = $pdo->prepare($duplicateSql . ' LIMIT 1');
        $duplicateCheck->execute($duplicateParams);
        if ($duplicateCheck->fetchColumn() !== false) {
            $_SESSION['education_category_mgmt_errors'] = [
                'category_name' => 'Nama kategori edukasi tersebut sudah digunakan.',
            ];
            $_SESSION['education_category_mgmt_old'] = $old;
            education_category_mgmt_redirect('form-kategori-edukasi', $formParams);
        }

        if ($isUpdate) {
            $stmt = $pdo->prepare(
                'UPDATE education_categories
                 SET category_name = :category_name, description = :description
                 WHERE id_edu_category = :id_edu_category'
            );
            $stmt->execute([
                'category_name' => $old['category_name'],
                'description' => $old['description'] !== '' ? $old['description'] : null,
                'id_edu_category' => $categoryId,
            ]);
            $_SESSION['education_category_mgmt_success'] = 'Kategori edukasi berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO education_categories (category_name, description)
                 VALUES (:category_name, :description)'
            );
            $stmt->execute([
                'category_name' => $old['category_name'],
                'description' => $old['description'] !== '' ? $old['description'] : null,
            ]);
            $_SESSION['education_category_mgmt_success'] = 'Kategori edukasi berhasil ditambahkan.';
        }

        unset($_SESSION['education_category_mgmt_errors'], $_SESSION['education_category_mgmt_old']);
        education_category_mgmt_redirect('manajemen-konten');
    } catch (Throwable $exception) {
        error_log(($isUpdate ? 'Update' : 'Create') . ' education category failed: ' . $exception->getMessage());
        $_SESSION['education_category_mgmt_errors'] = [
            '_general' => 'Gagal menyimpan kategori edukasi. Silakan coba lagi.',
        ];
        $_SESSION['education_category_mgmt_old'] = $old;
        education_category_mgmt_redirect('form-kategori-edukasi', $formParams);
    }
}

function education_category_mgmt_delete(): void
{
    $rawId = post_input('id_edu_category');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['education_category_mgmt_error'] = 'ID kategori edukasi tidak valid.';
        education_category_mgmt_redirect('manajemen-konten');
    }
    $categoryId = (int) $rawId;

    try {
        $pdo = getDBConnection();
        $exists = $pdo->prepare(
            'SELECT 1 FROM education_categories WHERE id_edu_category = :id LIMIT 1'
        );
        $exists->execute(['id' => $categoryId]);
        if ($exists->fetchColumn() === false) {
            $_SESSION['education_category_mgmt_error'] = 'Kategori edukasi tidak ditemukan.';
            education_category_mgmt_redirect('manajemen-konten');
        }

        $contentCheck = $pdo->prepare(
            'SELECT COUNT(*) FROM education_contents WHERE id_edu_category = :id_edu_category'
        );
        $contentCheck->execute(['id_edu_category' => $categoryId]);
        if ((int) $contentCheck->fetchColumn() > 0) {
            $_SESSION['education_category_mgmt_error'] = 'Kategori edukasi tidak dapat dihapus karena masih digunakan oleh artikel.';
            education_category_mgmt_redirect('manajemen-konten');
        }

        $delete = $pdo->prepare(
            'DELETE FROM education_categories WHERE id_edu_category = :id_edu_category'
        );
        $delete->execute(['id_edu_category' => $categoryId]);
        $_SESSION['education_category_mgmt_success'] = 'Kategori edukasi berhasil dihapus.';
    } catch (PDOException $exception) {
        error_log('Delete education category failed: ' . $exception->getMessage());
        $_SESSION['education_category_mgmt_error'] = (string) $exception->getCode() === '23000'
            ? 'Kategori edukasi tidak dapat dihapus karena masih digunakan oleh artikel.'
            : 'Gagal menghapus kategori edukasi. Silakan coba lagi.';
    } catch (Throwable $exception) {
        error_log('Delete education category failed: ' . $exception->getMessage());
        $_SESSION['education_category_mgmt_error'] = 'Gagal menghapus kategori edukasi. Silakan coba lagi.';
    }

    education_category_mgmt_redirect('manajemen-konten');
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    education_category_mgmt_handle_request();
}
