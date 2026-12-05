<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$dbError = null;
$pdo = get_db_connection($dbError);

$profile = require_user_segment($pdo);
$userId = (int) ($profile['id'] ?? 0);

$flashSuccess = get_flash('flash_success');
$flashError = get_flash('flash_error');

$profileErrors = [];
$passwordErrors = [];
$profileSubmitError = null;
$passwordSubmitError = null;

$formValues = [
    'nama' => (string) ($profile['nama'] ?? ''),
    'alamat' => (string) ($profile['alamat'] ?? ''),
    'telp' => (string) ($profile['telp'] ?? ''),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['form_action'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        if ($action === 'change_password') {
            $passwordSubmitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        } else {
            $profileSubmitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        }
    } elseif ($pdo === null) {
        if ($action === 'change_password') {
            $passwordSubmitError = 'Perubahan password belum dapat disimpan karena koneksi database tidak aktif.';
        } else {
            $profileSubmitError = 'Perubahan profil belum dapat disimpan karena koneksi database tidak aktif.';
        }
    } elseif ($action === 'update_profile') {
        $formValues['nama'] = trim((string) ($_POST['nama'] ?? ''));
        $formValues['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
        $rawTelp = trim((string) ($_POST['telp'] ?? ''));
        $cleanTelp = preg_replace('/[\s-]+/', '', $rawTelp) ?? $rawTelp;
        $formValues['telp'] = $cleanTelp;
        $removePhoto = ((string) ($_POST['hapus_foto'] ?? '') === '1');

        if ($formValues['nama'] === '') {
            $profileErrors['nama'] = 'Nama lengkap wajib diisi.';
        } elseif (!preg_match('/^[\p{L}\s]{2,100}$/u', $formValues['nama'])) {
            $profileErrors['nama'] = 'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).';
        }

        if ($formValues['alamat'] === '') {
            $profileErrors['alamat'] = 'Kota / domisili wajib diisi.';
        } elseif (mb_strlen($formValues['alamat']) < 3) {
            $profileErrors['alamat'] = 'Kota / domisili minimal terdiri dari 3 karakter.';
        }

        if ($cleanTelp === '') {
            $profileErrors['telp'] = 'Nomor telepon wajib diisi.';
        } elseif (!preg_match('/^(08|\+62)[0-9]{8,11}$/', $cleanTelp)) {
            $profileErrors['telp'] = 'Nomor telepon harus diawali 08 atau +62 dengan total 10 sampai 13 digit angka.';
        }

        $hasUpload = isset($_FILES['foto']) && (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $newPhotoName = null;

        if (empty($profileErrors) && $hasUpload) {
            $uploadResult = handle_image_upload($_FILES['foto'], 'users');
            if (!$uploadResult['ok']) {
                $profileErrors['foto'] = $uploadResult['error'] ?? 'Foto profil gagal diunggah.';
            } else {
                $newPhotoName = $uploadResult['filename'] ?? null;
            }
        }

        if (empty($profileErrors)) {
            $oldPhoto = $profile['foto'] ?? null;
            $finalPhoto = $oldPhoto;

            if ($newPhotoName !== null) {
                $finalPhoto = $newPhotoName;
            } elseif ($removePhoto) {
                $finalPhoto = null;
            }

            try {
                $upd = $pdo->prepare(
                    'UPDATE users
                     SET nama = :nama, alamat = :alamat, telp = :telp, foto = :foto
                     WHERE id = :id'
                );
                $upd->execute([
                    ':nama' => $formValues['nama'],
                    ':alamat' => $formValues['alamat'],
                    ':telp' => $formValues['telp'],
                    ':foto' => $finalPhoto,
                    ':id' => $userId,
                ]);

                if ($oldPhoto !== null && $oldPhoto !== $finalPhoto) {
                    delete_upload_file($oldPhoto, 'users');
                }

                $_SESSION['user']['nama'] = $formValues['nama'];
                $_SESSION['user']['foto'] = $finalPhoto;
                $_SESSION['flash_success'] = 'Data profil Anda berhasil diperbarui.';
                header('Location: profil.php');
                exit;
            } catch (PDOException $e) {
                if ($newPhotoName !== null) {
                    delete_upload_file($newPhotoName, 'users');
                }
                $profileSubmitError = 'Terjadi kendala saat menyimpan perubahan profil ke database.';
            }
        }
    } elseif ($action === 'change_password') {
        $oldPass = (string) ($_POST['password_lama'] ?? '');
        $newPass = (string) ($_POST['password_baru'] ?? '');
        $confirmPass = (string) ($_POST['password_konfirmasi'] ?? '');

        if ($oldPass === '') {
            $passwordErrors['password_lama'] = 'Password lama wajib diisi.';
        }

        if ($newPass === '') {
            $passwordErrors['password_baru'] = 'Password baru wajib diisi.';
        } elseif (strlen($newPass) < 8) {
            $passwordErrors['password_baru'] = 'Password baru minimal terdiri dari 8 karakter.';
        }

        if ($confirmPass === '') {
            $passwordErrors['password_konfirmasi'] = 'Konfirmasi password baru wajib diisi.';
        } elseif ($newPass !== $confirmPass) {
            $passwordErrors['password_konfirmasi'] = 'Konfirmasi password baru tidak sama dengan password baru.';
        }

        if (empty($passwordErrors)) {
            try {
                $pStmt = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
                $pStmt->execute([':id' => $userId]);
                $storedHash = $pStmt->fetchColumn();

                if (!is_string($storedHash) || !password_verify($oldPass, $storedHash)) {
                    $passwordErrors['password_lama'] = 'Password lama yang Anda masukkan tidak sesuai.';
                } elseif (password_verify($newPass, $storedHash)) {
                    $passwordErrors['password_baru'] = 'Password baru harus berbeda dari password lama.';
                } else {
                    $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                    $updPass = $pdo->prepare('UPDATE users SET password = :pw WHERE id = :id');
                    $updPass->execute([
                        ':pw' => $newHash,
                        ':id' => $userId,
                    ]);

                    session_regenerate_id(true);
                    $_SESSION['flash_success'] = 'Password akun Anda berhasil diganti.';
                    header('Location: profil.php#ganti-password');
                    exit;
                }
            } catch (PDOException $e) {
                $passwordSubmitError = 'Gagal memperbarui password di database. Silakan coba lagi.';
            }
        }
    }
}

$avatarRelative = resolve_upload_image($profile['foto'] ?? null, 'users');
$initials = user_initials((string) ($profile['nama'] ?? 'NP'));

$eyeOpenSvg = '<svg class="eye-icon eye-icon--open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M2.5 12.5C5 8 8.3 6 12 6s7 2 9.5 6.5C19 17 15.7 19 12 19s-7-2-9.5-6.5Z"/><circle cx="12" cy="12.5" r="3" fill="currentColor" stroke="none"/><circle cx="10.9" cy="11.4" r="0.95" fill="#FFFFFF" stroke="none"/><path d="M12 6V3M8.5 6.6L7.2 3.9M15.5 6.6L16.8 3.9M5.3 8.4L3.5 6.2M18.7 8.4L20.5 6.2"/></svg>';
$eyeClosedSvg = '<svg class="eye-icon eye-icon--closed" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9.5C5.6 13.8 8.6 15.5 12 15.5s6.4-1.7 9-6"/><path d="M12 15.5V19M8.5 14.9L7.2 18M15.5 14.9L16.8 18M5.3 13.1L3.4 15.5M18.7 13.1L20.6 15.5"/></svg>';

$basePath = '../';
$pageTitle = 'Edit Profil | Nusantara Plate';
$pageDescription = 'Perbarui nama, alamat, nomor telepon, foto profil, dan password akun anggota Nusantara Plate.';
$activeNav = 'dashboard';
$activeUserNav = 'profil';

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Edit Profil dan Keamanan</h1>
          <p class="section-subtitle">
            Perbarui identitas kontributor serta ganti password akun Anda secara berkala.
          </p>
        </div>
        <div class="register-actions">
          <a href="dashboard.php" class="btn-outline-nila">Kembali ke Dashboard</a>
        </div>
      </div>

      <?php require __DIR__ . '/../includes/user_nav.php'; ?>

      <?php if ($dbError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <?php if ($flashSuccess !== null): ?>
        <div class="alert-banner alert-banner--success" role="status">
          <strong>Berhasil.</strong> <?= e($flashSuccess) ?>
        </div>
      <?php endif; ?>

      <?php if ($flashError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($flashError) ?></div>
      <?php endif; ?>

      <div class="user-forms-grid">
        <section class="dash-card" aria-labelledby="heading-edit-profil">
          <h2 id="heading-edit-profil" class="dash-card-title">Data Profil Anggota</h2>

          <?php if ($profileSubmitError !== null): ?>
            <div class="alert-banner alert-banner--error" role="alert"><?= e($profileSubmitError) ?></div>
          <?php endif; ?>

          <form
            id="profileEditForm"
            method="post"
            action="profil.php"
            enctype="multipart/form-data"
            class="vertical-form"
            novalidate
          >
            <input type="hidden" name="form_action" value="update_profile">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="dash-profile-head dash-profile-head--editable">
              <div class="avatar-picker-wrap">
                <button
                  type="button"
                  id="avatarMenuToggle"
                  class="avatar-picker-trigger"
                  aria-haspopup="menu"
                  aria-expanded="false"
                  aria-controls="avatarActionMenu"
                  aria-label="Ubah atau hapus foto profil"
                  title="Ubah atau hapus foto profil"
                >
                  <img
                    id="profileAvatarCurrent"
                    src="<?= $avatarRelative !== null ? '../' . e($avatarRelative) : '' ?>"
                    data-original-src="<?= $avatarRelative !== null ? '../' . e($avatarRelative) : '' ?>"
                    alt="Foto profil <?= e($profile['nama'] ?? '') ?>"
                    class="dash-avatar dash-avatar--lg"
                    width="84"
                    height="84"
                    <?= $avatarRelative === null ? 'hidden' : '' ?>
                  >
                  <span
                    id="profileAvatarFallback"
                    class="dash-avatar dash-avatar--lg dash-avatar--initials"
                    aria-hidden="true"
                    <?= $avatarRelative !== null ? 'hidden' : '' ?>
                  >
                    <?= e($initials) ?>
                  </span>
                  <span class="avatar-edit-badge" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 20h9"/>
                      <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                    </svg>
                  </span>
                </button>

                <div id="avatarActionMenu" class="avatar-action-menu" role="menu" aria-label="Opsi foto profil" hidden>
                  <button type="button" id="avatarChooseBtn" class="avatar-menu-item" role="menuitem">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <rect x="3" y="3" width="18" height="18" rx="2"/>
                      <circle cx="8.5" cy="8.5" r="1.5"/>
                      <path d="m21 15-5-5L5 21"/>
                    </svg>
                    <span>Pilih dari galeri</span>
                  </button>
                  <button
                    type="button"
                    id="avatarRemoveBtn"
                    class="avatar-menu-item avatar-menu-item--danger"
                    role="menuitem"
                    <?= $avatarRelative === null ? 'hidden' : '' ?>
                  >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M3 6h18"/>
                      <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                      <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    <span>Hapus foto profil</span>
                  </button>
                </div>

                <input type="hidden" id="prof_hapus_foto" name="hapus_foto" value="0">
                <input
                  type="file"
                  id="prof_foto"
                  name="foto"
                  accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                  class="sr-only"
                  tabindex="-1"
                  aria-label="Pilih foto profil (JPG atau PNG, maksimal 2 MB)"
                  aria-describedby="prof_foto_err"
                  <?= isset($profileErrors['foto']) ? 'aria-invalid="true"' : '' ?>
                >
              </div>

              <div class="avatar-picker-meta">
                <p class="contributor-name" style="margin:0;"><?= e($profile['nama'] ?? '') ?></p>
                <p class="dash-muted" style="margin:0.1rem 0 0;">@<?= e($profile['username'] ?? '') ?> &middot; <?= e($profile['email'] ?? '') ?></p>
                <p class="field-hint" style="margin:0.35rem 0 0;">
                  Klik foto atau ikon pensil untuk mengganti atau menghapus foto (JPG/PNG, maks 2 MB).
                </p>

                <div id="fotoPreviewWrap" class="avatar-staged-actions" hidden>
                  <span id="fotoPreviewName" class="avatar-staged-name"></span>
                  <div class="photo-preview-actions">
                    <button type="button" id="fotoReCropBtn" class="btn-outline-nila btn-compact">Potong Ulang</button>
                    <button type="button" id="fotoPreviewClear" class="btn-link-editorial">Batal ganti</button>
                  </div>
                </div>

                <div id="avatarRemoveNotice" class="avatar-remove-notice" hidden>
                  <span>Foto profil akan dihapus saat disimpan.</span>
                  <button type="button" id="avatarUndoRemoveBtn" class="btn-link-editorial" style="min-height:auto;padding:0;">Batalkan</button>
                </div>

                <p id="prof_foto_err" class="field-error" role="alert"><?= e($profileErrors['foto'] ?? '') ?></p>
              </div>
            </div>

            <div>
              <label for="prof_nama" class="field-label">Nama lengkap <span class="req-mark">*</span></label>
              <input
                type="text"
                id="prof_nama"
                name="nama"
                class="field-control<?= isset($profileErrors['nama']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['nama']) ?>"
                autocomplete="name"
                required
                aria-describedby="prof_nama_err"
                <?= isset($profileErrors['nama']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="prof_nama_err" class="field-error" role="alert"><?= e($profileErrors['nama'] ?? '') ?></p>
            </div>

            <div>
              <label for="prof_telp" class="field-label">Nomor telepon <span class="req-mark">*</span></label>
              <input
                type="tel"
                id="prof_telp"
                name="telp"
                class="field-control<?= isset($profileErrors['telp']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['telp']) ?>"
                placeholder="081234567890 atau +6281234567890"
                autocomplete="tel"
                required
                aria-describedby="prof_telp_err"
                <?= isset($profileErrors['telp']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="prof_telp_err" class="field-error" role="alert"><?= e($profileErrors['telp'] ?? '') ?></p>
            </div>

            <div>
              <label for="prof_alamat" class="field-label">Kota / Domisili <span class="req-mark">*</span></label>
              <input
                type="text"
                id="prof_alamat"
                name="alamat"
                class="field-control<?= isset($profileErrors['alamat']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['alamat']) ?>"
                placeholder="Contoh: Kota Kediri, Jawa Timur"
                autocomplete="address-level2"
                required
                aria-describedby="prof_alamat_err"
                <?= isset($profileErrors['alamat']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="prof_alamat_err" class="field-error" role="alert"><?= e($profileErrors['alamat'] ?? '') ?></p>
            </div>

            <div class="register-actions">
              <button type="submit" id="profileSubmitBtn" class="btn-sogan">Simpan Perubahan Profil</button>
            </div>
          </form>
        </section>

        <section id="ganti-password" class="dash-card" aria-labelledby="heading-ganti-password">
          <h2 id="heading-ganti-password" class="dash-card-title">Ganti Password</h2>
          <p class="dash-muted" style="margin:0 0 1rem;">
            Demi keamanan akun, masukkan password lama terlebih dahulu sebelum menetapkan password baru.
          </p>

          <?php if ($passwordSubmitError !== null): ?>
            <div class="alert-banner alert-banner--error" role="alert"><?= e($passwordSubmitError) ?></div>
          <?php endif; ?>

          <form
            id="passwordChangeForm"
            method="post"
            action="profil.php#ganti-password"
            class="vertical-form"
            novalidate
          >
            <input type="hidden" name="form_action" value="change_password">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div>
              <label for="pw_lama" class="field-label">Password lama <span class="req-mark">*</span></label>
              <div class="password-input-wrap">
                <input
                  type="password"
                  id="pw_lama"
                  name="password_lama"
                  class="field-control password-field<?= isset($passwordErrors['password_lama']) ? ' is-invalid' : '' ?>"
                  autocomplete="current-password"
                  required
                  aria-describedby="pw_lama_err"
                  <?= isset($passwordErrors['password_lama']) ? 'aria-invalid="true"' : '' ?>
                >
                <button
                  type="button"
                  class="password-toggle-btn"
                  data-toggle-password="pw_lama"
                  data-label-show="Tampilkan password lama"
                  data-label-hide="Sembunyikan password lama"
                  aria-label="Tampilkan password lama"
                  aria-pressed="false"
                >
                  <?= $eyeClosedSvg . $eyeOpenSvg ?>
                </button>
              </div>
              <p id="pw_lama_err" class="field-error" role="alert"><?= e($passwordErrors['password_lama'] ?? '') ?></p>
            </div>

            <div>
              <label for="pw_baru" class="field-label">Password baru <span class="req-mark">*</span></label>
              <div class="password-input-wrap">
                <input
                  type="password"
                  id="pw_baru"
                  name="password_baru"
                  class="field-control password-field<?= isset($passwordErrors['password_baru']) ? ' is-invalid' : '' ?>"
                  placeholder="Minimal 8 karakter"
                  autocomplete="new-password"
                  required
                  aria-describedby="pw_baru_err"
                  <?= isset($passwordErrors['password_baru']) ? 'aria-invalid="true"' : '' ?>
                >
                <button
                  type="button"
                  class="password-toggle-btn"
                  data-toggle-password="pw_baru"
                  data-label-show="Tampilkan password baru"
                  data-label-hide="Sembunyikan password baru"
                  aria-label="Tampilkan password baru"
                  aria-pressed="false"
                >
                  <?= $eyeClosedSvg . $eyeOpenSvg ?>
                </button>
              </div>
              <p id="pw_baru_err" class="field-error" role="alert"><?= e($passwordErrors['password_baru'] ?? '') ?></p>
            </div>

            <div>
              <label for="pw_konfirmasi" class="field-label">Konfirmasi password baru <span class="req-mark">*</span></label>
              <div class="password-input-wrap">
                <input
                  type="password"
                  id="pw_konfirmasi"
                  name="password_konfirmasi"
                  class="field-control password-field<?= isset($passwordErrors['password_konfirmasi']) ? ' is-invalid' : '' ?>"
                  placeholder="Ulangi password baru"
                  autocomplete="new-password"
                  required
                  aria-describedby="pw_konfirmasi_err"
                  <?= isset($passwordErrors['password_konfirmasi']) ? 'aria-invalid="true"' : '' ?>
                >
                <button
                  type="button"
                  class="password-toggle-btn"
                  data-toggle-password="pw_konfirmasi"
                  data-label-show="Tampilkan konfirmasi password baru"
                  data-label-hide="Sembunyikan konfirmasi password baru"
                  aria-label="Tampilkan konfirmasi password baru"
                  aria-pressed="false"
                >
                  <?= $eyeClosedSvg . $eyeOpenSvg ?>
                </button>
              </div>
              <p id="pw_konfirmasi_err" class="field-error" role="alert"><?= e($passwordErrors['password_konfirmasi'] ?? '') ?></p>
            </div>

            <div class="register-actions">
              <button type="submit" id="passwordSubmitBtn" class="btn-outline-nila">Perbarui Password</button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/crop_modal.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
