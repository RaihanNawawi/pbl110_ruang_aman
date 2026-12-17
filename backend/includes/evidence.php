<?php

/**
 * Helper upload bukti laporan RuangAman.
 *
 * Batas MVP:
 * - Maksimal 3 file per laporan.
 * - Maksimal 10 MB per file.
 * - JPG/JPEG, PNG, dan PDF.
 * - MIME type diperiksa dari isi file menggunakan Fileinfo.
 * - Nama file fisik dibuat acak dan disimpan di direktori privat.
 *
 * Konfigurasi opsional:
 * Set environment variable RUANGAMAN_EVIDENCE_DIR ke direktori absolut
 * yang berada DI LUAR document root/web root.
 */

const EVIDENCE_MAX_FILES = 3;
const EVIDENCE_MAX_FILE_SIZE = 10 * 1024 * 1024;

/** @return array<string, string> */
function evidence_allowed_types(): array
{
    return [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'pdf'  => 'application/pdf',
    ];
}

/**
 * Mengembalikan direktori privat untuk penyimpanan bukti.
 * Direktori dapat ditentukan melalui RUANGAMAN_EVIDENCE_DIR.
 */
function evidence_storage_directory(): string
{
    $configuredDirectory = getenv('RUANGAMAN_EVIDENCE_DIR');

    if (is_string($configuredDirectory) && trim($configuredDirectory) !== '') {
        return rtrim($configuredDirectory, DIRECTORY_SEPARATOR);
    }

    // Direktori temporary sistem umumnya berada di luar document root.
    // Untuk deployment, lebih baik tetapkan RUANGAMAN_EVIDENCE_DIR secara eksplisit.
    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'ruangaman-private'
        . DIRECTORY_SEPARATOR . 'evidences';
}

/**
 * Mengubah struktur multi-file PHP ($_FILES['evidences']) menjadi daftar file.
 * File yang memang tidak dipilih (UPLOAD_ERR_NO_FILE) akan diabaikan.
 *
 * @param array<string, mixed>|null $upload
 * @return array<int, array{name:string,tmp_name:string,error:int,size:int}>
 */
function evidence_normalize_uploads(?array $upload): array
{
    if ($upload === null || !isset($upload['name'])) {
        return [];
    }

    foreach (['name', 'tmp_name', 'error', 'size'] as $key) {
        if (!isset($upload[$key]) || !is_array($upload[$key])) {
            throw new RuntimeException('Struktur data file bukti tidak valid.');
        }
    }

    $files = [];
    foreach ($upload['name'] as $index => $originalName) {
        $error = $upload['error'][$index] ?? UPLOAD_ERR_NO_FILE;

        if (!is_int($error)) {
            $error = (int) $error;
        }

        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server.',
                UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan pilih ulang file.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload tidak tersedia di server.',
                UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file yang diunggah.',
                UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
                default => 'Terjadi kesalahan saat mengunggah file.',
            };
            throw new RuntimeException($message);
        }

        $tmpName = $upload['tmp_name'][$index] ?? null;
        $size = $upload['size'][$index] ?? null;

        if (!is_string($originalName) || !is_string($tmpName) || !is_numeric($size)) {
            throw new RuntimeException('Informasi file bukti tidak valid.');
        }

        $files[] = [
            'name' => $originalName,
            'tmp_name' => $tmpName,
            'error' => $error,
            'size' => (int) $size,
        ];
    }

    if (count($files) > EVIDENCE_MAX_FILES) {
        throw new RuntimeException('Maksimal 3 file bukti dapat diunggah dalam satu laporan.');
    }

    return $files;
}

/**
 * Memvalidasi seluruh file sebelum ada file yang dipindahkan.
 *
 * @param array<int, array{name:string,tmp_name:string,error:int,size:int}> $files
 * @return array<int, array{name:string,tmp_name:string,extension:string,mime:string,size:int}>
 */
