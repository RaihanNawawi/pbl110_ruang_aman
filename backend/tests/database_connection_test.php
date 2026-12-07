<?php

// Muat penyedia koneksi PDO yang digunakan bersama oleh backend.
require_once __DIR__ . '/../includes/database.php';

// Siapkan tempat untuk hasil query dan pesan kesalahan.
$tables = [];
$errorMessage = '';

try {
    // Ambil koneksi PDO dari penyedia backend.
    $connection = getDatabaseConnection();

    // Daftar query untuk tabel master yang diisi oleh seed.php.
    $queries = [
        'roles' => 'SELECT id_role, role_name FROM roles ORDER BY id_role',
        'categories' => 'SELECT id_category, category_name FROM categories ORDER BY id_category',
        'education_categories' => 'SELECT id_edu_category, category_name FROM education_categories ORDER BY id_edu_category',
        'locations' => 'SELECT id_location, location_name FROM locations ORDER BY id_location',
    ];

    // Jalankan setiap query dan simpan hasilnya untuk ditampilkan.
    foreach ($queries as $tableName => $query) {
        $tables[$tableName] = $connection->query($query)->fetchAll();
    }

} catch (RuntimeException $exception) {
    // Tampilkan pesan umum; detail kegagalan koneksi dicatat oleh penyedia.
    http_response_code(503);
    $errorMessage = 'Koneksi database gagal. Periksa konfigurasi dan log server.';

} catch (PDOException $exception) {
    // Catat detail query di log server tanpa menampilkannya kepada pengguna.
    http_response_code(503);
    error_log($exception->getMessage());
    $errorMessage = 'Data database gagal dibaca. Periksa schema dan log server.';
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Test</title>
</head>
<body>

    <h1>Data Aktual Database RuangAman</h1>

    <?php if ($errorMessage): ?>

        <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>

    <?php else: ?>

        <!-- Tampilkan data dari setiap tabel master. -->
        <?php foreach ($tables as $tableName => $rows): ?>

            <h2><?= htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8') ?></h2>

            <?php if (empty($rows)): ?>

                <p>Belum ada data.</p>

            <?php else: ?>

                <table border="1" cellpadding="6">
                    <thead>
                        <tr>
                            <!-- Gunakan nama kolom sebagai judul tabel. -->
                            <?php foreach (array_keys($rows[0]) as $column): ?>
                                <th><?= htmlspecialchars($column, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <!-- Escape setiap nilai sebelum ditampilkan sebagai HTML. -->
                                <?php foreach ($row as $value): ?>
                                    <td><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        <?php endforeach; ?>

    <?php endif; ?>

</body>
</html>
