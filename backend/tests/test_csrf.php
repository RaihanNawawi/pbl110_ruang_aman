<?php

// Menampilkan error PHP selama proses pengujian.
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Memanggil CSRF Helper.
require_once __DIR__ . '/../includes/csrf.php';

// Menyimpan hasil pengujian.
$result = null;
$message = '';

// Memeriksa request POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (csrf_verify_request()) {
        $result = true;
        $message = 'Berhasil! Token CSRF valid. Request POST diterima.';
    } else {
        http_response_code(403);
        $result = false;
        $message = 'Ditolak! Token CSRF tidak valid.';
    }
}

?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengujian CSRF - RuangAman</title>
</head>

<body>

    <h2>Pengujian CSRF Protection</h2>

    <p>
        Halaman ini digunakan untuk menguji validasi
        token CSRF pada request POST.
    </p>

    <?php if ($result !== null): ?>

        <p>
            <strong>
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </strong>
        </p>

    <?php endif; ?>

    <hr>

    <h3>1. Pengujian Token Valid</h3>

    <form method="POST">
        <?= csrf_field() ?>

        <button type="submit">
            Kirim Request dengan Token Valid
        </button>
    </form>

    <hr>

    <h3>2. Pengujian Token Tidak Valid</h3>

    <form method="POST">
        <input
            type="hidden"
            name="_csrf_token"
            value="token_salah">

        <button type="submit">
            Kirim Request dengan Token Salah
        </button>
    </form>

    <hr>

    <h3>3. Pengujian Tanpa Token</h3>

    <form method="POST">

        <button type="submit">
            Kirim Request Tanpa Token
        </button>

    </form>
    <hr>

    <h3>4. Pengujian Token dari Session Berbeda</h3>

    <form method="POST">

        <input
            type="text"
            name="_csrf_token"
            placeholder="Masukkan token dari session lain"
            required>

        <button type="submit">
            Uji Token dari Session Berbeda
        </button>

    </form>
</body>

</html>