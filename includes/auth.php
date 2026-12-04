<?php
declare(strict_types=1);

const SESSION_TIMEOUT_SECONDS = 1800;

function init_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);

    session_start();

    // Hentikan sesi otomatis jika tidak ada aktivitas selama 30 menit (PRD 9.1).
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_TIMEOUT_SECONDS) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash_warning'] = 'Sesi Anda berakhir setelah 30 menit tanpa aktivitas. Silakan masuk kembali.';
    }

    $_SESSION['last_activity'] = time();
}

function current_user(): ?array
{
    init_session();

    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    return $_SESSION['user'];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

function require_admin(string $loginRedirect = '../login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $loginRedirect);
        exit;
    }

    if (!is_admin()) {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini khusus untuk admin.');
    }
}

function csrf_token(): string
{
    init_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    init_session();
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
