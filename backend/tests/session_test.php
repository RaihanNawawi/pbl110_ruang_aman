<?php

// Aktifkan Session.
require_once __DIR__ . '/../includes/session.php';
start_session();

// Simpan data ke Session.
if (isset($_POST['simpan'])) {
    $_SESSION['nama'] = 'Budi';
}

// Hapus data dari Session.
if (isset($_POST['hapus'])) {
    unset($_SESSION['nama']);
}

// Baca data dari Session.
$nama = $_SESSION['nama'] ?? 'Belum ada data';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Session Test</title>
</head>
<body>

    <h1>Pengujian Session</h1>

    <p>Data Session: <?= htmlspecialchars($nama) ?></p>

    <form method="POST">
        <button type="submit" name="simpan">Simpan Data</button>
        <button type="submit" name="hapus">Hapus Data</button>
    </form>

</body>
</html>
