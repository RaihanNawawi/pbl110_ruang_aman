<?php

require_once __DIR__ . '/../../backend/config/app.php';
require_once __DIR__ . '/../../backend/includes/session.php';

start_session();

$authError = $_SESSION['auth_error'] ?? null;
unset($_SESSION['auth_error']);

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$marker = '/frontend/pages/';
$position = strpos($scriptName, $marker);
$projectBase = $position !== false
    ? substr($scriptName, 0, $position)
    : rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
$authUrl = ($projectBase ?: '') . '/backend/processes/auth.php';

?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?> | Masuk</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>

<body class="bg-light d-flex flex-column min-vh-100">
  <div id="app-navbar"></div>

  <main class="container d-flex flex-grow-1 align-items-center justify-content-center py-5">
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 w-100" style="max-width: 480px;">
      <div class="text-center mb-4">
        <div class="d-inline-flex rounded-circle bg-primary-subtle text-primary p-3 mb-3">
          <i class="fa-solid fa-right-to-bracket fa-fw fs-3" aria-hidden="true"></i>
        </div>
        <h1 class="h3 fw-bold mb-2">Masuk ke <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></h1>
      </div>

      <?php if ($authError): ?>
        <div class="alert alert-danger small" role="alert">
          <?= htmlspecialchars((string) $authError, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form action="<?= htmlspecialchars($authUrl, ENT_QUOTES, 'UTF-8') ?>" method="post">
        <input type="hidden" name="action" value="login">

        <div class="mb-3">
          <label for="email" class="form-label small fw-semibold">Email</label>
          <input
            type="email"
            class="form-control py-2"
            id="email"
            name="email"
            placeholder="nama@polibatam.com"
            autocomplete="username"
            required
          >
        </div>

        <div class="mb-4">
          <label for="password" class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <input
              type="password"
              class="form-control py-2"
              id="password"
              name="password"
              placeholder="Masukkan password"
              autocomplete="current-password"
              required
            >
            <button
              type="button"
              class="btn btn-outline-secondary"
              id="toggle-password"
              aria-label="Tampilkan password"
              aria-controls="password"
              aria-pressed="false"
            >
              <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          Masuk
        </button>
      </form>
    </div>
  </main>

  <div id="app-footer"></div>
  <script type="module">
    const passwordInput = document.getElementById("password");
    const togglePasswordButton = document.getElementById("toggle-password");
    const togglePasswordIcon = togglePasswordButton.querySelector("i");

    togglePasswordButton.addEventListener("click", () => {
      const isPasswordVisible = passwordInput.type === "text";
      passwordInput.type = isPasswordVisible ? "password" : "text";
      togglePasswordButton.setAttribute("aria-label", isPasswordVisible ? "Tampilkan password" : "Sembunyikan password");
      togglePasswordButton.setAttribute("aria-pressed", String(!isPasswordVisible));
      togglePasswordIcon.classList.toggle("fa-eye", isPasswordVisible);
      togglePasswordIcon.classList.toggle("fa-eye-slash", !isPasswordVisible);
    });
  </script>
</body>
</html>
