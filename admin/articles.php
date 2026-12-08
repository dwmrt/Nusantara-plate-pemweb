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
$editingArticle = null;

$authorOptions = [];
if ($pdo !== null) {
    try {
        $authorOptions = $pdo->query('SELECT id, nama, username, role FROM users ORDER BY nama ASC')->fetchAll();
    } catch (PDOException $e) {
        $authorOptions = [];
    }
}
$validAuthorIds = array_map(static fn (array $row): int => (int) $row['id'], $authorOptions);

$formValues = [
    'id' => 0,
    'user_id' => $currentAdminId,
    'judul' => '',
    'daerah' => '',
    'kategori' => '',
    'ringkasan' => '',
    'asal_usul' => '',
    'bahan' => '',
    'langkah' => '',
    'porsi' => '4',
    'waktu_masak' => '45',
    'kesulitan' => 'sedang',
    'narasumber' => '',
    'status' => 'publish',
    'gambar' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['form_action'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $submitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $showForm = ($action === 'save_article');
    } elseif ($pdo === null) {
        $submitError = 'Aksi tidak dapat diproses karena koneksi database tidak aktif.';
        $showForm = ($action === 'save_article');
    } elseif ($action === 'toggle_status') {
        $targetId = filter_var($_POST['target_id'] ?? null, FILTER_VALIDATE_INT);
        $nextStatus = (string) ($_POST['next_status'] ?? '');

        if (!is_int($targetId) || $targetId <= 0 || !in_array($nextStatus, ['publish', 'pending'], true)) {
            $_SESSION['flash_error'] = 'Permintaan perubahan status artikel tidak valid.';
            header('Location: articles.php');
            exit;
        }

        try {
            $upd = $pdo->prepare('UPDATE articles SET status = :status WHERE id = :id');
            $upd->execute([':status' => $nextStatus, ':id' => $targetId]);
            $_SESSION['flash_success'] = $nextStatus === 'publish'
                ? 'Artikel resep berhasil dipublikasikan ke halaman publik.'
                : 'Status artikel diubah menjadi pending (disembunyikan dari halaman publik).';
            header('Location: articles.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal mengubah status artikel.';
        }
    } elseif ($action === 'delete_article') {
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($deleteId) || $deleteId <= 0) {
            $_SESSION['flash_error'] = 'ID artikel resep tidak valid.';
            header('Location: articles.php');
            exit;
        }

        try {
            $stmt = $pdo->prepare('SELECT id, gambar FROM articles WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $deleteId]);
            $row = $stmt->fetch();

            if ($row === false) {
                $_SESSION['flash_error'] = 'Artikel resep tidak ditemukan.';
                header('Location: articles.php');
                exit;
            }

            $extraPhotosToDelete = fetch_article_extra_photos($pdo, $deleteId);

            $del = $pdo->prepare('DELETE FROM articles WHERE id = :id');
            $del->execute([':id' => $deleteId]);

            if (!empty($row['gambar'])) {
                delete_upload_file((string) $row['gambar'], 'articles');
            }
            foreach ($extraPhotosToDelete as $ep) {
                delete_upload_file((string) ($ep['file_foto'] ?? ''), 'articles');
            }

            $_SESSION['flash_success'] = 'Artikel resep berhasil dihapus dari sistem.';
            header('Location: articles.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal menghapus artikel resep dari database.';
        }
    } elseif ($action === 'save_article') {
        $showForm = true;
        $editId = filter_var($_POST['article_id'] ?? 0, FILTER_VALIDATE_INT);
        $editId = (is_int($editId) && $editId > 0) ? $editId : 0;

        $authorId = filter_var($_POST['user_id'] ?? $currentAdminId, FILTER_VALIDATE_INT);
        $authorId = (is_int($authorId) && $authorId > 0) ? $authorId : $currentAdminId;

        $formValues['id'] = $editId;
        $formValues['user_id'] = $authorId;
        $formValues['judul'] = trim((string) ($_POST['judul'] ?? ''));
        $formValues['daerah'] = trim((string) ($_POST['daerah'] ?? ''));
        $formValues['kategori'] = trim((string) ($_POST['kategori'] ?? ''));
        $formValues['ringkasan'] = trim((string) ($_POST['ringkasan'] ?? ''));
        $formValues['asal_usul'] = trim((string) ($_POST['asal_usul'] ?? ''));
        $formValues['bahan'] = trim((string) ($_POST['bahan'] ?? ''));
        $formValues['langkah'] = trim((string) ($_POST['langkah'] ?? ''));
        $formValues['porsi'] = trim((string) ($_POST['porsi'] ?? ''));
        $formValues['waktu_masak'] = trim((string) ($_POST['waktu_masak'] ?? ''));
        $formValues['kesulitan'] = trim((string) ($_POST['kesulitan'] ?? 'sedang'));
        $formValues['narasumber'] = trim((string) ($_POST['narasumber'] ?? ''));
        $formValues['status'] = trim((string) ($_POST['status'] ?? 'publish'));

        if ($editId > 0) {
            $curStmt = $pdo->prepare('SELECT * FROM articles WHERE id = :id LIMIT 1');
            $curStmt->execute([':id' => $editId]);
            $editingArticle = $curStmt->fetch() ?: null;
            if ($editingArticle === null) {
                $_SESSION['flash_error'] = 'Artikel resep yang akan diperbarui tidak ditemukan.';
                header('Location: articles.php');
                exit;
            }
            $formValues['gambar'] = (string) ($editingArticle['gambar'] ?? '');
        }

        if (!in_array($formValues['user_id'], $validAuthorIds, true)) {
            $errors['user_id'] = 'Pilih penulis yang terdaftar di sistem.';
        }

        if ($formValues['judul'] === '') {
            $errors['judul'] = 'Judul resep wajib diisi.';
        } elseif (mb_strlen($formValues['judul']) > 150) {
            $errors['judul'] = 'Judul resep maksimal 150 karakter.';
        }

        if ($formValues['daerah'] === '' || !in_array($formValues['daerah'], DAFTAR_DAERAH, true)) {
            $errors['daerah'] = 'Silakan pilih daerah asal.';
        }

        if ($formValues['kategori'] === '' || !in_array($formValues['kategori'], KATEGORI_MAKANAN, true)) {
            $errors['kategori'] = 'Silakan pilih jenis makanan.';
        }

        if (mb_strlen($formValues['ringkasan']) > 350) {
            $errors['ringkasan'] = 'Ringkasan maksimal 350 karakter.';
        }

        if ($formValues['asal_usul'] === '') {
            $errors['asal_usul'] = 'Cerita asal-usul hidangan wajib diisi.';
        } elseif (mb_strlen($formValues['asal_usul']) < 100) {
            $errors['asal_usul'] = 'Cerita asal-usul minimal 100 karakter.';
        }

        $bahanBaris = parse_baris($formValues['bahan']);
        if (empty($bahanBaris)) {
            $errors['bahan'] = 'Daftar bahan wajib diisi (minimal satu item per baris).';
        }

        $langkahBaris = parse_baris($formValues['langkah']);
        if (empty($langkahBaris)) {
            $errors['langkah'] = 'Langkah memasak wajib diisi (minimal satu langkah per baris).';
        }

        $porsiInt = filter_var($formValues['porsi'], FILTER_VALIDATE_INT);
        if (!is_int($porsiInt) || $porsiInt < 1 || $porsiInt > 200) {
            $errors['porsi'] = 'Jumlah porsi harus angka bulat positif (1 sampai 200).';
        }

        $waktuInt = filter_var($formValues['waktu_masak'], FILTER_VALIDATE_INT);
        if (!is_int($waktuInt) || $waktuInt < 1 || $waktuInt > 1440) {
            $errors['waktu_masak'] = 'Waktu memasak harus angka bulat positif dalam menit (1 sampai 1440).';
        }

        if (!in_array($formValues['kesulitan'], ['mudah', 'sedang', 'sulit'], true)) {
            $errors['kesulitan'] = 'Tingkat kesulitan tidak valid.';
        }

        if ($formValues['narasumber'] === '') {
            $errors['narasumber'] = 'Narasumber resep wajib diisi.';
        } elseif (mb_strlen($formValues['narasumber']) > 150) {
            $errors['narasumber'] = 'Narasumber maksimal 150 karakter.';
        }

        if (!in_array($formValues['status'], ['publish', 'pending'], true)) {
            $errors['status'] = 'Status publikasi tidak valid.';
        }

        $selectedFiles = normalize_uploaded_files($_FILES['gambar'] ?? null);
        $uploadedFiles = [];

        if (empty($errors) && !empty($selectedFiles)) {
            $uploadResult = handle_multi_image_upload($selectedFiles, 'articles', 5);
            if (!$uploadResult['ok']) {
                $errors['gambar'] = $uploadResult['error'] ?? 'Foto resep gagal diunggah.';
            } else {
                $uploadedFiles = $uploadResult['filenames'] ?? [];
            }
        }

        if (empty($errors)) {
            $normalizedBahan = implode("\n", $bahanBaris);
            $normalizedLangkah = implode("\n", $langkahBaris);
            $ringkasanDb = $formValues['ringkasan'] !== '' ? $formValues['ringkasan'] : null;
            $replaceCover = !empty($_POST['ganti_sampul']);
            $removeExtraIds = array_values(array_filter(
                array_map(static fn ($v): int => (int) $v, (array) ($_POST['hapus_foto_tambahan'] ?? [])),
                static fn (int $id): bool => $id > 0
            ));

            try {
                $pdo->beginTransaction();

                if ($editId > 0) {
                    $oldFile = $editingArticle['gambar'] ?? null;
                    $finalCover = $oldFile;
                    $extraToInsert = [];
                    $deleteOldCover = false;

                    if (!empty($uploadedFiles)) {
                        if (empty($oldFile) || $replaceCover) {
                            $finalCover = $uploadedFiles[0];
                            $extraToInsert = array_slice($uploadedFiles, 1);
                            $deleteOldCover = !empty($oldFile) && $oldFile !== $finalCover;
                        } else {
                            $extraToInsert = $uploadedFiles;
                        }
                    }

                    $upd = $pdo->prepare(
                        'UPDATE articles
                         SET user_id = :uid, judul = :judul, daerah = :daerah, kategori = :kategori,
                             ringkasan = :ringkasan, asal_usul = :asal_usul, bahan = :bahan, langkah = :langkah,
                             porsi = :porsi, waktu_masak = :waktu_masak, kesulitan = :kesulitan,
                             narasumber = :narasumber, gambar = :gambar, status = :status
                         WHERE id = :id'
                    );
                    $upd->execute([
                        ':uid' => $formValues['user_id'],
                        ':judul' => $formValues['judul'],
                        ':daerah' => $formValues['daerah'],
                        ':kategori' => $formValues['kategori'],
                        ':ringkasan' => $ringkasanDb,
                        ':asal_usul' => $formValues['asal_usul'],
                        ':bahan' => $normalizedBahan,
                        ':langkah' => $normalizedLangkah,
                        ':porsi' => $porsiInt,
                        ':waktu_masak' => $waktuInt,
                        ':kesulitan' => $formValues['kesulitan'],
                        ':narasumber' => $formValues['narasumber'],
                        ':gambar' => $finalCover,
                        ':status' => $formValues['status'],
                        ':id' => $editId,
                    ]);

                    $removedExtraFiles = [];
                    if (!empty($removeExtraIds)) {
                        $selExtra = $pdo->prepare('SELECT id, file_foto FROM article_photos WHERE id = :pid AND article_id = :aid LIMIT 1');
                        $delExtra = $pdo->prepare('DELETE FROM article_photos WHERE id = :pid AND article_id = :aid');
                        foreach ($removeExtraIds as $pid) {
                            $selExtra->execute([':pid' => $pid, ':aid' => $editId]);
                            $extraRow = $selExtra->fetch();
                            if ($extraRow !== false) {
                                $delExtra->execute([':pid' => $pid, ':aid' => $editId]);
                                $removedExtraFiles[] = (string) $extraRow['file_foto'];
                            }
                        }
                    }

                    if (!empty($extraToInsert)) {
                        $maxUrutanStmt = $pdo->prepare('SELECT COALESCE(MAX(urutan), 0) FROM article_photos WHERE article_id = :aid');
                        $maxUrutanStmt->execute([':aid' => $editId]);
                        $urutan = (int) $maxUrutanStmt->fetchColumn();
                        $insPhoto = $pdo->prepare('INSERT INTO article_photos (article_id, file_foto, urutan) VALUES (:aid, :file, :urutan)');
                        foreach ($extraToInsert as $extraFile) {
                            $urutan++;
                            $insPhoto->execute([':aid' => $editId, ':file' => $extraFile, ':urutan' => $urutan]);
                        }
                    }

                    $pdo->commit();

                    if ($deleteOldCover) {
                        delete_upload_file((string) $oldFile, 'articles');
                    }
                    foreach ($removedExtraFiles as $rf) {
                        delete_upload_file($rf, 'articles');
                    }

                    $_SESSION['flash_success'] = 'Artikel resep berhasil diperbarui.';
                } else {
                    $coverFile = $uploadedFiles[0] ?? null;
                    $extraToInsert = array_slice($uploadedFiles, 1);

                    $ins = $pdo->prepare(
                        'INSERT INTO articles
                            (user_id, judul, daerah, kategori, ringkasan, asal_usul, bahan, langkah, porsi, waktu_masak, kesulitan, narasumber, gambar, status)
                         VALUES
                            (:uid, :judul, :daerah, :kategori, :ringkasan, :asal_usul, :bahan, :langkah, :porsi, :waktu_masak, :kesulitan, :narasumber, :gambar, :status)'
                    );
                    $ins->execute([
                        ':uid' => $formValues['user_id'],
                        ':judul' => $formValues['judul'],
                        ':daerah' => $formValues['daerah'],
                        ':kategori' => $formValues['kategori'],
                        ':ringkasan' => $ringkasanDb,
                        ':asal_usul' => $formValues['asal_usul'],
                        ':bahan' => $normalizedBahan,
                        ':langkah' => $normalizedLangkah,
                        ':porsi' => $porsiInt,
                        ':waktu_masak' => $waktuInt,
                        ':kesulitan' => $formValues['kesulitan'],
                        ':narasumber' => $formValues['narasumber'],
                        ':gambar' => $coverFile,
                        ':status' => $formValues['status'],
                    ]);

                    $newArticleId = (int) $pdo->lastInsertId();
                    if ($newArticleId > 0 && !empty($extraToInsert)) {
                        $insPhoto = $pdo->prepare('INSERT INTO article_photos (article_id, file_foto, urutan) VALUES (:aid, :file, :urutan)');
                        foreach ($extraToInsert as $idx => $extraFile) {
                            $insPhoto->execute([':aid' => $newArticleId, ':file' => $extraFile, ':urutan' => $idx + 1]);
                        }
                    }

                    $pdo->commit();

                    $totalPhotoMsg = count($uploadedFiles) > 1 ? ' bersama ' . count($uploadedFiles) . ' foto hidangan.' : '.';
                    $_SESSION['flash_success'] = 'Artikel resep baru berhasil ditambahkan' . $totalPhotoMsg;
                }

                header('Location: articles.php');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($uploadedFiles as $savedFile) {
                    delete_upload_file($savedFile, 'articles');
                }
                $submitError = 'Gagal menyimpan artikel resep ke database.';
            }
        }
    }
} elseif (isset($_GET['edit']) && $pdo !== null) {
    $requestedId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!is_int($requestedId) || $requestedId <= 0) {
        $flashError = 'ID artikel untuk diedit tidak valid.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $requestedId]);
            $row = $stmt->fetch();
            if ($row === false) {
                $flashError = 'Artikel resep yang dicari tidak ditemukan.';
            } else {
                $editingArticle = $row;
                $showForm = true;
                $formValues = [
                    'id' => (int) $row['id'],
                    'user_id' => (int) $row['user_id'],
                    'judul' => (string) $row['judul'],
                    'daerah' => (string) $row['daerah'],
                    'kategori' => (string) $row['kategori'],
                    'ringkasan' => (string) ($row['ringkasan'] ?? ''),
                    'asal_usul' => (string) $row['asal_usul'],
                    'bahan' => (string) $row['bahan'],
                    'langkah' => (string) $row['langkah'],
                    'porsi' => (string) $row['porsi'],
                    'waktu_masak' => (string) $row['waktu_masak'],
                    'kesulitan' => (string) $row['kesulitan'],
                    'narasumber' => (string) $row['narasumber'],
                    'status' => (string) $row['status'],
                    'gambar' => (string) ($row['gambar'] ?? ''),
                ];
            }
        } catch (PDOException $e) {
            $dbError = 'Data artikel belum dapat dibaca dari database.';
        }
    }
}

