<?php

function education_thumbnail_validate_upload($file): ?array
{
    if (!is_array($file)) {
        throw new InvalidArgumentException('File thumbnail tidak valid.');
    }

    foreach (['name', 'tmp_name', 'error', 'size'] as $key) {
        if (!array_key_exists($key, $file) || !is_scalar($file[$key])) {
            throw new InvalidArgumentException('Unggah tepat satu file thumbnail.');
        }
    }

    $error = (int) $file['error'];
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        $message = in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Ukuran file thumbnail maksimal 5 MB.'
            : 'File thumbnail gagal diunggah. Silakan coba lagi.';
        throw new InvalidArgumentException($message);
    }

    $temporaryPath = $file['tmp_name'];
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('File thumbnail tidak valid.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ukuran file thumbnail harus lebih dari 0 dan maksimal 5 MB.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        throw new RuntimeException('Tidak dapat memeriksa tipe file thumbnail.');
    }

    $mimeType = finfo_file($finfo, $temporaryPath);

    $extensionsByMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageInfo = @getimagesize($temporaryPath);
    if (
        !is_string($mimeType)
        || !isset($extensionsByMime[$mimeType])
        || !is_array($imageInfo)
        || ($imageInfo['mime'] ?? null) !== $mimeType
    ) {
        throw new InvalidArgumentException('Format thumbnail hanya boleh berupa gambar JPG, PNG, atau WebP yang valid.');
    }

    return [
        'tmp_name' => $temporaryPath,
        'extension' => $extensionsByMime[$mimeType],
    ];
}

function education_thumbnail_store_upload(array $upload): string
{
    $projectRoot = dirname(__DIR__, 2);
    $relativeDirectory = 'frontend/uploads/education';
    $uploadDirectory = $projectRoot
        . DIRECTORY_SEPARATOR
        . 'frontend'
        . DIRECTORY_SEPARATOR
        . 'uploads'
        . DIRECTORY_SEPARATOR
        . 'education';

    if (
        !is_dir($uploadDirectory)
        && !mkdir($uploadDirectory, 0755, true)
        && !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException('Tidak dapat membuat direktori thumbnail edukasi.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
    $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file($upload['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal menyimpan file thumbnail edukasi.');
    }

    return $relativeDirectory . '/' . $fileName;
}

function education_thumbnail_delete(?string $relativePath): bool
{
    if ($relativePath === null || $relativePath === '') {
        return true;
    }

    $normalizedPath = str_replace('\\', '/', $relativePath);
    if (
        preg_match(
            '/\Afrontend\/uploads\/education\/([a-f0-9]{32})\.(jpg|png|webp)\z/',
            $normalizedPath,
            $matches
        ) !== 1
    ) {
        return true;
    }

    $uploadDirectory = realpath(
        dirname(__DIR__, 2)
        . DIRECTORY_SEPARATOR
        . 'frontend'
        . DIRECTORY_SEPARATOR
        . 'uploads'
        . DIRECTORY_SEPARATOR
        . 'education'
    );
    if ($uploadDirectory === false) {
        return true;
    }

    $filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $matches[1] . '.' . $matches[2];
    return !is_file($filePath) || unlink($filePath);
}
