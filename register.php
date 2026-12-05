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

$errors = [];
$formError = null;
$successData = null;

if (!empty($_SESSION['register_success']) && is_array($_SESSION['register_success'])) {
    $successData = $_SESSION['register_success'];
    unset($_SESSION['register_success']);
}

$old = [
    'nama' => '',
    'username' => '',
    'alamat' => '',
    'telp' => '',
    'email' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $old['nama'] = trim((string) ($_POST['nama'] ?? ''));
    $old['username'] = trim((string) ($_POST['username'] ?? ''));
    $old['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
    $old['telp'] = preg_replace('/[\s-]+/', '', trim((string) ($_POST['telp'] ?? ''))) ?? '';
    $old['email'] = trim((string) ($_POST['email'] ?? ''));

    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
    $captchaInput = trim((string) ($_POST['captcha'] ?? ''));

    $expectedCaptcha = (string) ($_SESSION['register_captcha'] ?? '');
    // Segera hapus kode captcha lama agar satu kode hanya berlaku untuk satu percobaan.
    unset($_SESSION['register_captcha']);

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $formError = 'Sesi formulir tidak valid. Muat ulang halaman lalu kirim kembali pendaftaran Anda.';
    } else {
        if ($old['nama'] === '') {
            $errors['nama'] = 'Nama wajib diisi.';
        } elseif (!preg_match('/^[\p{L}\s]{2,100}$/u', $old['nama'])) {
            $errors['nama'] = 'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).';
        }

        if ($old['username'] === '') {
            $errors['username'] = 'Username wajib diisi.';
        } elseif (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $old['username'])) {
            $errors['username'] = 'Username harus 4 sampai 20 karakter (huruf, angka, atau underscore).';
        }

        if ($old['alamat'] === '') {
            $errors['alamat'] = 'Alamat wajib diisi.';
        } elseif (mb_strlen($old['alamat']) < 5) {
            $errors['alamat'] = 'Alamat terlalu singkat, tulis minimal 5 karakter.';
        }

        if ($old['telp'] === '') {
            $errors['telp'] = 'Nomor telepon wajib diisi.';
        } elseif (!preg_match('/^(08|\+62)[0-9]{8,11}$/', $old['telp'])) {
            $errors['telp'] = 'Nomor telepon harus diawali 08 atau +62 dengan total 10 sampai 13 digit angka.';
        }

        if ($old['email'] === '') {
            $errors['email'] = 'Email wajib diisi.';
        } elseif (
            !filter_var($old['email'], FILTER_VALIDATE_EMAIL)
            || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $old['email'])
            || strlen($old['email']) > 150
        ) {
            $errors['email'] = 'Format email tidak valid (contoh: nama@domain.com).';
        }

        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password minimal terdiri dari 8 karakter.';
        }

        if ($passwordConfirm === '') {
            $errors['password_confirm'] = 'Konfirmasi password wajib diisi.';
        } elseif (!hash_equals($password, $passwordConfirm)) {
            $errors['password_confirm'] = 'Konfirmasi password tidak sama dengan password.';
        }

        if ($captchaInput === '') {
            $errors['captcha'] = 'Kode captcha wajib diisi.';
        } elseif ($expectedCaptcha === '' || !hash_equals(strtolower($expectedCaptcha), strtolower($captchaInput))) {
            $errors['captcha'] = 'Kode captcha tidak cocok. Silakan coba lagi dengan kode baru.';
        }

        $hasPhoto = isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasPhoto) {
            $uploadErr = (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadErr === UPLOAD_ERR_INI_SIZE || $uploadErr === UPLOAD_ERR_FORM_SIZE) {
                $errors['foto'] = 'Ukuran foto maksimal 2 MB.';
            } elseif ($uploadErr !== UPLOAD_ERR_OK) {
                $errors['foto'] = 'Foto profil gagal diunggah. Silakan pilih file kembali.';
            } else {
                $maxBytes = 2 * 1024 * 1024;
                if (((int) ($_FILES['foto']['size'] ?? 0)) > $maxBytes) {
                    $errors['foto'] = 'Ukuran foto maksimal 2 MB.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES['foto']['tmp_name']);
                    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
                        $errors['foto'] = 'Format foto harus JPG atau PNG asli (file PDF atau format lain ditolak).';
                    }
                }
            }
        }

        if (empty($errors)) {
            if ($pdo === null) {
                $formError = $dbError ?? 'Pendaftaran belum dapat diproses karena koneksi database tidak aktif.';
            } else {
                try {
                    $checkUserStmt = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
                    $checkUserStmt->execute([':username' => $old['username']]);
                    if ($checkUserStmt->fetch() !== false) {
                        $errors['username'] = 'Username sudah terdaftar. Silakan gunakan username lain.';
                    }

                    $checkEmailStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                    $checkEmailStmt->execute([':email' => $old['email']]);
                    if ($checkEmailStmt->fetch() !== false) {
                        $errors['email'] = 'Email sudah terdaftar. Silakan gunakan email lain.';
                    }

                    if (empty($errors)) {
                        $uploadedFilename = null;

                        if ($hasPhoto) {
                            $uploadResult = handle_image_upload($_FILES['foto'], 'users');
                            if (!$uploadResult['ok']) {
                                $errors['foto'] = $uploadResult['error'] ?? 'Gagal menyimpan foto profil.';
                            } else {
                                $uploadedFilename = $uploadResult['filename'] ?? null;
                            }
                        }

                        if (empty($errors)) {
                            try {
                                $insertStmt = $pdo->prepare(
                                    "INSERT INTO users (nama, username, alamat, telp, email, password, foto, role, status)
                                     VALUES (:nama, :username, :alamat, :telp, :email, :password, :foto, 'user', 'aktif')"
                                );
                                $insertStmt->execute([
                                    ':nama' => $old['nama'],
                                    ':username' => $old['username'],
                                    ':alamat' => $old['alamat'],
                                    ':telp' => $old['telp'],
                                    ':email' => $old['email'],
                                    ':password' => password_hash($password, PASSWORD_DEFAULT),
                                    ':foto' => $uploadedFilename,
                                ]);

                                $_SESSION['register_success'] = [
                                    'nama' => $old['nama'],
                                    'username' => $old['username'],
                                    'email' => $old['email'],
                                ];
                                header('Location: register.php');
                                exit;
                            } catch (PDOException $e) {
                                // Hapus file yang telanjur tersimpan jika insert database gagal.
                                if ($uploadedFilename !== null) {
                                    $savedPath = __DIR__ . '/uploads/users/' . basename($uploadedFilename);
                                    if (is_file($savedPath)) {
                                        @unlink($savedPath);
                                    }
                                }
                                $formError = 'Pendaftaran gagal disimpan ke database. Silakan coba lagi.';
                            }
                        }
                    }
                } catch (PDOException $e) {
                    $formError = 'Terjadi kendala saat memeriksa data ke database. Pastikan tabel users tersedia.';
                }
            }
        }
    }
}

