<?php

require_once __DIR__ . '/../includes/database.php';

try {
    $pdo = getDBConnection();

    $roles = $pdo->query(
        'SELECT role_name, COUNT(u.id_user) AS total_users
         FROM roles r
         LEFT JOIN users u ON u.id_role = r.id_role
         GROUP BY r.id_role, r.role_name
         ORDER BY r.id_role'
    )->fetchAll();

    echo '<h1>Authentication Test Data Check</h1>';
    echo '<p>Skrip ini tidak membuat kredensial dan tidak menampilkan password.</p>';
    echo '<table border="1" cellpadding="6">';
    echo '<tr><th>Role</th><th>Total User</th></tr>';

    foreach ($roles as $role) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars((string) $role['role_name'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . (int) $role['total_users'] . '</td>';
        echo '</tr>';
    }

    echo '</table>';

    $requiredColumns = $pdo->query(
        "SELECT COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND COLUMN_NAME IN ('email', 'password', 'account_status', 'id_role')"
    )->fetchAll(PDO::FETCH_COLUMN);

    $missing = array_diff(['email', 'password', 'account_status', 'id_role'], $requiredColumns);

    if ($missing) {
        echo '<p>Kolom pengguna yang tidak ditemukan: '
            . htmlspecialchars(implode(', ', $missing), ENT_QUOTES, 'UTF-8')
            . '</p>';
    } else {
        echo '<p>Kolom users yang dibutuhkan autentikasi tersedia.</p>';
    }
} catch (RuntimeException | PDOException $exception) {
    error_log('Authentication test failed: ' . $exception->getMessage());
    echo '<p>Tidak dapat memeriksa data autentikasi.</p>';
}
