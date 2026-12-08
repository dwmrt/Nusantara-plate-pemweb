<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin('../login.php', '../');

$currentAdmin = current_user();
$currentAdminId = (int) ($currentAdmin['id'] ?? 0);

$dbError = null;
$pdo = get_db_connection($dbError);

$flashSuccess = get_flash('flash_success');
$flashError = get_flash('flash_error');

$errors = [];
$submitError = null;
$showForm = isset($_GET['tambah']);
$editingUser = null;

$formValues = [
    'id' => 0,
    'nama' => '',
    'username' => '',
    'email' => '',
    'telp' => '',
    'alamat' => '',
    'role' => 'user',
    'status' => 'aktif',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['form_action'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $submitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $showForm = ($action === 'save_user');
    } elseif ($pdo === null) {
        $submitError = 'Aksi tidak dapat diproses karena koneksi database tidak aktif.';
        $showForm = ($action === 'save_user');
    } elseif ($action === 'toggle_status') {
        $targetId = filter_var($_POST['target_id'] ?? null, FILTER_VALIDATE_INT);
        $nextStatus = (string) ($_POST['next_status'] ?? '');

        if (!is_int($targetId) || $targetId <= 0 || !in_array($nextStatus, ['aktif', 'nonaktif'], true)) {
            $_SESSION['flash_error'] = 'Permintaan perubahan status akun tidak valid.';
            header('Location: users.php');
            exit;
        }

        if ($targetId === $currentAdminId && $nextStatus === 'nonaktif') {
            $_SESSION['flash_error'] = 'Anda tidak dapat menonaktifkan akun admin yang sedang Anda gunakan.';
            header('Location: users.php');
            exit;
        }

        try {
            $upd = $pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
            $upd->execute([':status' => $nextStatus, ':id' => $targetId]);
            $_SESSION['flash_success'] = $nextStatus === 'nonaktif'
                ? 'Akun berhasil dinonaktifkan dan tidak dapat digunakan untuk login.'
                : 'Akun berhasil diaktifkan kembali.';
            header('Location: users.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal mengubah status akun di database.';
        }
    } elseif ($action === 'delete_user') {
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($deleteId) || $deleteId <= 0) {
            $_SESSION['flash_error'] = 'ID akun tidak valid.';
            header('Location: users.php');
            exit;
        }

        if ($deleteId === $currentAdminId) {
            $_SESSION['flash_error'] = 'Anda tidak dapat menghapus akun admin yang sedang aktif digunakan.';
            header('Location: users.php');
            exit;
        }

        try {
            $uStmt = $pdo->prepare('SELECT id, foto FROM users WHERE id = :id LIMIT 1');
            $uStmt->execute([':id' => $deleteId]);
            $targetUser = $uStmt->fetch();

            if ($targetUser === false) {
                $_SESSION['flash_error'] = 'Akun yang akan dihapus tidak ditemukan.';
                header('Location: users.php');
                exit;
            }

            $artFiles = $pdo->prepare('SELECT gambar FROM articles WHERE user_id = :uid AND gambar IS NOT NULL');
            $artFiles->execute([':uid' => $deleteId]);
            $articleImages = $artFiles->fetchAll(PDO::FETCH_COLUMN);

            $extraArtImages = [];
            try {
                $epStmt = $pdo->prepare(
                    'SELECT ap.file_foto
                     FROM article_photos ap
                     INNER JOIN articles a ON a.id = ap.article_id
                     WHERE a.user_id = :uid'
                );
                $epStmt->execute([':uid' => $deleteId]);
                $extraArtImages = $epStmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (PDOException $e) {
                $extraArtImages = [];
            }

            $galFiles = $pdo->prepare('SELECT file_foto FROM gallery WHERE user_id = :uid');
            $galFiles->execute([':uid' => $deleteId]);
            $galleryImages = $galFiles->fetchAll(PDO::FETCH_COLUMN);

            $extraGalImages = [];
            try {
                $egStmt = $pdo->prepare(
                    'SELECT gp.file_foto
                     FROM gallery_photos gp
                     INNER JOIN gallery g ON g.id = gp.gallery_id
                     WHERE g.user_id = :uid'
                );
                $egStmt->execute([':uid' => $deleteId]);
                $extraGalImages = $egStmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (PDOException $e) {
                $extraGalImages = [];
            }

            $del = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $del->execute([':id' => $deleteId]);

            if (!empty($targetUser['foto'])) {
                delete_upload_file((string) $targetUser['foto'], 'users');
            }
            foreach (array_merge($articleImages, $extraArtImages) as $img) {
                delete_upload_file((string) $img, 'articles');
            }
            foreach (array_merge($galleryImages, $extraGalImages) as $img) {
                delete_upload_file((string) $img, 'gallery');
            }

            $_SESSION['flash_success'] = 'Akun beserta seluruh konten terkait berhasil dihapus.';
            header('Location: users.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal menghapus akun dari database.';
        }
    } elseif ($action === 'save_user') {
        $showForm = true;
        $editId = filter_var($_POST['user_id'] ?? 0, FILTER_VALIDATE_INT);
        $editId = (is_int($editId) && $editId > 0) ? $editId : 0;

        $formValues['id'] = $editId;
        $formValues['nama'] = trim((string) ($_POST['nama'] ?? ''));
        $formValues['username'] = trim((string) ($_POST['username'] ?? ''));
        $formValues['email'] = trim((string) ($_POST['email'] ?? ''));
        $rawTelp = trim((string) ($_POST['telp'] ?? ''));
        $formValues['telp'] = preg_replace('/[\s-]+/', '', $rawTelp) ?? $rawTelp;
        $formValues['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
        $formValues['role'] = (string) ($_POST['role'] ?? 'user');
        $formValues['status'] = (string) ($_POST['status'] ?? 'aktif');
        $passwordInput = (string) ($_POST['password'] ?? '');

        if ($formValues['nama'] === '') {
            $errors['nama'] = 'Nama lengkap wajib diisi.';
        } elseif (!preg_match('/^[\p{L}\s]{2,100}$/u', $formValues['nama'])) {
            $errors['nama'] = 'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).';
        }

        if ($formValues['username'] === '') {
            $errors['username'] = 'Username wajib diisi.';
        } elseif (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $formValues['username'])) {
            $errors['username'] = 'Username harus 4 sampai 20 karakter (huruf, angka, atau underscore).';
        }

        if ($formValues['email'] === '') {
            $errors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) || strlen($formValues['email']) > 150) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }

        if ($formValues['telp'] === '') {
            $errors['telp'] = 'Nomor telepon wajib diisi.';
        } elseif (!preg_match('/^(08|\+62)[0-9]{8,11}$/', $formValues['telp'])) {
            $errors['telp'] = 'Nomor telepon harus diawali 08 atau +62 (10 sampai 13 digit).';
        }

        if ($formValues['alamat'] === '') {
            $errors['alamat'] = 'Kota / domisili wajib diisi.';
        } elseif (mb_strlen($formValues['alamat']) < 3) {
            $errors['alamat'] = 'Kota / domisili minimal terdiri dari 3 karakter.';
        }

        if (!in_array($formValues['role'], ['user', 'admin'], true)) {
            $errors['role'] = 'Role tidak valid.';
        }

        if (!in_array($formValues['status'], ['aktif', 'nonaktif'], true)) {
            $errors['status'] = 'Status akun tidak valid.';
        }

        if ($editId === $currentAdminId) {
            if ($formValues['role'] !== 'admin') {
                $errors['role'] = 'Anda tidak dapat menurunkan role akun admin Anda sendiri.';
            }
            if ($formValues['status'] !== 'aktif') {
                $errors['status'] = 'Anda tidak dapat menonaktifkan akun admin Anda sendiri.';
            }
        }

        if ($editId === 0) {
            if ($passwordInput === '') {
                $errors['password'] = 'Password wajib diisi untuk akun baru.';
            } elseif (strlen($passwordInput) < 8) {
                $errors['password'] = 'Password minimal terdiri dari 8 karakter.';
            }
        } elseif ($passwordInput !== '' && strlen($passwordInput) < 8) {
            $errors['password'] = 'Password baru minimal terdiri dari 8 karakter.';
        }

        if (empty($errors)) {
            try {
                $dupStmt = $pdo->prepare(
                    'SELECT id, username, email
                     FROM users
                     WHERE (username = :uname OR email = :email) AND id <> :self_id
                     LIMIT 1'
                );
                $dupStmt->execute([
                    ':uname' => $formValues['username'],
                    ':email' => $formValues['email'],
                    ':self_id' => $editId,
                ]);
                $dup = $dupStmt->fetch();
                if ($dup !== false) {
                    if (strcasecmp((string) $dup['username'], $formValues['username']) === 0) {
                        $errors['username'] = 'Username sudah digunakan akun lain.';
                    }
                    if (strcasecmp((string) $dup['email'], $formValues['email']) === 0) {
                        $errors['email'] = 'Email sudah terdaftar pada akun lain.';
                    }
                }
            } catch (PDOException $e) {
                $submitError = 'Gagal memeriksa keunikan username/email di database.';
            }
        }

        if (empty($errors) && $submitError === null) {
            try {
                if ($editId > 0) {
                    if ($passwordInput !== '') {
                        $upd = $pdo->prepare(
                            'UPDATE users
                             SET nama = :nama, username = :username, email = :email, telp = :telp,
                                 alamat = :alamat, role = :role, status = :status, password = :password
                             WHERE id = :id'
                        );
                        $upd->execute([
                            ':nama' => $formValues['nama'],
                            ':username' => $formValues['username'],
                            ':email' => $formValues['email'],
                            ':telp' => $formValues['telp'],
                            ':alamat' => $formValues['alamat'],
                            ':role' => $formValues['role'],
                            ':status' => $formValues['status'],
                            ':password' => password_hash($passwordInput, PASSWORD_DEFAULT),
                            ':id' => $editId,
                        ]);
                    } else {
                        $upd = $pdo->prepare(
                            'UPDATE users
                             SET nama = :nama, username = :username, email = :email, telp = :telp,
                                 alamat = :alamat, role = :role, status = :status
                             WHERE id = :id'
                        );
                        $upd->execute([
                            ':nama' => $formValues['nama'],
                            ':username' => $formValues['username'],
                            ':email' => $formValues['email'],
                            ':telp' => $formValues['telp'],
                            ':alamat' => $formValues['alamat'],
                            ':role' => $formValues['role'],
                            ':status' => $formValues['status'],
                            ':id' => $editId,
                        ]);
                    }

                    if ($editId === $currentAdminId) {
                        $_SESSION['user']['nama'] = $formValues['nama'];
                        $_SESSION['user']['username'] = $formValues['username'];
                        $_SESSION['user']['email'] = $formValues['email'];
                    }

                    $_SESSION['flash_success'] = 'Data akun berhasil diperbarui.';
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO users (nama, username, alamat, telp, email, password, role, status)
                         VALUES (:nama, :username, :alamat, :telp, :email, :password, :role, :status)'
                    );
                    $ins->execute([
                        ':nama' => $formValues['nama'],
                        ':username' => $formValues['username'],
                        ':alamat' => $formValues['alamat'],
                        ':telp' => $formValues['telp'],
                        ':email' => $formValues['email'],
                        ':password' => password_hash($passwordInput, PASSWORD_DEFAULT),
                        ':role' => $formValues['role'],
                        ':status' => $formValues['status'],
                    ]);

                    $_SESSION['flash_success'] = 'Akun pengguna baru berhasil ditambahkan.';
                }

                header('Location: users.php');
                exit;
            } catch (PDOException $e) {
                $submitError = 'Gagal menyimpan data akun ke database. Silakan coba lagi.';
            }
        }
    }
} elseif (isset($_GET['edit']) && $pdo !== null) {
    $requestedId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!is_int($requestedId) || $requestedId <= 0) {
        $flashError = 'ID akun untuk diedit tidak valid.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT id, nama, username, email, telp, alamat, role, status FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $requestedId]);
            $row = $stmt->fetch();
            if ($row === false) {
                $flashError = 'Akun yang dicari tidak ditemukan.';
            } else {
                $editingUser = $row;
                $showForm = true;
                $formValues = [
                    'id' => (int) $row['id'],
                    'nama' => (string) $row['nama'],
                    'username' => (string) $row['username'],
                    'email' => (string) $row['email'],
                    'telp' => (string) $row['telp'],
                    'alamat' => (string) $row['alamat'],
                    'role' => (string) $row['role'],
                    'status' => (string) $row['status'],
                ];
            }
        } catch (PDOException $e) {
            $dbError = 'Data akun untuk diedit belum dapat dibaca.';
        }
    }
}

