<?php
declare(strict_types=1);

const SESSION_TIMEOUT_SECONDS = 1800;
const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCKOUT_MINUTES = 15;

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
        $wasLoggedIn = !empty($_SESSION['user']);
        session_unset();
        session_destroy();
        session_start();
        if ($wasLoggedIn) {
            $_SESSION['flash_warning'] = 'Sesi Anda berakhir setelah 30 menit tanpa aktivitas. Silakan masuk kembali.';
        }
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

function login_user_session(array $userRow): void
{
    init_session();
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) ($userRow['id'] ?? 0),
        'nama' => (string) ($userRow['nama'] ?? ''),
        'username' => (string) ($userRow['username'] ?? ''),
        'email' => (string) ($userRow['email'] ?? ''),
        'role' => (string) ($userRow['role'] ?? 'user'),
        'foto' => $userRow['foto'] ?? null,
    ];
    $_SESSION['last_activity'] = time();
}

function logout_user_session(): void
{
    init_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool) ($params['secure'] ?? false),
            (bool) ($params['httponly'] ?? true)
        );
    }

    session_destroy();
}

function get_flash(string $key): ?string
{
    init_session();
    if (empty($_SESSION[$key])) {
        return null;
    }
    $msg = (string) $_SESSION[$key];
    unset($_SESSION[$key]);
    return $msg;
}

function client_ip_address(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
    return substr($ip !== '' ? $ip : '127.0.0.1', 0, 45);
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        init_session();
        $_SESSION['flash_warning'] = 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.';
        header('Location: ' . $redirectTo);
        exit;
    }
}

/**
 * Memastikan akses khusus segmen User (bukan Tamu dan bukan Admin) dan akun masih aktif di database.
 */
function require_user_segment(?PDO $pdo, string $loginRedirect = '../login.php', string $adminRedirect = '../admin/dashboard.php'): array
{
    require_login($loginRedirect);

    if (is_admin()) {
        header('Location: ' . $adminRedirect);
        exit;
    }

    $sessionUser = current_user();
    $userId = (int) ($sessionUser['id'] ?? 0);

    if ($pdo !== null && $userId > 0) {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, nama, username, alamat, telp, email, foto, role, status, created_at
                 FROM users
                 WHERE id = :id
                 LIMIT 1'
            );
            $stmt->execute([':id' => $userId]);
            $freshUser = $stmt->fetch();

            if ($freshUser === false || ($freshUser['status'] ?? '') !== 'aktif') {
                logout_user_session();
                init_session();
                $_SESSION['flash_warning'] = 'Akun Anda tidak lagi aktif. Silakan hubungi admin.';
                header('Location: ' . $loginRedirect);
                exit;
            }

            $_SESSION['user']['nama'] = (string) $freshUser['nama'];
            $_SESSION['user']['foto'] = $freshUser['foto'] ?? null;

            return $freshUser;
        } catch (PDOException $e) {
            return $sessionUser ?? [];
        }
    }

    return $sessionUser ?? [];
}

function render_forbidden_page(string $basePath = '../'): void
{
    http_response_code(403);
    $pageTitle = 'Akses Ditolak | Nusantara Plate';
    $pageDescription = 'Anda tidak memiliki hak akses ke halaman ini.';
    $activeNav = '';
    require dirname(__DIR__) . '/includes/header.php';
    ?>
    <main id="konten-utama" class="auth-page">
      <section class="auth-section">
        <div class="page-container">
          <div class="state-box state-box--error" role="alert" style="max-width:620px;margin-inline:auto;">
            <h1 class="auth-title" style="font-size:1.75rem;margin-bottom:0.5rem;">Akses Ditolak (403)</h1>
            <p class="state-desc">
              Halaman ini khusus untuk pengelola portal (Admin). Akun anggota biasa tidak memiliki izin untuk membuka area admin.
            </p>
            <div class="register-actions">
              <a href="<?= e($basePath) ?>user/dashboard.php" class="btn-sogan">Buka Dashboard Saya</a>
              <a href="<?= e($basePath) ?>index.php" class="btn-outline-nila">Kembali ke Beranda</a>
            </div>
          </div>
        </div>
      </section>
    </main>
    <?php
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

function require_admin(string $loginRedirect = '../login.php', string $basePath = '../'): void
{
    if (!is_logged_in()) {
        init_session();
        $_SESSION['flash_warning'] = 'Silakan masuk sebagai admin untuk mengakses halaman tersebut.';
        header('Location: ' . $loginRedirect);
        exit;
    }

    if (!is_admin()) {
        render_forbidden_page($basePath);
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
