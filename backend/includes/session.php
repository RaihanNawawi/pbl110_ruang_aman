<?php

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (
        ini_set('session.use_strict_mode', '1') === false
        || ini_set('session.use_only_cookies', '1') === false
    ) {
        throw new RuntimeException('Unable to apply secure session settings.');
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    if (!session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ])) {
        throw new RuntimeException('Unable to configure the session cookie.');
    }

    if (!session_start()) {
        throw new RuntimeException('Unable to start the session.');
    }
}
