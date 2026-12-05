<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

$dbError = null;
$pdo = get_db_connection($dbError);

$flashWarning = get_flash('flash_warning');
$flashSuccess = get_flash('flash_success');

$errors = [];
$formError = null;
$oldEmail = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $oldEmail = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $formError = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba masuk kembali.';
    } else {
        if ($oldEmail === '') {
            $errors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($oldEmail, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }

        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        }

        if (empty($errors)) {
            if ($pdo === null) {
                $formError = $dbError ?? 'Login belum dapat diproses karena koneksi database tidak aktif.';
            } else {
                $ip = client_ip_address();

                try {
                    $attemptStmt = $pdo->prepare(
                        'SELECT id, attempts, locked_until FROM login_attempts WHERE email = :email AND ip_address = :ip LIMIT 1'
                    );
                    $attemptStmt->execute([
                        ':email' => $oldEmail,
                        ':ip' => $ip,
                    ]);
                    $attemptRow = $attemptStmt->fetch();

                    $currentAttempts = 0;
                    $isLocked = false;
                    $remainingMinutes = 0;

                    if ($attemptRow !== false) {
                        $lockedUntilTs = !empty($attemptRow['locked_until']) ? strtotime((string) $attemptRow['locked_until']) : false;
                        if ($lockedUntilTs !== false && $lockedUntilTs > time()) {
                            $isLocked = true;
                            $remainingMinutes = (int) ceil(($lockedUntilTs - time()) / 60);
                        } elseif ($lockedUntilTs !== false && $lockedUntilTs <= time()) {
                            $resetStmt = $pdo->prepare(
                                'UPDATE login_attempts SET attempts = 0, locked_until = NULL WHERE id = :id'
                            );
                            $resetStmt->execute([':id' => (int) $attemptRow['id']]);
                            $currentAttempts = 0;
                        } else {
                            $currentAttempts = (int) $attemptRow['attempts'];
                        }
                    }

                    if ($isLocked) {
                        $formError = sprintf(
                            'Terlalu banyak percobaan login gagal (%d kali berturut-turut). Login diblokir sementara selama %d menit lagi.',
                            MAX_LOGIN_ATTEMPTS,
                            max(1, $remainingMinutes)
                        );
                    } else {
                        $userStmt = $pdo->prepare(
                            'SELECT id, nama, username, email, password, foto, role, status FROM users WHERE LOWER(email) = :email LIMIT 1'
                        );
                        $userStmt->execute([':email' => $oldEmail]);
                        $userRow = $userStmt->fetch();

                        $passwordMatches = $userRow !== false
                            && password_verify($password, (string) $userRow['password']);

                        if (!$passwordMatches) {
                            $nextAttempts = $currentAttempts + 1;
                            $lockedUntilSql = null;

                            if ($nextAttempts >= MAX_LOGIN_ATTEMPTS) {
                                $lockedUntilSql = date('Y-m-d H:i:s', time() + (LOGIN_LOCKOUT_MINUTES * 60));
                                $formError = sprintf(
                                    'Email atau password salah sebanyak %d kali berturut-turut. Login diblokir sementara selama %d menit.',
                                    MAX_LOGIN_ATTEMPTS,
                                    LOGIN_LOCKOUT_MINUTES
                                );
                            } else {
                                $sisa = MAX_LOGIN_ATTEMPTS - $nextAttempts;
                                $formError = sprintf(
                                    'Email atau password tidak sesuai. Sisa percobaan sebelum blokir sementara: %d kali.',
                                    $sisa
                                );
                            }

                            $upsertAttempt = $pdo->prepare(
                                'INSERT INTO login_attempts (email, ip_address, attempts, locked_until)
                                 VALUES (:email, :ip, :attempts, :locked_until)
                                 ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), locked_until = VALUES(locked_until)'
                            );
                            $upsertAttempt->execute([
                                ':email' => $oldEmail,
                                ':ip' => $ip,
                                ':attempts' => $nextAttempts,
                                ':locked_until' => $lockedUntilSql,
                            ]);
                        } elseif (($userRow['status'] ?? 'nonaktif') !== 'aktif') {
                            $formError = 'Akun Anda telah dinonaktifkan oleh admin. Hubungi pengelola portal untuk mengaktifkannya kembali.';
                        } else {
                            $clearAttempt = $pdo->prepare(
                                'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip'
                            );
                            $clearAttempt->execute([
                                ':email' => $oldEmail,
                                ':ip' => $ip,
                            ]);

                            login_user_session($userRow);
                            header('Location: ' . (($userRow['role'] ?? 'user') === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
                            exit;
                        }
                    }
                } catch (PDOException $e) {
                    $formError = 'Terjadi kendala saat memverifikasi akun. Pastikan tabel users dan login_attempts sudah tersedia.';
                }
            }
        }
    }
}

$pageTitle = 'Masuk Akun | Nusantara Plate';
$pageDescription = 'Masuk ke akun anggota atau admin Nusantara Plate untuk mengelola resep dan galeri kuliner daerah.';
$activeNav = 'login';

require __DIR__ . '/includes/header.php';
?>

