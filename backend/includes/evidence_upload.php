<?php

/**
 * Secure Evidence Upload
 * RuangAman — Evidence Upload Handler
 *
 * Fitur:
 * 1. Validasi struktur file upload.
 * 2. Validasi ekstensi dan MIME type.
 * 3. Batas ukuran maksimal 10 MB per file.
 * 4. Batas maksimal 5 file dalam satu laporan.
 * 5. Menggunakan nama file acak.
 * 6. Menyimpan file di luar direktori publik.
 * 7. Menyimpan metadata ke tabel evidences.
 * 8. Membersihkan file jika proses penyimpanan database gagal.
 */

/**
 * Memastikan path file berada di dalam direktori penyimpanan yang dikonfigurasi.
 */
function evidence_resolve_safe_path(string $filePath, string $storageDirectory): ?string
{
    $realStorageDir = realpath($storageDirectory);
    $realFilePath = realpath($filePath);

    if ($realStorageDir === false || $realFilePath === false || !is_file($realFilePath)) {
        return null;
    }

    $normalizedBase = rtrim(str_replace('\\', '/', $realStorageDir), '/') . '/';
    $normalizedTarget = str_replace('\\', '/', $realFilePath);

    if (stripos($normalizedTarget, $normalizedBase) !== 0) {
        return null;
    }

    return $realFilePath;
}

/**
 * Memvalidasi file bukti yang diunggah.
 *
 * @param array $files Data file dari $_FILES.
 * @param array $config Konfigurasi penyimpanan.
 * @return array Daftar file yang sudah divalidasi.
 * @throws RuntimeException Jika file tidak valid.
 */
function evidence_validate_uploads(
    array $files,
    array $config
): array {

    // Jika tidak ada file yang dikirim.
    if (empty($files) || !isset($files['error'])) {
        return [];
    }

    $requiredFields = [
        'name',
        'tmp_name',
        'error',
        'size'
    ];

    foreach ($requiredFields as $field) {
        if (!isset($files[$field]) || !is_array($files[$field])) {
            throw new RuntimeException(
                'Struktur data file upload tidak valid.'
            );
        }
    }

    $allowedExtensions = $config['allowed_extensions'];
    $allowedMimeTypes = $config['allowed_mime_types'];

    $maxFileSize = $config['max_file_size'];
    $maxFileCount = $config['max_file_count'];

    $validatedFiles = [];

    $fileCount = count($files['error']);

    foreach ($requiredFields as $field) {
        if (count($files[$field]) !== $fileCount) {
            throw new RuntimeException(
                'Data file upload tidak lengkap.'
            );
        }
    }

    // Memeriksa setiap file.
    for ($index = 0; $index < $fileCount; $index++) {

        $error = $files['error'][$index];

        // Abaikan input file yang memang tidak diisi.
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        // Memeriksa status upload.
        if ($error !== UPLOAD_ERR_OK) {

            switch ($error) {

                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new RuntimeException(
                        'Ukuran file melebihi batas maksimal 10 MB.'
                    );

                case UPLOAD_ERR_PARTIAL:
                    throw new RuntimeException(
                        'File hanya berhasil diunggah sebagian. Silakan coba lagi.'
                    );

                case UPLOAD_ERR_NO_TMP_DIR:
                    throw new RuntimeException(
                        'Folder sementara untuk upload tidak ditemukan.'
                    );

                case UPLOAD_ERR_CANT_WRITE:
                    throw new RuntimeException(
                        'File gagal disimpan. Silakan coba lagi.'
                    );

                case UPLOAD_ERR_EXTENSION:
                    throw new RuntimeException(
                        'Upload file dihentikan oleh ekstensi PHP.'
                    );

                default:
                    throw new RuntimeException(
                        'Terjadi kesalahan saat mengunggah file.'
                    );
            }
        }

        $tmpName = $files['tmp_name'][$index] ?? '';
        $originalName = $files['name'][$index] ?? '';

        // Memastikan file benar-benar berasal dari proses upload.
        if (
            !is_string($tmpName) ||
            !is_uploaded_file($tmpName)
        ) {
            throw new RuntimeException(
                'File yang diunggah tidak valid.'
            );
        }

        // Memeriksa ukuran file.
        $fileSize = filesize($tmpName);

        if (
            $fileSize === false ||
            $fileSize <= 0 ||
            $fileSize > $maxFileSize
        ) {
            throw new RuntimeException(
                'Ukuran setiap file maksimal 10 MB.'
            );
        }

        // Memeriksa ekstensi file.
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException(
                'Format file hanya boleh JPG, JPEG, PNG, atau PDF.'
            );
        }

        // Memeriksa MIME type berdasarkan isi file.
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            throw new RuntimeException(
                'Tidak dapat memeriksa tipe file.'
            );
        }

        $mimeType = finfo_file($finfo, $tmpName);

        finfo_close($finfo);

        if (
            $mimeType === false ||
            !in_array($mimeType, $allowedMimeTypes, true)
        ) {
            throw new RuntimeException(
                'Tipe file yang diunggah tidak diperbolehkan.'
            );
        }

        // Memastikan ekstensi sesuai dengan MIME type.
        $validMimeExtensions = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf'
        ];

        if (
            !isset($validMimeExtensions[$extension]) ||
            $validMimeExtensions[$extension] !== $mimeType
        ) {
            throw new RuntimeException(
                'Ekstensi file tidak sesuai dengan tipe file.'
            );
        }

        // Menyimpan informasi file yang sudah tervalidasi.
        $validatedFiles[] = [
            'tmp_name' => $tmpName,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'file_size' => $fileSize
        ];
    }

    // Memeriksa jumlah file.
    if (count($validatedFiles) > $maxFileCount) {
        throw new RuntimeException(
            'Jumlah file bukti maksimal 5 file.'
        );
    }

    return $validatedFiles;
}


