<?php

/**
 * Koneksi database PDO (satu koneksi untuk seluruh aplikasi).
 *
 * Contoh pemakaian dari file PHP lain:
 *   require_once __DIR__ . '/../includes/database.php';
 *   $pdo = getDBConnection();
 *   $stmt = $pdo->prepare('SELECT * FROM categories WHERE id_category = ?');
 *   $stmt->execute([1]);
 *   $row = $stmt->fetch();
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $config = require __DIR__ . '/../config/database.php';

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    try {
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Detail asli hanya dicatat di log server, tidak ditampilkan ke pengguna.
        error_log('Database connection failed: ' . $e->getMessage());
        throw new RuntimeException('Tidak dapat terhubung ke database.');
    }

    return $pdo;
}