$articlesList = [];
if ($pdo !== null) {
    try {
        $articlesList = $pdo->query(
            'SELECT a.id, a.judul, a.daerah, a.kategori, a.status, a.views, a.gambar, a.created_at, u.nama AS penulis, u.username
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar artikel belum dapat dimuat dari database.';
    }
}

$isEditing = $formValues['id'] > 0;
$currentEditImg = $isEditing ? resolve_upload_image($formValues['gambar'], 'articles') : null;
$existingExtraPhotos = ($isEditing && $pdo !== null) ? fetch_article_extra_photos($pdo, (int) $formValues['id']) : [];

$basePath = '../';
$pageTitle = 'Kelola Artikel | Dashboard Admin Nusantara Plate';
$pageDescription = 'Kelola, moderasi, tambah, ubah, dan hapus seluruh artikel resep Nusantara Plate.';
$activeNav = 'dashboard';
$activeAdminNav = 'articles';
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
          <h1 class="auth-title" data-reveal-words="load">Kelola Artikel Resep</h1>
          <p class="section-subtitle">
            Kelola resep dari seluruh anggota, atur status publikasi, tambah artikel baru, atau perbarui isi resep kapan saja.
          </p>
        </div>
        <div class="register-actions">
          <a href="export.php?type=articles&format=excel" class="btn-outline-nila">Export Excel</a>
          <a href="export.php?type=articles&format=pdf" class="btn-outline-nila" target="_blank" rel="noopener">Export PDF</a>
          <?php if (!$showForm): ?>
            <a href="articles.php?tambah=1#form-admin-article" class="btn-sogan">Tambah Artikel</a>
          <?php else: ?>
            <a href="articles.php" class="btn-outline-nila">Tutup Formulir</a>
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
        <section id="form-admin-article" class="dash-card admin-form-card admin-form-card--wide" aria-labelledby="heading-admin-art-form">
          <div class="crud-card-head">
            <h2 id="heading-admin-art-form" class="dash-card-title" style="margin:0;">
              <?= $isEditing ? 'Edit Artikel Resep' : 'Tambah Artikel Resep Baru' ?>
            </h2>
            <a href="articles.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Batal</a>
          </div>

          <form
            id="userArticleForm"
            method="post"
            action="articles.php<?= $isEditing ? '?edit=' . (int) $formValues['id'] : '?tambah=1' ?>#form-admin-article"
            enctype="multipart/form-data"
            class="vertical-form"
            novalidate
          >
            <input type="hidden" name="form_action" value="save_article">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="article_id" value="<?= (int) $formValues['id'] ?>">

            <div>
              <label for="art_user_id" class="field-label">Penulis / Pemilik Artikel <span class="req-mark">*</span></label>
              <select id="art_user_id" name="user_id" class="field-control<?= isset($errors['user_id']) ? ' is-invalid' : '' ?>">
                <?php foreach ($authorOptions as $opt): ?>
                  <option value="<?= (int) $opt['id'] ?>"<?= (int) $formValues['user_id'] === (int) $opt['id'] ? ' selected' : '' ?>>
                    <?= e($opt['nama']) ?> (@<?= e($opt['username']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <p class="field-error" role="alert"><?= e($errors['user_id'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_judul" class="field-label">Judul resep <span class="req-mark">*</span></label>
              <input type="text" id="art_judul" name="judul" maxlength="150" class="field-control<?= isset($errors['judul']) ? ' is-invalid' : '' ?>" value="<?= e($formValues['judul']) ?>" required>
              <p id="art_judul_err" class="field-error" role="alert"><?= e($errors['judul'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_daerah" class="field-label">Daerah asal <span class="req-mark">*</span></label>
              <select id="art_daerah" name="daerah" class="field-control<?= isset($errors['daerah']) ? ' is-invalid' : '' ?>" required>
                <option value="">Pilih daerah asal</option>
                <?php foreach (DAFTAR_DAERAH as $daerah): ?>
                  <option value="<?= e($daerah) ?>"<?= $formValues['daerah'] === $daerah ? ' selected' : '' ?>><?= e($daerah) ?></option>
                <?php endforeach; ?>
              </select>
              <p id="art_daerah_err" class="field-error" role="alert"><?= e($errors['daerah'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_kategori" class="field-label">Jenis makanan <span class="req-mark">*</span></label>
              <select id="art_kategori" name="kategori" class="field-control<?= isset($errors['kategori']) ? ' is-invalid' : '' ?>" required>
                <option value="">Pilih jenis makanan</option>
                <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                  <option value="<?= e($kat) ?>"<?= $formValues['kategori'] === $kat ? ' selected' : '' ?>><?= e($kat) ?></option>
                <?php endforeach; ?>
              </select>
              <p id="art_kategori_err" class="field-error" role="alert"><?= e($errors['kategori'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_status" class="field-label">Status publikasi <span class="req-mark">*</span></label>
              <select id="art_status" name="status" class="field-control<?= isset($errors['status']) ? ' is-invalid' : '' ?>">
                <option value="publish"<?= $formValues['status'] === 'publish' ? ' selected' : '' ?>>Publish (Tampil di halaman publik)</option>
                <option value="pending"<?= $formValues['status'] === 'pending' ? ' selected' : '' ?>>Pending (Menunggu persetujuan)</option>
              </select>
              <p class="field-error" role="alert"><?= e($errors['status'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_ringkasan" class="field-label">Ringkasan singkat (opsional)</label>
              <textarea id="art_ringkasan" name="ringkasan" rows="2" maxlength="350" class="field-control field-textarea field-textarea--sm"><?= e($formValues['ringkasan']) ?></textarea>
              <p id="art_ringkasan_err" class="field-error" role="alert"><?= e($errors['ringkasan'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_asal_usul" class="field-label">Cerita asal-usul hidangan <span class="req-mark">*</span></label>
              <textarea id="art_asal_usul" name="asal_usul" rows="4" class="field-control field-textarea<?= isset($errors['asal_usul']) ? ' is-invalid' : '' ?>" required><?= e($formValues['asal_usul']) ?></textarea>
              <p class="field-hint">Minimal 100 karakter (<span id="asalUsulCount"><?= mb_strlen($formValues['asal_usul']) ?></span> karakter tertulis).</p>
              <p id="art_asal_usul_err" class="field-error" role="alert"><?= e($errors['asal_usul'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_narasumber" class="field-label">Narasumber resep <span class="req-mark">*</span></label>
              <input type="text" id="art_narasumber" name="narasumber" maxlength="150" class="field-control<?= isset($errors['narasumber']) ? ' is-invalid' : '' ?>" value="<?= e($formValues['narasumber']) ?>" required>
              <p id="art_narasumber_err" class="field-error" role="alert"><?= e($errors['narasumber'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_porsi" class="field-label">Jumlah porsi <span class="req-mark">*</span></label>
              <input type="number" id="art_porsi" name="porsi" min="1" max="200" step="1" class="field-control<?= isset($errors['porsi']) ? ' is-invalid' : '' ?>" value="<?= e($formValues['porsi']) ?>" required>
              <p id="art_porsi_err" class="field-error" role="alert"><?= e($errors['porsi'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_waktu" class="field-label">Waktu memasak (menit) <span class="req-mark">*</span></label>
              <input type="number" id="art_waktu" name="waktu_masak" min="1" max="1440" step="1" class="field-control<?= isset($errors['waktu_masak']) ? ' is-invalid' : '' ?>" value="<?= e($formValues['waktu_masak']) ?>" required>
              <p id="art_waktu_err" class="field-error" role="alert"><?= e($errors['waktu_masak'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_kesulitan" class="field-label">Tingkat kesulitan <span class="req-mark">*</span></label>
              <select id="art_kesulitan" name="kesulitan" class="field-control">
                <option value="mudah"<?= $formValues['kesulitan'] === 'mudah' ? ' selected' : '' ?>>Mudah</option>
                <option value="sedang"<?= $formValues['kesulitan'] === 'sedang' ? ' selected' : '' ?>>Sedang</option>
                <option value="sulit"<?= $formValues['kesulitan'] === 'sulit' ? ' selected' : '' ?>>Sulit</option>
              </select>
            </div>

            <div>
              <label for="art_bahan" class="field-label">Daftar bahan (satu item per baris) <span class="req-mark">*</span></label>
              <textarea id="art_bahan" name="bahan" rows="5" class="field-control field-textarea<?= isset($errors['bahan']) ? ' is-invalid' : '' ?>" required><?= e($formValues['bahan']) ?></textarea>
              <p id="art_bahan_err" class="field-error" role="alert"><?= e($errors['bahan'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_langkah" class="field-label">Langkah memasak (satu langkah per baris) <span class="req-mark">*</span></label>
              <textarea id="art_langkah" name="langkah" rows="5" class="field-control field-textarea<?= isset($errors['langkah']) ? ' is-invalid' : '' ?>" required><?= e($formValues['langkah']) ?></textarea>
              <p id="art_langkah_err" class="field-error" role="alert"><?= e($errors['langkah'] ?? '') ?></p>
            </div>

            <div>
              <label for="art_gambar" class="field-label">
                <?= $isEditing ? 'Tambah foto hidangan (bisa pilih 1 sampai 5 foto sekaligus)' : 'Foto hidangan (bisa pilih 1 sampai 5 foto sekaligus, opsional)' ?>
              </label>
              <input type="file" id="art_gambar" name="gambar[]" accept="image/jpeg,image/png,.jpg,.jpeg,.png" class="field-control field-file<?= isset($errors['gambar']) ? ' is-invalid' : '' ?>" data-image-preview="adminArtPreview" data-max-files="5" multiple aria-describedby="art_gambar_err">
              <p class="field-hint">Format JPG atau PNG asli, maksimal 2 MB per foto (maksimal 5 foto sekaligus).</p>
              <p id="art_gambar_err" class="field-error" role="alert"><?= e($errors['gambar'] ?? '') ?></p>

              <div id="adminArtPreview" class="upload-preview-grid" hidden></div>

              <?php if ($isEditing && $currentEditImg !== null): ?>
                <label class="inline-check-label inline-check-label--compact">
                  <input type="checkbox" name="ganti_sampul" value="1">
                  <span>Jadikan foto baru pertama sebagai sampul utama artikel</span>
                </label>

                <div class="existing-photos-block">
                  <p class="field-label" style="margin-bottom:0.45rem;">Foto tersimpan saat ini</p>
                  <div class="existing-photos-grid">
                    <div class="existing-photo-tile">
                      <img src="../<?= e($currentEditImg) ?>" alt="Sampul utama resep" width="110" height="82">
                      <span class="existing-photo-tag">Sampul Utama</span>
                    </div>
                    <?php foreach ($existingExtraPhotos as $ep): ?>
                      <?php $epUrl = resolve_upload_image($ep['file_foto'] ?? null, 'articles'); ?>
                      <?php if ($epUrl !== null): ?>
                        <div class="existing-photo-tile">
                          <img src="../<?= e($epUrl) ?>" alt="Foto tambahan resep" width="110" height="82">
                          <label class="existing-photo-remove">
                            <input type="checkbox" name="hapus_foto_tambahan[]" value="<?= (int) $ep['id'] ?>">
                            <span>Hapus</span>
                          </label>
                        </div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <div class="register-actions">
              <button type="submit" id="articleSubmitBtn" class="btn-sogan">
                <?= $isEditing ? 'Simpan Perubahan' : 'Simpan Artikel' ?>
              </button>
              <a href="articles.php" class="btn-outline-nila">Batal</a>
            </div>
          </form>
        </section>
      <?php endif; ?>

      <section class="dash-card" aria-labelledby="heading-articles-table">
        <div class="crud-card-head">
          <h2 id="heading-articles-table" class="dash-card-title" style="margin:0;">
            Semua Artikel Resep (<?= count($articlesList) ?>)
          </h2>
        </div>

        <div class="dash-table-wrap">
          <table class="dash-table js-admin-datatable" data-order-col="5" data-order-dir="desc">
            <thead>
              <tr>
                <th>Artikel Resep</th>
                <th>Daerah &amp; Jenis</th>
                <th>Penulis</th>
                <th>Status</th>
                <th>Dibaca</th>
                <th>Tanggal</th>
                <th data-orderable="false">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($articlesList as $art): ?>
                <?php $thumb = resolve_upload_image($art['gambar'] ?? null, 'articles'); ?>
                <tr>
                  <td>
                    <div class="table-media-cell">
                      <?php if ($thumb !== null): ?>
                        <img src="../<?= e($thumb) ?>" alt="<?= e($art['judul']) ?>" class="table-thumb" width="56" height="42" loading="lazy">
                      <?php endif; ?>
                      <div>
                        <a href="../detail-artikel.php?id=<?= (int) $art['id'] ?>" class="table-item-link">
                          <strong><?= e($art['judul']) ?></strong>
                        </a>
                      </div>
                    </div>
                  </td>
                  <td>
                    <?= e($art['daerah']) ?><br>
                    <span class="dash-muted"><?= e($art['kategori']) ?></span>
                  </td>
                  <td>
                    <?= e($art['penulis']) ?><br>
                    <span class="dash-muted">@<?= e($art['username']) ?></span>
                  </td>
                  <td>
                    <span class="status-pill <?= ($art['status'] === 'publish') ? 'status-pill--aktif' : 'status-pill--pending' ?>">
                      <?= e($art['status']) ?>
                    </span>
                  </td>
                  <td><?= (int) $art['views'] ?></td>
                  <td data-order="<?= e($art['created_at']) ?>"><?= e(format_tanggal_id($art['created_at'])) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="articles.php?edit=<?= (int) $art['id'] ?>#form-admin-article" class="btn-outline-nila btn-xs">Edit</a>
                      <form method="post" action="articles.php" class="inline-delete-form">
                        <input type="hidden" name="form_action" value="toggle_status">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="target_id" value="<?= (int) $art['id'] ?>">
                        <input type="hidden" name="next_status" value="<?= $art['status'] === 'publish' ? 'pending' : 'publish' ?>">
                        <button type="submit" class="btn-outline-nila btn-xs">
                          <?= $art['status'] === 'publish' ? 'Set Pending' : 'Publish' ?>
                        </button>
                      </form>
                      <form
                        method="post"
                        action="articles.php"
                        class="inline-delete-form"
                        data-confirm-delete="Hapus artikel '<?= e($art['judul']) ?>' secara permanen?"
                      >
                        <input type="hidden" name="form_action" value="delete_article">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="delete_id" value="<?= (int) $art['id'] ?>">
                        <button type="submit" class="btn-danger-outline btn-xs">Hapus</button>
                      </form>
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
