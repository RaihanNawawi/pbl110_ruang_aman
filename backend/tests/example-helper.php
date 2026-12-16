<?php
require_once __DIR__ . '/../includes/includes.php';
require_once __DIR__ . '/../includes/includes.php';

$submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$input = $_POST['input'] ?? '<script>alert("XSS")</script> & \'kutip\'';
$error = null;

if (!is_string($input)) {
    $input = '';
    $error = 'Masukan harus berupa teks.';
}

$escapedOutput = escape_html($input);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contoh Helper</title>
<style>
    :root {
        color-scheme: light;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        color: #172554;
        background: #f1f5f9;
    }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 48px 20px; }
    main { max-width: 760px; margin: 0 auto; }
    .card {
        padding: 28px;
        border: 1px solid #dbe3ef;
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 12px 32px rgb(15 23 42 / 8%);
    }
    h1 { margin-top: 0; font-size: 1.8rem; }
    p { line-height: 1.6; color: #475569; }
    label { display: block; margin: 24px 0 8px; font-weight: 650; }
    textarea {
        width: 100%;
        min-height: 130px;
        padding: 12px;
        border: 1px solid #94a3b8;
        border-radius: 8px;
        font: inherit;
        resize: vertical;
    }
    textarea:focus, button:focus-visible {
        outline: 3px solid #93c5fd;
        outline-offset: 2px;
    }
    button {
        margin-top: 12px;
        padding: 10px 18px;
        border: 0;
        border-radius: 8px;
        background: #1d4ed8;
        color: #fff;
        font: inherit;
        font-weight: 650;
        cursor: pointer;
    }
    button:hover { background: #1e40af; }
    .error { color: #b91c1c; }
    .results { display: grid; gap: 16px; margin-top: 28px; }
    .result {
        min-width: 0;
        padding: 16px;
        border: 1px solid #dbe3ef;
        border-radius: 10px;
        background: #f8fafc;
    }
    .result h2 { margin: 0 0 10px; font-size: 1.05rem; }
    pre, .preview { margin: 0; overflow-wrap: anywhere; white-space: pre-wrap; }
    code { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; }
    @media (max-width: 520px) {
        body { padding: 24px 12px; }
        .card { padding: 20px; }
    }
</style>
</head>
<body>
    <main>
        <section class="card" aria-labelledby="page-title">
            <h1 id="page-title">Latihan helper <?= escape_html($app_name) ?></h1>
            <p>
                Masukkan teks, lalu lihat bagaimana <code>escape_html()</code>
                mengubah karakter khusus agar tidak ditafsirkan sebagai HTML.
            </p>

            <form method="post">
                <label for="input">Teks yang ingin dicoba</label>
                <textarea id="input" name="input" placeholder="Contoh: <script>alert('halo')</script>"><?= escape_html($input) ?></textarea>
                <button type="submit">Uji teks</button>
            </form>

            <?php if ($error !== null): ?>
                <p class="error" role="alert"><?= escape_html($error) ?></p>
            <?php endif; ?>

            <?php if ($submitted && $error === null): ?>
                <div class="results" aria-live="polite">
                    <section class="result">
                        <h2>Hasil escape_html()</h2>
                        <pre><code><?= escape_html($escapedOutput) ?></code></pre>
                    </section>
                    <section class="result">
                        <h2>Pratinjau aman di halaman</h2>
                        <p class="preview"><?= $escapedOutput ?></p>
                    </section>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>