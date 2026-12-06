<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Satgas', '../../?page=login-satgas');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="refresh" content="0; url=?page=dashboard-satgas#daftar-kasus">
  <title>Kasus dan Pesan Satgas | RuangAman</title>
</head>
<body>
  <p>Daftar chat sudah digabungkan ke dashboard Satgas. <a href="?page=dashboard-satgas#daftar-kasus">Buka kasus dan pesan</a>.</p>
</body>
</html>