$usersList = [];
if ($pdo !== null) {
    try {
        $usersList = $pdo->query(
            'SELECT
                u.id, u.nama, u.username, u.email, u.telp, u.alamat, u.role, u.status, u.created_at,
                (SELECT COUNT(*) FROM articles a WHERE a.user_id = u.id) AS total_resep,
                (SELECT COUNT(*) FROM gallery g WHERE g.user_id = u.id) AS total_galeri
             FROM users u
             ORDER BY u.created_at DESC, u.id DESC'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar akun belum dapat dimuat dari database.';
    }
}

$isEditing = $formValues['id'] > 0;

$eyeOpenSvg = '<svg class="eye-icon eye-icon--open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M2.5 12.5C5 8 8.3 6 12 6s7 2 9.5 6.5C19 17 15.7 19 12 19s-7-2-9.5-6.5Z"/><circle cx="12" cy="12.5" r="3" fill="currentColor" stroke="none"/><circle cx="10.9" cy="11.4" r="0.95" fill="#FFFFFF" stroke="none"/><path d="M12 6V3M8.5 6.6L7.2 3.9M15.5 6.6L16.8 3.9M5.3 8.4L3.5 6.2M18.7 8.4L20.5 6.2"/></svg>';
$eyeClosedSvg = '<svg class="eye-icon eye-icon--closed" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9.5C5.6 13.8 8.6 15.5 12 15.5s6.4-1.7 9-6"/><path d="M12 15.5V19M8.5 14.9L7.2 18M15.5 14.9L16.8 18M5.3 13.1L3.4 15.5M18.7 13.1L20.6 15.5"/></svg>';

$basePath = '../';
$pageTitle = 'Kelola User | Dashboard Admin Nusantara Plate';
$pageDescription = 'Manajemen seluruh akun anggota dan admin portal Nusantara Plate.';
$activeNav = 'dashboard';
$activeAdminNav = 'users';
$loadSweetAlert = true;
$loadDataTables = true;
$loadAdminJs = true;

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Kelola User</h1>
          <p class="section-subtitle">
            Tambah akun baru, perbarui data anggota, ubah role, serta aktifkan atau nonaktifkan akses login pengguna.
          </p>
        </div>
        <div class="register-actions">
          <a href="export.php?type=users&format=excel" class="btn-outline-nila">Export Excel</a>
          <a href="export.php?type=users&format=pdf" class="btn-outline-nila" target="_blank" rel="noopener">Export PDF</a>
          <?php if (!$showForm): ?>
            <a href="users.php?tambah=1#form-admin-user" class="btn-sogan">Tambah User</a>
          <?php else: ?>
            <a href="users.php" class="btn-outline-nila">Tutup Formulir</a>
          <?php endif; ?>
        </div>
      </div>

      <?php require __DIR__ . '/../includes/admin_nav.php'; ?>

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

      <?php if ($submitError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($submitError) ?></div>
      <?php endif; ?>

      <?php if ($showForm): ?>
        <section id="form-admin-user" class="dash-card admin-form-card" aria-labelledby="heading-admin-user-form">
          <div class="crud-card-head">
            <h2 id="heading-admin-user-form" class="dash-card-title" style="margin:0;">
              <?= $isEditing ? 'Edit Akun Pengguna' : 'Tambah Akun Baru' ?>
            </h2>
            <a href="users.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Batal</a>
          </div>

          <form
            id="adminUserForm"
            method="post"
            action="users.php<?= $isEditing ? '?edit=' . (int) $formValues['id'] : '?tambah=1' ?>#form-admin-user"
            class="vertical-form"
            novalidate
          >
            <input type="hidden" name="form_action" value="save_user">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="user_id" value="<?= (int) $formValues['id'] ?>">

            <div>
              <label for="au_nama" class="field-label">Nama lengkap <span class="req-mark">*</span></label>
              <input
                type="text"
                id="au_nama"
                name="nama"
                class="field-control<?= isset($errors['nama']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['nama']) ?>"
                required
              >
              <p class="field-error" role="alert"><?= e($errors['nama'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_username" class="field-label">Username <span class="req-mark">*</span></label>
              <input
                type="text"
                id="au_username"
                name="username"
                class="field-control<?= isset($errors['username']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['username']) ?>"
                placeholder="4 sampai 20 karakter (huruf, angka, underscore)"
                required
              >
              <p class="field-error" role="alert"><?= e($errors['username'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_email" class="field-label">Email <span class="req-mark">*</span></label>
              <input
                type="email"
                id="au_email"
                name="email"
                class="field-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['email']) ?>"
                required
              >
              <p class="field-error" role="alert"><?= e($errors['email'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_telp" class="field-label">Nomor telepon <span class="req-mark">*</span></label>
              <input
                type="tel"
                id="au_telp"
                name="telp"
                class="field-control<?= isset($errors['telp']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['telp']) ?>"
                placeholder="081234567890 atau +6281234567890"
                required
              >
              <p class="field-error" role="alert"><?= e($errors['telp'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_alamat" class="field-label">Kota / Domisili <span class="req-mark">*</span></label>
              <input
                type="text"
                id="au_alamat"
                name="alamat"
                class="field-control<?= isset($errors['alamat']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['alamat']) ?>"
                placeholder="Contoh: Kota Kediri, Jawa Timur"
                required
              >
              <p class="field-error" role="alert"><?= e($errors['alamat'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_role" class="field-label">Role <span class="req-mark">*</span></label>
              <select id="au_role" name="role" class="field-control<?= isset($errors['role']) ? ' is-invalid' : '' ?>">
                <option value="user"<?= $formValues['role'] === 'user' ? ' selected' : '' ?>>User (Anggota Kontributor)</option>
                <option value="admin"<?= $formValues['role'] === 'admin' ? ' selected' : '' ?>>Admin (Pengelola Portal)</option>
              </select>
              <p class="field-error" role="alert"><?= e($errors['role'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_status" class="field-label">Status akun <span class="req-mark">*</span></label>
              <select id="au_status" name="status" class="field-control<?= isset($errors['status']) ? ' is-invalid' : '' ?>">
                <option value="aktif"<?= $formValues['status'] === 'aktif' ? ' selected' : '' ?>>Aktif (Bisa login)</option>
                <option value="nonaktif"<?= $formValues['status'] === 'nonaktif' ? ' selected' : '' ?>>Nonaktif (Login ditolak)</option>
              </select>
              <p class="field-error" role="alert"><?= e($errors['status'] ?? '') ?></p>
            </div>

            <div>
              <label for="au_password" class="field-label">
                <?= $isEditing ? 'Reset password (opsional, kosongkan jika tetap)' : 'Password <span class="req-mark">*</span>' ?>
              </label>
              <div class="password-input-wrap">
                <input
                  type="password"
                  id="au_password"
                  name="password"
                  class="field-control password-field<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                  placeholder="Minimal 8 karakter"
                  autocomplete="new-password"
                  <?= !$isEditing ? 'required' : '' ?>
                >
                <button
                  type="button"
                  class="password-toggle-btn"
                  data-toggle-password="au_password"
                  data-label-show="Tampilkan password"
                  data-label-hide="Sembunyikan password"
                  aria-label="Tampilkan password"
                  aria-pressed="false"
                >
                  <?= $eyeClosedSvg . $eyeOpenSvg ?>
                </button>
              </div>
              <p class="field-error" role="alert"><?= e($errors['password'] ?? '') ?></p>
            </div>

            <div class="register-actions">
              <button type="submit" class="btn-sogan">
                <?= $isEditing ? 'Simpan Perubahan Akun' : 'Tambah Akun' ?>
              </button>
              <a href="users.php" class="btn-outline-nila">Batal</a>
            </div>
          </form>
        </section>
      <?php endif; ?>

      <section class="dash-card" aria-labelledby="heading-users-table">
        <div class="crud-card-head">
          <h2 id="heading-users-table" class="dash-card-title" style="margin:0;">
            Semua Akun Terdaftar (<?= count($usersList) ?>)
          </h2>
        </div>

        <div class="dash-table-wrap">
          <table class="dash-table js-admin-datatable" data-order-col="5" data-order-dir="desc">
            <thead>
              <tr>
                <th>Pengguna</th>
                <th>Kontak &amp; Domisili</th>
                <th>Kontribusi</th>
                <th>Role</th>
                <th>Status</th>
                <th>Terdaftar</th>
                <th data-orderable="false">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usersList as $u): ?>
                <?php $isSelf = ((int) $u['id'] === $currentAdminId); ?>
                <tr>
                  <td>
                    <strong><?= e($u['nama']) ?></strong>
                    <?php if ($isSelf): ?>
                      <span class="category-tag" style="margin-left:0.3rem;">Anda</span>
                    <?php endif; ?>
                    <br>
                    <span class="dash-muted">@<?= e($u['username']) ?></span>
                  </td>
                  <td>
                    <?= e($u['email']) ?><br>
                    <span class="dash-muted"><?= e($u['telp']) ?> &middot; <?= e($u['alamat']) ?></span>
                  </td>
                  <td>
                    <?= (int) $u['total_resep'] ?> resep<br>
                    <span class="dash-muted"><?= (int) $u['total_galeri'] ?> foto</span>
                  </td>
                  <td><span class="status-pill status-pill--role"><?= e($u['role']) ?></span></td>
                  <td>
                    <span class="status-pill <?= ($u['status'] === 'aktif') ? 'status-pill--aktif' : 'status-pill--nonaktif' ?>">
                      <?= e($u['status']) ?>
                    </span>
                  </td>
                  <td data-order="<?= e($u['created_at']) ?>"><?= e(format_tanggal_id($u['created_at'])) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="users.php?edit=<?= (int) $u['id'] ?>#form-admin-user" class="btn-outline-nila btn-xs">Edit</a>

                      <?php if (!$isSelf): ?>
                        <form method="post" action="users.php" class="inline-delete-form">
                          <input type="hidden" name="form_action" value="toggle_status">
                          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                          <input type="hidden" name="target_id" value="<?= (int) $u['id'] ?>">
                          <input type="hidden" name="next_status" value="<?= $u['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                          <button type="submit" class="btn-outline-nila btn-xs">
                            <?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                          </button>
                        </form>

                        <form
                          method="post"
                          action="users.php"
                          class="inline-delete-form"
                          data-confirm-delete="Hapus akun '<?= e($u['nama']) ?>' beserta seluruh resep dan foto miliknya?"
                        >
                          <input type="hidden" name="form_action" value="delete_user">
                          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                          <input type="hidden" name="delete_id" value="<?= (int) $u['id'] ?>">
                          <button type="submit" class="btn-danger-outline btn-xs">Hapus</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