<main id="konten-utama" class="auth-page">
  <section class="auth-section">
    <div class="page-container auth-grid">
      <aside class="auth-aside">
        <h1 class="auth-title" data-reveal-words="load">Masuk ke Nusantara Plate</h1>
        <p class="auth-lead">
          Masuk menggunakan email dan password terdaftar untuk mengelola profil, resep tradisional, dan galeri kuliner Anda.
        </p>

        <div class="auth-rules-card">
          <h2 class="auth-rules-title">Keamanan Akses Akun</h2>
          <ol class="auth-rules-list">
            <li>Login dibatasi maksimal <?= MAX_LOGIN_ATTEMPTS ?> kali salah berturut-turut, lalu diblokir sementara selama <?= LOGIN_LOCKOUT_MINUTES ?> menit.</li>
            <li>Akun berstatus nonaktif tidak dapat masuk ke sistem.</li>
            <li>Sesi login otomatis berakhir setelah 30 menit tanpa aktivitas.</li>
          </ol>
        </div>
      </aside>

      <div class="auth-card">
        <?php if ($dbError !== null): ?>
          <div class="alert-banner alert-banner--error" role="alert">
            <strong>Database belum siap.</strong> <?= e($dbError) ?>
          </div>
        <?php endif; ?>

        <?php if ($flashSuccess !== null): ?>
          <div class="alert-banner alert-banner--success" role="status">
            <?= e($flashSuccess) ?>
          </div>
        <?php endif; ?>

        <?php if ($flashWarning !== null): ?>
          <div class="alert-banner alert-banner--error" role="alert">
            <?= e($flashWarning) ?>
          </div>
        <?php endif; ?>

        <?php if ($formError !== null): ?>
          <div class="alert-banner alert-banner--error" role="alert">
            <strong>Login gagal.</strong> <?= e($formError) ?>
          </div>
        <?php endif; ?>

        <form id="loginForm" method="post" action="login.php" class="register-form" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <fieldset class="form-fieldset">
            <legend class="fieldset-legend">Kredensial Masuk</legend>

            <div>
              <label for="login_email" class="field-label">Alamat email <span class="req-mark" aria-hidden="true">*</span></label>
              <input
                type="email"
                id="login_email"
                name="email"
                class="field-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                value="<?= e($oldEmail) ?>"
                placeholder="nama@domain.com"
                autocomplete="email"
                required
                aria-describedby="login_email_err"
                <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="login_email_err" class="field-error" role="alert"><?= e($errors['email'] ?? '') ?></p>
            </div>

            <div>
              <label for="login_password" class="field-label">Password <span class="req-mark" aria-hidden="true">*</span></label>
              <div class="password-input-wrap">
                <input
                  type="password"
                  id="login_password"
                  name="password"
                  class="field-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                  placeholder="Masukkan password akun Anda"
                  autocomplete="current-password"
                  required
                  aria-describedby="login_password_err"
                  <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                >
                <button
                  type="button"
                  class="password-toggle-btn"
                  data-toggle-password="login_password"
                  data-label-show="Tampilkan password"
                  data-label-hide="Sembunyikan password"
                  aria-pressed="false"
                  aria-label="Tampilkan password"
                >
                  <svg class="eye-icon eye-icon--closed" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5C5.6 14 8.6 15.7 12 15.7C15.4 15.7 18.4 14 21 10.5"/>
                    <line x1="5.2" y1="13" x2="3.6" y2="15.4"/>
                    <line x1="8.3" y1="14.9" x2="7.3" y2="17.7"/>
                    <line x1="12" y1="15.7" x2="12" y2="18.7"/>
                    <line x1="15.7" y1="14.9" x2="16.7" y2="17.7"/>
                    <line x1="18.8" y1="13" x2="20.4" y2="15.4"/>
                  </svg>
                  <svg class="eye-icon eye-icon--open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2.5 13.5C5 9.5 8.2 7.5 12 7.5C15.8 7.5 19 9.5 21.5 13.5C19 17.5 15.8 19.5 12 19.5C8.2 19.5 5 17.5 2.5 13.5Z"/>
                    <circle cx="12" cy="13.5" r="3.2" fill="currentColor" stroke="none"/>
                    <circle cx="10.9" cy="12.4" r="1" fill="#FFFFFF" stroke="none"/>
                    <line x1="5.2" y1="9.6" x2="3.6" y2="7.3"/>
                    <line x1="8.4" y1="8" x2="7.4" y2="5.3"/>
                    <line x1="12" y1="7.4" x2="12" y2="4.4"/>
                    <line x1="15.6" y1="8" x2="16.6" y2="5.3"/>
                    <line x1="18.8" y1="9.6" x2="20.4" y2="7.3"/>
                  </svg>
                </button>
              </div>
              <p id="login_password_err" class="field-error" role="alert"><?= e($errors['password'] ?? '') ?></p>
            </div>
          </fieldset>

          <div class="register-actions">
            <button type="submit" id="loginSubmitBtn" class="btn-sogan">Masuk</button>
            <a href="index.php" class="btn-outline-nila">Kembali ke Beranda</a>
          </div>

          <p class="auth-switch-note">
            Belum memiliki akun kontributor? <a href="register.php" class="btn-link-editorial">Daftar sekarang</a>
          </p>
        </form>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
