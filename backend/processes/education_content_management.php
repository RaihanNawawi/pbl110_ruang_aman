<?php

/**
 * Handler manajemen artikel edukasi (Admin create/update/delete).
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/education_thumbnail.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

function education_content_mgmt_redirect(string $page, array $extraParams = []): void
{
    if ($page === 'manajemen-konten' && !isset($extraParams['tab'])) {
        $extraParams['tab'] = 'education';
    }
    $basePath = tracking_project_base_path();
    $params = array_merge(['page' => $page], $extraParams);
    header('Location: ' . $basePath . '/index.php?' . http_build_query($params), true, 302);
    exit;
}

function education_content_mgmt_handle_request(): void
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
    if ($action === 'create_education_content') {
        education_content_mgmt_save(false);
        return;
    }
    if ($action === 'update_education_content') {
        education_content_mgmt_save(true);
        return;
    }
    if ($action === 'delete_education_content') {
        education_content_mgmt_delete();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

function education_content_mgmt_save(bool $isUpdate): void
{
    $input = post_all();
    $rawId = $input['id_content'] ?? null;
    if ($isUpdate && !is_valid_int($rawId, 1)) {
        $_SESSION['education_content_mgmt_error'] = 'ID artikel tidak valid.';
        education_content_mgmt_redirect('manajemen-konten');
    }
    $contentId = $isUpdate ? (int) $rawId : null;

    $validation = validate_request(
        $input,
        [
            'id_edu_category' => ['required', 'int'],
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'slug' => ['required', 'string', 'min:1', 'max:200'],
            'content' => ['required', 'string', 'max:16000'],
            'status' => ['required', 'in:draft,published,archived'],
        ],
        [
            'id_edu_category' => 'Kategori edukasi',
            'title' => 'Judul',
            'slug' => 'Slug',
            'content' => 'Isi artikel',
            'status' => 'Status artikel',
        ]
    );

    $old = [
        'id_edu_category' => is_string($input['id_edu_category'] ?? null)
            ? trim($input['id_edu_category'])
            : '',
        'title' => is_string($input['title'] ?? null) ? trim($input['title']) : '',
        'slug' => is_string($input['slug'] ?? null) ? strtolower(trim($input['slug'])) : '',
        'content' => is_string($input['content'] ?? null) ? trim($input['content']) : '',
        'remove_thumbnail' => ($input['remove_thumbnail'] ?? null) === '1' ? '1' : '',
        'status' => is_string($input['status'] ?? null) ? trim($input['status']) : 'draft',
    ];
    $formParams = $isUpdate ? ['id' => $contentId] : [];

    if ($old['slug'] !== '' && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $old['slug']) !== 1) {
        $validation['errors']['slug'] = 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.';
    }

    $thumbnailUpload = null;
    if (array_key_exists('thumbnail', $_FILES)) {
        try {
            $thumbnailUpload = education_thumbnail_validate_upload($_FILES['thumbnail']);
        } catch (InvalidArgumentException $exception) {
            $validation['errors']['thumbnail'] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Validate education thumbnail upload failed: ' . $exception->getMessage());
            $_SESSION['education_content_mgmt_errors'] = [
                '_general' => 'Gagal memeriksa file thumbnail. Silakan coba lagi.',
            ];
            $_SESSION['education_content_mgmt_old'] = $old;
            education_content_mgmt_redirect('form-edukasi-artikel', $formParams);
        }
    }
    $validation['valid'] = count($validation['errors']) === 0;

    if (!$validation['valid']) {
        $_SESSION['education_content_mgmt_errors'] = $validation['errors'];
        $_SESSION['education_content_mgmt_old'] = $old;
        education_content_mgmt_redirect('form-edukasi-artikel', $formParams);
    }

    $newThumbnailPath = null;
    $previousThumbnailPath = null;
    $databaseSaved = false;

    try {
        $pdo = getDBConnection();

        if (!is_valid_int($old['id_edu_category'], 1)) {
            $_SESSION['education_content_mgmt_errors'] = [
                'id_edu_category' => 'Pilih kategori edukasi yang valid.',
            ];
            $_SESSION['education_content_mgmt_old'] = $old;
            education_content_mgmt_redirect('form-edukasi-artikel', $formParams);
        }
        $categoryCheck = $pdo->prepare(
            'SELECT 1 FROM education_categories WHERE id_edu_category = :id_edu_category LIMIT 1'
        );
        $categoryCheck->execute(['id_edu_category' => (int) $old['id_edu_category']]);
        if ($categoryCheck->fetchColumn() === false) {
            $_SESSION['education_content_mgmt_errors'] = [
                'id_edu_category' => 'Kategori edukasi tidak ditemukan.',
            ];
            $_SESSION['education_content_mgmt_old'] = $old;
            education_content_mgmt_redirect('form-edukasi-artikel', $formParams);
        }

        $currentContent = null;
        if ($isUpdate) {
            $contentCheck = $pdo->prepare(
                'SELECT status, published_at, thumbnail
                 FROM education_contents
                 WHERE id_content = :id_content
                 LIMIT 1'
            );
            $contentCheck->execute(['id_content' => $contentId]);
            $currentContent = $contentCheck->fetch() ?: null;
            if ($currentContent === null) {
                $_SESSION['education_content_mgmt_error'] = 'Artikel edukasi tidak ditemukan.';
                education_content_mgmt_redirect('manajemen-konten');
            }
            $previousThumbnailPath = is_string($currentContent['thumbnail'] ?? null)
                ? $currentContent['thumbnail']
                : null;
        }

        $duplicateSql = 'SELECT 1 FROM education_contents WHERE slug = :slug';
        $duplicateParams = ['slug' => $old['slug']];
        if ($isUpdate) {
            $duplicateSql .= ' AND id_content <> :id_content';
            $duplicateParams['id_content'] = $contentId;
        }
        $duplicateCheck = $pdo->prepare($duplicateSql . ' LIMIT 1');
        $duplicateCheck->execute($duplicateParams);
        if ($duplicateCheck->fetchColumn() !== false) {
            $_SESSION['education_content_mgmt_errors'] = ['slug' => 'Slug tersebut sudah digunakan artikel lain.'];
            $_SESSION['education_content_mgmt_old'] = $old;
            education_content_mgmt_redirect('form-edukasi-artikel', $formParams);
        }

        $currentUser = get_authenticated_user();
        $createdBy = $currentUser['id_user'] ?? null;
        if (!$isUpdate && !is_valid_int($createdBy, 1)) {
            $_SESSION['education_content_mgmt_error'] = 'Identitas Admin tidak valid. Silakan masuk kembali.';
            education_content_mgmt_redirect('manajemen-konten');
        }

        $publishedAt = null;
        if ($old['status'] === 'published') {
            $publishedAt = $currentContent['published_at'] ?? null;
            if ($publishedAt === null) {
                $publishedAt = $pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
            }
        } elseif ($old['status'] === 'archived' && $isUpdate) {
            $publishedAt = $currentContent['published_at'];
        }

        $thumbnailPath = $previousThumbnailPath;
        if ($thumbnailUpload !== null) {
            $newThumbnailPath = education_thumbnail_store_upload($thumbnailUpload);
            $thumbnailPath = $newThumbnailPath;
        } elseif ($isUpdate && $old['remove_thumbnail'] === '1') {
            $thumbnailPath = null;
        }

        $values = [
            'id_edu_category' => (int) $old['id_edu_category'],
            'title' => $old['title'],
            'slug' => $old['slug'],
            'content' => $old['content'],
            'thumbnail' => $thumbnailPath,
            'status' => $old['status'],
            'published_at' => $publishedAt,
        ];

        if ($isUpdate) {
            $stmt = $pdo->prepare(
                'UPDATE education_contents
                 SET id_edu_category = :id_edu_category,
                     title = :title,
                     slug = :slug,
                     content = :content,
                     thumbnail = :thumbnail,
                     status = :status,
                     published_at = :published_at
                 WHERE id_content = :id_content'
            );
            $stmt->execute($values + ['id_content' => $contentId]);
            $databaseSaved = true;
            $_SESSION['education_content_mgmt_success'] = 'Artikel edukasi berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO education_contents
                    (id_edu_category, created_by, title, slug, content, thumbnail, status, published_at)
                 VALUES
                    (:id_edu_category, :created_by, :title, :slug, :content, :thumbnail, :status, :published_at)'
            );
            $stmt->execute($values + ['created_by' => (int) $createdBy]);
            $databaseSaved = true;
            $_SESSION['education_content_mgmt_success'] = 'Artikel edukasi berhasil ditambahkan.';
        }

        unset($_SESSION['education_content_mgmt_errors'], $_SESSION['education_content_mgmt_old']);
        if (
            $isUpdate
            && $previousThumbnailPath !== $thumbnailPath
            && !education_thumbnail_delete($previousThumbnailPath)
        ) {
            error_log('Could not remove replaced education thumbnail: ' . $previousThumbnailPath);
        }
        education_content_mgmt_redirect('manajemen-konten');
    } catch (Throwable $exception) {
        if (
            !$databaseSaved
            && $newThumbnailPath !== null
            && !education_thumbnail_delete($newThumbnailPath)
        ) {
            error_log('Could not remove failed education thumbnail upload: ' . $newThumbnailPath);
        }
        error_log(($isUpdate ? 'Update' : 'Create') . ' education article failed: ' . $exception->getMessage());
        $_SESSION['education_content_mgmt_errors'] = [
            '_general' => 'Gagal menyimpan artikel edukasi. Silakan coba lagi.',
        ];
        $_SESSION['education_content_mgmt_old'] = $old;
        education_content_mgmt_redirect('form-edukasi-artikel', $formParams);
    }
}

function education_content_mgmt_delete(): void
{
    $rawId = post_input('id_content');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['education_content_mgmt_error'] = 'ID artikel tidak valid.';
        education_content_mgmt_redirect('manajemen-konten');
    }
    $contentId = (int) $rawId;

    try {
        $pdo = getDBConnection();
        $exists = $pdo->prepare(
            'SELECT thumbnail FROM education_contents WHERE id_content = :id_content LIMIT 1'
        );
        $exists->execute(['id_content' => $contentId]);
        $thumbnailPath = $exists->fetchColumn();
        if ($thumbnailPath === false) {
            $_SESSION['education_content_mgmt_error'] = 'Artikel edukasi tidak ditemukan.';
            education_content_mgmt_redirect('manajemen-konten');
        }

        $delete = $pdo->prepare('DELETE FROM education_contents WHERE id_content = :id_content');
        $delete->execute(['id_content' => $contentId]);
        if (
            !education_thumbnail_delete(is_string($thumbnailPath) ? $thumbnailPath : null)
        ) {
            error_log('Could not remove deleted education thumbnail: ' . $thumbnailPath);
        }
        $_SESSION['education_content_mgmt_success'] = 'Artikel edukasi berhasil dihapus.';
    } catch (Throwable $exception) {
        error_log('Delete education article failed: ' . $exception->getMessage());
        $_SESSION['education_content_mgmt_error'] = 'Gagal menghapus artikel edukasi. Silakan coba lagi.';
    }

    education_content_mgmt_redirect('manajemen-konten');
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    education_content_mgmt_handle_request();
}
