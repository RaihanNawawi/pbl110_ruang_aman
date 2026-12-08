<?php

require_once __DIR__ . '/../config/app.php';

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if ($app_env !== 'development' || !in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/session.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'store':
            $_SESSION['session_test_value'] = 'Data uji RuangAman';
            $result = 'stored';
            break;

        case 'read':
            $result = 'read';
            break;

        case 'delete':
            unset($_SESSION['session_test_value']);
            $result = 'deleted';
            break;

        default:
            http_response_code(400);
            exit('Aksi pengujian tidak dikenal.');
    }

    header('Location: session_test.php?result=' . $result);
    exit;
}

$messages = [
    'stored' => 'Data berhasil disimpan ke session.',
    'read' => isset($_SESSION['session_test_value'])
        ? 'Data berhasil dibaca dari session.'
        : 'Data session belum tersedia.',
    'deleted' => 'Data berhasil dihapus dari session.',
];
$message = $messages[$_GET['result'] ?? ''] ?? 'Session aktif dan siap diuji.';
$testValue = $_SESSION['session_test_value'] ?? 'Belum ada data tersimpan.';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Session - RuangAman</title>
</head>
<body>
    <h1>Uji Session PHP</h1>
    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Status: <?= session_status() === PHP_SESSION_ACTIVE ? 'aktif' : 'tidak aktif' ?></p>
    <p>Data session: <strong><?= htmlspecialchars($testValue, ENT_QUOTES, 'UTF-8') ?></strong></p>

    <form method="post">
        <button type="submit" name="action" value="store">Simpan data</button>
        <button type="submit" name="action" value="read">Baca data</button>
        <button type="submit" name="action" value="delete">Hapus data</button>
    </form>
</body>
</html>