/**
 * Menyimpan file bukti dan metadata ke database.
 *
 * @param PDO $pdo Koneksi database.
 * @param int $reportId ID laporan.
 * @param array $files Daftar file yang sudah divalidasi.
 * @param array $config Konfigurasi penyimpanan.
 * @param array $movedFiles Daftar file yang berhasil dipindahkan.
 * @return void
 * @throws RuntimeException Jika penyimpanan gagal.
 */
function evidence_store_uploads(
    PDO $pdo,
    int $reportId,
    array $files,
    array $config,
    array &$movedFiles
): void {

    // Tidak ada file yang perlu disimpan.
    if (empty($files)) {
        return;
    }

    $storageDirectory = $config['evidence_directory'];

    // Buat direktori penyimpanan saat upload pertama jika belum tersedia.
    if (
        !is_dir($storageDirectory) &&
        !mkdir($storageDirectory, 0700, true) &&
        !is_dir($storageDirectory)
    ) {
        throw new RuntimeException(
            'Direktori penyimpanan bukti tidak dapat dibuat.'
        );
    }

    // Memastikan direktori penyimpanan dapat digunakan.
    if (!is_writable($storageDirectory)) {
        throw new RuntimeException(
            'Direktori penyimpanan bukti tidak tersedia.'
        );
    }

    // Query untuk menyimpan metadata bukti.
    $sql = "
        INSERT INTO evidences (
            id_report,
            file_name,
            file_path,
            file_type,
            file_size
        ) VALUES (
            :id_report,
            :file_name,
            :file_path,
            :file_type,
            :file_size
        )
    ";

    $statement = $pdo->prepare($sql);

    foreach ($files as $file) {

        // Membuat nama file acak agar tidak menggunakan nama asli.
        $randomName = bin2hex(random_bytes(16));

        $fileName = $randomName . '.' . $file['extension'];

        // Menentukan lokasi penyimpanan file.
        $destinationPath = $storageDirectory
            . DIRECTORY_SEPARATOR
            . $fileName;

        // Memindahkan file dari temporary directory.
        if (
            !move_uploaded_file(
                $file['tmp_name'],
                $destinationPath
            )
        ) {
            throw new RuntimeException(
                'Gagal menyimpan file bukti.'
            );
        }

        // Mencatat file yang berhasil dipindahkan.
        // Digunakan untuk cleanup jika transaksi gagal.
        $movedFiles[] = $destinationPath;

        // Menyimpan metadata file ke database.
        $statement->execute([
            ':id_report' => $reportId,
            ':file_name' => $fileName,
            ':file_path' => $destinationPath,
            ':file_type' => $file['mime_type'],
            ':file_size' => $file['file_size']
        ]);
    }
}


/**
 * Menghapus file yang sudah dipindahkan
 * jika proses penyimpanan laporan gagal.
 *
 * @param array $movedFiles Daftar lokasi file.
 * @return void
 */
function evidence_cleanup_files(array $movedFiles): void
{

    foreach ($movedFiles as $filePath) {

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
}
