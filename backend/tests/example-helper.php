<?php
require_once __DIR__ . '/../includes/includes.php';
require_once __DIR__ . '/../includes/includes.php'; // dipanggil dua kali, tidak boleh error

$input = '<script>alert("XSS")</script> & \'kutip\'';
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Contoh Helper</title></head>
<body>
    <h1><?= escape_html($app_name) ?></h1>
    <p>Input asli: <?= escape_html($input) ?></p>
</body>
</html>