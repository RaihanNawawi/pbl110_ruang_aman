<?php
require_once __DIR__ . '/../includes/database.php';

try {
    $pdo = getDBConnection();

    $result = $pdo->query(
        'SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE()'
    )->fetch();

    echo 'Koneksi berhasil. Jumlah tabel: ' . $result['total'] . '<br>';
    echo 'Koneksi dipakai ulang: ' . (getDBConnection() === $pdo ? 'ya' : 'tidak');
} catch (RuntimeException $e) {
    echo $e->getMessage();
}