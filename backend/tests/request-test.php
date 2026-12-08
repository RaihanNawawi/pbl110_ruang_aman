
<?php

require_once __DIR__ . '/../includes/includes.php';

$result = null;
$input = [];

if (is_request_method('POST')) {

    // Ambil input asli dari POST
    $input = $_POST;

    // Aturan validasi
    $rules = [
        'nama' => [
            'required',
            'min' => 3,
            'max' => 50
        ],
        'email' => [
            'required',
            'email'
        ],
        'pesan' => [
            'required',
            'min' => 5,
            'max' => 200
        ]
    ];

    // Jalankan validasi
    $result = validate_request($input, $rules);

    // Proses selanjutnya hanya dijalankan
    // jika seluruh input valid.
    if ($result['valid']) {
        // Belum ada database atau penyimpanan.
        // Ini hanya demonstrasi validasi.
    }
}

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Request Validation Test</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 650px;
            margin: 40px auto;
            padding: 20px;
            background: #f4f6f9;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        button {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border: none;
            cursor: pointer;
        }

        .error {
            color: #dc2626;
            font-size: 14px;
        }

        .success {
            color: #15803d;
        }
    </style>
</head>

<body>

<div class="card">

    <h2>Pengujian Server-Side Validation</h2>

    <p>HTTP Method: <?= e(request_method()) ?></p>

    <form method="POST">

        <label>Nama</label>
        <input
            type="text"
            name="nama"
            value="<?= e($input['nama'] ?? '') ?>"
        >

        <label>Email</label>
        <input
            type="text"
            name="email"
            value="<?= e($input['email'] ?? '') ?>"
        >

        <label>Pesan</label>
        <textarea name="pesan"><?= e($input['pesan'] ?? '') ?></textarea>

        <button type="submit">Kirim dan Validasi</button>

    </form>

    <?php if ($result !== null): ?>

        <hr>

        <?php if ($result['valid']): ?>

            <h3 class="success">Validasi Berhasil!</h3>
            <p>Semua input sudah memenuhi aturan.</p>

            <h4>Data tervalidasi:</h4>

            <pre><?= e(print_r($result['validated'], true)) ?></pre>

        <?php else: ?>

            <h3 class="error">Validasi Gagal!</h3>

            <?php foreach ($result['errors'] as $field => $messages): ?>

                <p class="error">
                    <strong><?= e($field) ?>:</strong>
                </p>

                <?php foreach ($messages as $message): ?>
                    <p class="error"><?= e($message) ?></p>
                <?php endforeach; ?>

            <?php endforeach; ?>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
