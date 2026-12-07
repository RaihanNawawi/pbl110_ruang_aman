<?php

function getDatabaseConnection(): PDO
{
    // Gunakan kembali koneksi jika sudah tersedia.
    static $connection = null;

    if ($connection !== null) {
        return $connection;
    }

    // Ambil konfigurasi database.
    $config = require __DIR__ . '/../config/database.php';

    // Tentukan informasi koneksi database.
    $dsn = 'mysql:host=' . $config['host']
         . ';dbname=' . $config['database']
         . ';charset=' . $config['charset'];

    try {
        // Buat koneksi database.
        $connection = new PDO(
            $dsn,
            $config['username'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        return $connection;

    } catch (PDOException $exception) {
        error_log($exception->getMessage());

        throw new RuntimeException(
            'Database connection is unavailable.'
        );
    }
}