function evidence_validate_uploads(array $files): array
{
    if ($files === []) {
        return [];
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('Ekstensi PHP Fileinfo belum aktif di server.');
    }

    $allowedTypes = evidence_allowed_types();
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $validated = [];

    foreach ($files as $file) {
        $temporaryPath = $file['tmp_name'];

        if ($file['size'] <= 0 || !is_file($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new RuntimeException('File bukti tidak valid atau gagal diterima oleh server.');
        }

        $actualSize = filesize($temporaryPath);
        if ($actualSize === false || $actualSize <= 0 || $actualSize > EVIDENCE_MAX_FILE_SIZE) {
            throw new RuntimeException('Setiap file bukti harus berukuran maksimal 10 MB.');
        }

        $originalName = str_replace('\\', '/', $file['name']);
        $extension = strtolower(pathinfo(basename($originalName), PATHINFO_EXTENSION));
        $detectedMime = $finfo->file($temporaryPath);

        if (!isset($allowedTypes[$extension]) || $detectedMime !== $allowedTypes[$extension]) {
            throw new RuntimeException('Format file tidak sesuai. Gunakan JPG, JPEG, PNG, atau PDF yang valid.');
        }

        $safeOriginalName = basename($originalName);
        $safeOriginalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $safeOriginalName) ?? 'evidence';
        $safeOriginalName = trim($safeOriginalName);
        if ($safeOriginalName === '') {
            $safeOriginalName = 'evidence.' . $extension;
        }
        if (function_exists('mb_substr')) {
            $safeOriginalName = mb_substr($safeOriginalName, 0, 255, 'UTF-8');
        } else {
            $safeOriginalName = substr($safeOriginalName, 0, 255);
        }

        $validated[] = [
            'name' => $safeOriginalName,
            'tmp_name' => $temporaryPath,
            'extension' => $extension,
            'mime' => $detectedMime,
            'size' => (int) $actualSize,
        ];
    }

    return $validated;
}

/**
 * Memvalidasi dan menyimpan file bukti.
 *
 * @param array<string, mixed>|null $upload Nilai $_FILES['evidences'].
 * @return array<int, array{file_name:string,file_path:string,file_type:string,file_size:int,absolute_path:string}>
 */
function evidence_store_uploads(?array $upload): array
{
    $normalizedFiles = evidence_normalize_uploads($upload);
    $validatedFiles = evidence_validate_uploads($normalizedFiles);

    if ($validatedFiles === []) {
        return [];
    }

    $storageDirectory = evidence_storage_directory();
    if (!is_dir($storageDirectory)
        && !mkdir($storageDirectory, 0700, true)
        && !is_dir($storageDirectory)
    ) {
        throw new RuntimeException('Direktori penyimpanan bukti tidak dapat dibuat.');
    }

    $storedFiles = [];

    try {
        foreach ($validatedFiles as $file) {
            $storedName = bin2hex(random_bytes(16)) . '.' . $file['extension'];
            $destination = $storageDirectory . DIRECTORY_SEPARATOR . $storedName;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                throw new RuntimeException('Server gagal menyimpan salah satu file bukti.');
            }

            @chmod($destination, 0600);

            $storedFiles[] = [
                'file_name' => $file['name'],
                // Simpan nama acak relatif, bukan absolute path, ke database.
                'file_path' => $storedName,
                'file_type' => $file['mime'],
                'file_size' => $file['size'],
                // Hanya untuk cleanup di backend; jangan tampilkan ke pengguna.
                'absolute_path' => $destination,
            ];
        }
    } catch (Throwable $exception) {
        evidence_delete_stored_files($storedFiles);
        throw $exception;
    }

    return $storedFiles;
}

/**
 * Menghapus file fisik yang telah disimpan jika proses database gagal.
 *
 * @param array<int, array{absolute_path?:string}> $storedFiles
 */
function evidence_delete_stored_files(array $storedFiles): void
{
    foreach ($storedFiles as $file) {
        $path = $file['absolute_path'] ?? '';
        if (is_string($path) && $path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}