$pageTitle = 'Daftar Kontributor | Nusantara Plate';
$pageDescription = 'Buat akun anggota kontributor Nusantara Plate untuk membagikan resep autentik dan galeri foto makanan tradisional daerah.';
$activeNav = 'register';

require __DIR__ . '/includes/header.php';
?>

<main id="konten-utama" class="auth-page">
  <section class="auth-section">
    <div class="page-container auth-grid">
      <aside class="auth-aside">
        <h1 class="auth-title" data-reveal-words="load">Daftar Anggota Nusantara Plate</h1>
        <p class="auth-lead">
          Bergabung sebagai kontributor untuk mendokumentasikan resep warisan keluarga, cerita asal-usul hidangan, dan foto masakan khas dari daerah Anda.
        </p>

        <div class="auth-rules-card">
          <h2 class="auth-rules-title">Ketentuan Pendaftaran</h2>
          <ol class="auth-rules-list">
            <li>Nama lengkap hanya berisi huruf dan spasi.</li>
            <li>Username unik, 4 sampai 20 karakter (huruf, angka, atau underscore).</li>
            <li>Nomor telepon diawali <code>08</code> atau <code>+62</code> dengan 10 sampai 12 digit angka.</li>
            <li>Password minimal 8 karakter dan wajib cocok dengan konfirmasi.</li>
            <li>Foto profil opsional dalam format JPG atau PNG asli, maksimal 2 MB.</li>
          </ol>
        </div>
      </aside>

      <div class="auth-card">
        <?php if ($dbError !== null): ?>
          <div class="alert-banner alert-banner--error" role="alert">
            <strong>Database belum siap.</strong> <?= e($dbError) ?>
          </div>
        <?php endif; ?>

        <?php if ($successData !== null): ?>
          <div class="alert-banner alert-banner--success" role="status">
            <strong>Pendaftaran berhasil.</strong>
            Akun atas nama <strong><?= e($successData['nama'] ?? '') ?></strong>
            (<code><?= e($successData['username'] ?? '') ?></code>, <?= e($successData['email'] ?? '') ?>)
            sudah tersimpan dengan status aktif dan role anggota.
            <div class="auth-success-actions register-actions">
              <a href="login.php" class="btn-sogan">Masuk Sekarang</a>
              <a href="index.php" class="btn-outline-nila">Kembali ke Beranda</a>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($formError !== null): ?>
          <div class="alert-banner alert-banner--error" role="alert">
            <strong>Pendaftaran ditolak.</strong> <?= e($formError) ?>
          </div>
        <?php endif; ?>

        <form
          id="registerForm"
          method="post"
          action="register.php"
          enctype="multipart/form-data"
          class="register-form"
          novalidate
        >
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <fieldset class="form-fieldset">
            <legend class="fieldset-legend">Identitas &amp; Kontak</legend>

            <div class="register-grid-2">
              <div>
                <label for="reg_nama" class="field-label">Nama lengkap <span class="req-mark" aria-hidden="true">*</span></label>
                <input
                  type="text"
                  id="reg_nama"
                  name="nama"
                  class="field-control<?= isset($errors['nama']) ? ' is-invalid' : '' ?>"
                  value="<?= e($old['nama']) ?>"
                  placeholder="Nama lengkap sesuai identitas"
                  autocomplete="name"
                  required
                  aria-describedby="reg_nama_err"
                  <?= isset($errors['nama']) ? 'aria-invalid="true"' : '' ?>
                >
                <p id="reg_nama_err" class="field-error" role="alert"><?= e($errors['nama'] ?? '') ?></p>
              </div>

              <div>
                <label for="reg_username" class="field-label">Username <span class="req-mark" aria-hidden="true">*</span></label>
                <input
                  type="text"
                  id="reg_username"
                  name="username"
                  class="field-control<?= isset($errors['username']) ? ' is-invalid' : '' ?>"
                  value="<?= e($old['username']) ?>"
                  placeholder="contoh_username"
                  autocomplete="username"
                  minlength="4"
                  maxlength="20"
                  required
                  aria-describedby="reg_username_err"
                  <?= isset($errors['username']) ? 'aria-invalid="true"' : '' ?>
                >
                <p id="reg_username_err" class="field-error" role="alert"><?= e($errors['username'] ?? '') ?></p>
              </div>
            </div>

            <div>
              <label for="reg_alamat" class="field-label">Alamat lengkap <span class="req-mark" aria-hidden="true">*</span></label>
              <textarea
                id="reg_alamat"
                name="alamat"
                rows="3"
                class="field-control field-textarea field-textarea--sm<?= isset($errors['alamat']) ? ' is-invalid' : '' ?>"
                placeholder="Nama jalan, kota/kabupaten, dan provinsi"
                autocomplete="street-address"
                required
                aria-describedby="reg_alamat_err"
                <?= isset($errors['alamat']) ? 'aria-invalid="true"' : '' ?>
              ><?= e($old['alamat']) ?></textarea>
              <p id="reg_alamat_err" class="field-error" role="alert"><?= e($errors['alamat'] ?? '') ?></p>
            </div>

            <div class="register-grid-2">
              <div>
                <label for="reg_telp" class="field-label">Nomor telepon <span class="req-mark" aria-hidden="true">*</span></label>
                <input
                  type="tel"
                  id="reg_telp"
                  name="telp"
                  class="field-control<?= isset($errors['telp']) ? ' is-invalid' : '' ?>"
                  value="<?= e($old['telp']) ?>"
                  placeholder="081234567890"
                  autocomplete="tel"
                  required
                  aria-describedby="reg_telp_err"
                  <?= isset($errors['telp']) ? 'aria-invalid="true"' : '' ?>
                >
                <p id="reg_telp_err" class="field-error" role="alert"><?= e($errors['telp'] ?? '') ?></p>
              </div>

              <div>
                <label for="reg_email" class="field-label">Alamat email <span class="req-mark" aria-hidden="true">*</span></label>
                <input
                  type="email"
                  id="reg_email"
                  name="email"
                  class="field-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                  value="<?= e($old['email']) ?>"
                  placeholder="nama@domain.com"
                  autocomplete="email"
                  required
                  aria-describedby="reg_email_err"
                  <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
                >
                <p id="reg_email_err" class="field-error" role="alert"><?= e($errors['email'] ?? '') ?></p>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-fieldset">
            <legend class="fieldset-legend">Keamanan Akun</legend>

            <div class="register-grid-2">
              <div>
                <label for="reg_password" class="field-label">Password <span class="req-mark" aria-hidden="true">*</span></label>
                <div class="password-input-wrap">
                  <input
                    type="password"
                    id="reg_password"
                    name="password"
                    class="field-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    aria-describedby="reg_password_err"
                    <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <button
                    type="button"
                    class="password-toggle-btn"
                    data-toggle-password="reg_password"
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
                <p id="reg_password_err" class="field-error" role="alert"><?= e($errors['password'] ?? '') ?></p>
              </div>

              <div>
                <label for="reg_password_confirm" class="field-label">Konfirmasi password <span class="req-mark" aria-hidden="true">*</span></label>
                <div class="password-input-wrap">
                  <input
                    type="password"
                    id="reg_password_confirm"
                    name="password_confirm"
                    class="field-control<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>"
                    placeholder="Ulangi password yang sama"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    aria-describedby="reg_password_confirm_err"
                    <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <button
                    type="button"
                    class="password-toggle-btn"
                    data-toggle-password="reg_password_confirm"
                    data-label-show="Tampilkan konfirmasi password"
                    data-label-hide="Sembunyikan konfirmasi password"
                    aria-pressed="false"
                    aria-label="Tampilkan konfirmasi password"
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
                <p id="reg_password_confirm_err" class="field-error" role="alert"><?= e($errors['password_confirm'] ?? '') ?></p>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-fieldset">
            <legend class="fieldset-legend">Foto Profil &amp; Verifikasi</legend>

            <div>
              <label for="reg_foto" class="field-label">Foto profil (opsional, JPG atau PNG maksimal 2 MB)</label>
              <input
                type="file"
                id="reg_foto"
                name="foto"
                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                class="field-control field-file<?= isset($errors['foto']) ? ' is-invalid' : '' ?>"
                aria-describedby="reg_foto_hint reg_foto_err"
                <?= isset($errors['foto']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="reg_foto_hint" class="field-hint">Tipe file asli diperiksa di server. File PDF atau foto di atas 2 MB akan ditolak.</p>
              <p id="reg_foto_err" class="field-error" role="alert"><?= e($errors['foto'] ?? '') ?></p>

              <div id="fotoPreviewWrap" class="photo-preview-wrap" hidden>
                <img id="fotoPreviewImg" src="" alt="Pratinjau foto profil" width="84" height="84">
                <div class="photo-preview-meta">
                  <p id="fotoPreviewName" class="photo-preview-name"></p>
                  <div class="photo-preview-actions">
                    <button type="button" id="fotoReCropBtn" class="btn-outline-nila btn-compact">Potong Ulang</button>
                    <button type="button" id="fotoPreviewClear" class="btn-link-editorial">Hapus foto</button>
                  </div>
                </div>
              </div>
            </div>

            <div>
              <label for="reg_captcha" class="field-label">Kode verifikasi (Captcha) <span class="req-mark" aria-hidden="true">*</span></label>
              <div class="captcha-row">
                <img
                  id="captchaImg"
                  src="captcha.php?t=<?= time() ?>"
                  alt="Gambar kode verifikasi captcha"
                  width="188"
                  height="56"
                  class="captcha-image"
                >
                <button type="button" id="captchaRefreshBtn" class="btn-outline-nila">
                  Ganti Kode
                </button>
              </div>
              <input
                type="text"
                id="reg_captcha"
                name="captcha"
                class="field-control captcha-input<?= isset($errors['captcha']) ? ' is-invalid' : '' ?>"
                placeholder="Ketik 5 karakter kode di atas"
                autocomplete="off"
                maxlength="5"
                required
                aria-describedby="reg_captcha_err"
                <?= isset($errors['captcha']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="reg_captcha_err" class="field-error" role="alert"><?= e($errors['captcha'] ?? '') ?></p>
            </div>
          </fieldset>

          <div class="register-actions">
            <button type="submit" id="registerSubmitBtn" class="btn-sogan">Daftar Akun</button>
            <a href="index.php" class="btn-outline-nila">Batal</a>
          </div>

          <p class="auth-switch-note">
            Sudah memiliki akun? <a href="login.php" class="btn-link-editorial">Masuk di sini</a>
          </p>
        </form>
      </div>
    </div>
  </section>
</main>

<div
  id="cropModalBackdrop"
  class="np-modal-backdrop"
  role="dialog"
  aria-modal="true"
  aria-labelledby="cropModalTitle"
  hidden
>
  <div class="np-modal-dialog crop-modal-dialog" data-lenis-prevent>
    <div class="np-modal-header">
      <h2 id="cropModalTitle" class="np-modal-title">Atur &amp; Potong Foto Profil</h2>
      <button type="button" id="cropModalClose" class="np-modal-close" aria-label="Batalkan pemotongan foto">
        Tutup
      </button>
    </div>
    <div class="np-modal-body crop-modal-body">
      <p class="crop-hint">
        Geser foto untuk mengatur posisi wajah di tengah lingkaran, lalu gunakan penggeser zoom di bawah.
      </p>

      <div class="crop-stage-wrap">
        <canvas
          id="cropCanvas"
          width="280"
          height="280"
          class="crop-canvas"
          tabindex="0"
          aria-label="Area pemotongan foto profil. Seret dengan mouse, sentuh, atau gunakan tombol panah untuk menggeser."
        ></canvas>
      </div>

      <div class="crop-controls">
        <div class="crop-zoom-header">
          <label for="cropZoomRange" class="field-label" style="margin-bottom:0;">Perbesar (Zoom)</label>
          <span id="cropZoomValue" class="crop-zoom-value">100%</span>
        </div>
        <input
          type="range"
          id="cropZoomRange"
          min="1"
          max="3"
          step="0.02"
          value="1"
          class="crop-zoom-range"
        >
      </div>

      <div class="crop-actions">
        <button type="button" id="cropApplyBtn" class="btn-sogan">Gunakan Foto Ini</button>
        <button type="button" id="cropResetBtn" class="btn-outline-nila">Reset Posisi</button>
        <button type="button" id="cropCancelBtn" class="btn-link-editorial">Batal</button>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
