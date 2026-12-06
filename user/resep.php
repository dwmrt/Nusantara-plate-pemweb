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

$errors = [];
$submitError = null;
$editingArticle = null;
$showForm = isset($_GET['tambah']);

$formValues = [
    'id' => 0,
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
    'gambar' => '',
];

$allowedKesulitan = ['mudah', 'sedang', 'sulit'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['form_action'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $submitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $showForm = ($action === 'save_article');
    } elseif ($pdo === null) {
        $submitError = 'Aksi tidak dapat diproses karena koneksi database tidak aktif.';
        $showForm = ($action === 'save_article');
    } elseif ($action === 'delete_article') {
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($deleteId) || $deleteId <= 0) {
            $_SESSION['flash_error'] = 'ID artikel resep tidak valid.';
            header('Location: resep.php');
            exit;
        }

        try {
            $checkStmt = $pdo->prepare('SELECT id, gambar FROM articles WHERE id = :id AND user_id = :uid LIMIT 1');
            $checkStmt->execute([':id' => $deleteId, ':uid' => $userId]);
            $owned = $checkStmt->fetch();

            if ($owned === false) {
                $_SESSION['flash_error'] = 'Penghapusan ditolak. Artikel resep tidak ditemukan atau bukan milik akun Anda.';
                header('Location: resep.php');
                exit;
            }

            $extraPhotosToDelete = fetch_article_extra_photos($pdo, $deleteId);

            $delStmt = $pdo->prepare('DELETE FROM articles WHERE id = :id AND user_id = :uid');
            $delStmt->execute([':id' => $deleteId, ':uid' => $userId]);

            if (!empty($owned['gambar'])) {
                delete_upload_file((string) $owned['gambar'], 'articles');
            }
            foreach ($extraPhotosToDelete as $ep) {
                delete_upload_file((string) ($ep['file_foto'] ?? ''), 'articles');
            }

            $_SESSION['flash_success'] = 'Artikel resep berhasil dihapus dari arsip Anda.';
            header('Location: resep.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal menghapus artikel resep dari database.';
        }
    } elseif ($action === 'save_article') {
        $showForm = true;
        $editId = filter_var($_POST['article_id'] ?? 0, FILTER_VALIDATE_INT);
        $editId = (is_int($editId) && $editId > 0) ? $editId : 0;

        $formValues['id'] = $editId;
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

        if ($editId > 0) {
            $ownStmt = $pdo->prepare('SELECT * FROM articles WHERE id = :id AND user_id = :uid LIMIT 1');
            $ownStmt->execute([':id' => $editId, ':uid' => $userId]);
            $editingArticle = $ownStmt->fetch() ?: null;

            if ($editingArticle === null) {
                $_SESSION['flash_error'] = 'Perubahan ditolak. Artikel resep tidak ditemukan atau bukan milik akun Anda.';
                header('Location: resep.php');
                exit;
            }

            $formValues['gambar'] = (string) ($editingArticle['gambar'] ?? '');
        }

        // Validasi sesuai PRD Bagian 6.2
        if ($formValues['judul'] === '') {
            $errors['judul'] = 'Judul resep wajib diisi.';
        } elseif (mb_strlen($formValues['judul']) > 150) {
            $errors['judul'] = 'Judul resep maksimal 150 karakter.';
        }

        if ($formValues['daerah'] === '' || !in_array($formValues['daerah'], DAFTAR_DAERAH, true)) {
            $errors['daerah'] = 'Silakan pilih daerah asal dari daftar yang tersedia.';
        }

        if ($formValues['kategori'] === '' || !in_array($formValues['kategori'], KATEGORI_MAKANAN, true)) {
            $errors['kategori'] = 'Silakan pilih jenis makanan dari daftar yang tersedia.';
        }

        if (mb_strlen($formValues['ringkasan']) > 350) {
            $errors['ringkasan'] = 'Ringkasan maksimal 350 karakter.';
        }

        if ($formValues['asal_usul'] === '') {
            $errors['asal_usul'] = 'Cerita asal-usul hidangan wajib diisi.';
        } elseif (mb_strlen($formValues['asal_usul']) < 100) {
            $errors['asal_usul'] = 'Cerita asal-usul minimal 100 karakter (saat ini ' . mb_strlen($formValues['asal_usul']) . ' karakter).';
        }

        $bahanBaris = parse_baris($formValues['bahan']);
        if (empty($bahanBaris)) {
            $errors['bahan'] = 'Daftar bahan wajib diisi (tulis minimal satu bahan per baris).';
        }

        $langkahBaris = parse_baris($formValues['langkah']);
        if (empty($langkahBaris)) {
            $errors['langkah'] = 'Langkah memasak wajib diisi (tulis minimal satu langkah per baris).';
        }

        $porsiInt = filter_var($formValues['porsi'], FILTER_VALIDATE_INT);
        if (!is_int($porsiInt) || $porsiInt < 1 || $porsiInt > 200) {
            $errors['porsi'] = 'Jumlah porsi harus berupa angka bulat positif (1 sampai 200).';
        }

        $waktuInt = filter_var($formValues['waktu_masak'], FILTER_VALIDATE_INT);
        if (!is_int($waktuInt) || $waktuInt < 1 || $waktuInt > 1440) {
            $errors['waktu_masak'] = 'Waktu memasak harus berupa angka bulat positif dalam menit (1 sampai 1440).';
        }

        if (!in_array($formValues['kesulitan'], $allowedKesulitan, true)) {
            $errors['kesulitan'] = 'Pilih tingkat kesulitan yang valid.';
        }

        if ($formValues['narasumber'] === '') {
            $errors['narasumber'] = 'Narasumber resep wajib diisi (misalnya nama ibu, nenek, atau buku resep).';
        } elseif (mb_strlen($formValues['narasumber']) > 150) {
            $errors['narasumber'] = 'Narasumber maksimal 150 karakter.';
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
                         SET judul = :judul,
                             daerah = :daerah,
                             kategori = :kategori,
                             ringkasan = :ringkasan,
                             asal_usul = :asal_usul,
                             bahan = :bahan,
                             langkah = :langkah,
                             porsi = :porsi,
                             waktu_masak = :waktu_masak,
                             kesulitan = :kesulitan,
                             narasumber = :narasumber,
                             gambar = :gambar
                         WHERE id = :id AND user_id = :uid'
                    );
                    $upd->execute([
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
                        ':id' => $editId,
                        ':uid' => $userId,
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

                    $_SESSION['flash_success'] = 'Artikel resep berhasil diperbarui dan langsung tampil di halaman publik.';
                } else {
                    $coverFile = $uploadedFiles[0] ?? null;
                    $extraToInsert = array_slice($uploadedFiles, 1);

                    $ins = $pdo->prepare(
                        "INSERT INTO articles
                            (user_id, judul, daerah, kategori, ringkasan, asal_usul, bahan, langkah, porsi, waktu_masak, kesulitan, narasumber, gambar, status)
                         VALUES
                            (:uid, :judul, :daerah, :kategori, :ringkasan, :asal_usul, :bahan, :langkah, :porsi, :waktu_masak, :kesulitan, :narasumber, :gambar, 'publish')"
                    );
                    $ins->execute([
                        ':uid' => $userId,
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
                    $_SESSION['flash_success'] = 'Artikel resep baru berhasil dipublikasikan ke Nusantara Plate' . $totalPhotoMsg;
                }

                header('Location: resep.php');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($uploadedFiles as $savedFile) {
                    delete_upload_file($savedFile, 'articles');
                }
                $submitError = 'Gagal menyimpan artikel resep ke database. Silakan coba lagi.';
            }
        }
    }
} elseif (isset($_GET['edit']) && $pdo !== null) {
    $requestedEditId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!is_int($requestedEditId) || $requestedEditId <= 0) {
        $flashError = 'ID artikel resep untuk diedit tidak valid.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = :id AND user_id = :uid LIMIT 1');
            $stmt->execute([':id' => $requestedEditId, ':uid' => $userId]);
            $row = $stmt->fetch();

            if ($row === false) {
                $flashError = 'Perubahan ditolak. Artikel resep tidak ditemukan atau bukan milik akun Anda.';
            } else {
                $editingArticle = $row;
                $showForm = true;
                $formValues = [
                    'id' => (int) $row['id'],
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
                    'gambar' => (string) ($row['gambar'] ?? ''),
                ];
            }
        } catch (PDOException $e) {
            $dbError = 'Data artikel untuk diedit belum dapat dibaca dari database.';
        }
    }
}

$myArticles = [];
if ($pdo !== null && $userId > 0) {
    try {
        $listStmt = $pdo->prepare(
            'SELECT id, judul, daerah, kategori, porsi, waktu_masak, kesulitan, views, status, gambar, created_at
             FROM articles
             WHERE user_id = :uid
             ORDER BY created_at DESC, id DESC'
        );
        $listStmt->execute([':uid' => $userId]);
        $myArticles = $listStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar artikel resep Anda belum dapat dimuat dari database.';
    }
}

$isEditing = $formValues['id'] > 0;
$currentEditImg = $isEditing ? resolve_upload_image($formValues['gambar'], 'articles') : null;
$existingExtraPhotos = ($isEditing && $pdo !== null) ? fetch_article_extra_photos($pdo, (int) $formValues['id']) : [];

$basePath = '../';
$pageTitle = 'Resep Saya | Nusantara Plate';
$pageDescription = 'Tulis, perbarui, dan kelola artikel resep tradisional milik Anda di Nusantara Plate.';
$activeNav = 'dashboard';
$activeUserNav = 'resep';
$loadSweetAlert = true;

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Artikel Resep Saya</h1>
          <p class="section-subtitle">
            Dokumentasikan resep masakan daerah lengkap dengan cerita asal-usul, daftar bahan, langkah memasak, dan narasumbernya.
          </p>
        </div>
        <div class="register-actions">
          <?php if (!$showForm): ?>
            <a href="resep.php?tambah=1#form-resep" class="btn-sogan">Tulis Resep Baru</a>
          <?php else: ?>
            <a href="resep.php" class="btn-outline-nila">Tutup Formulir</a>
          <?php endif; ?>
          <a href="../artikel.php" class="btn-outline-nila">Lihat Artikel Publik</a>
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

      <?php if ($submitError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($submitError) ?></div>
      <?php endif; ?>

      <?php if ($showForm): ?>
        <div id="form-resep" class="recipe-editor-grid">
          <aside class="auth-rules-card recipe-editor-aside" aria-label="Ketentuan penulisan artikel resep">
            <h2 class="auth-rules-title">Ketentuan Penulisan Resep</h2>
            <ol class="auth-rules-list">
              <li>Judul resep wajib diisi dan maksimal 150 karakter.</li>
              <li>Daerah asal dan jenis makanan wajib dipilih dari daftar yang tersedia.</li>
              <li>Cerita asal-usul hidangan minimal terdiri dari 100 karakter dengan kata-kata sendiri.</li>
              <li>Tulis daftar bahan dan langkah memasak satu item per baris agar mudah dibaca.</li>
              <li>Cantumkan porsi, waktu masak (menit), tingkat kesulitan, serta narasumber resep.</li>
              <li>Foto hidangan opsional dalam format JPG atau PNG asli, maksimal 2 MB.</li>
            </ol>
          </aside>

          <section class="dash-card" aria-labelledby="heading-form-resep">
            <div class="crud-card-head">
              <h2 id="heading-form-resep" class="dash-card-title" style="margin:0;">
                <?= $isEditing ? 'Edit Artikel Resep' : 'Tulis Artikel Resep Baru' ?>
              </h2>
              <a href="resep.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Batal</a>
            </div>

            <form
              id="userArticleForm"
              method="post"
              action="resep.php<?= $isEditing ? '?edit=' . (int) $formValues['id'] : '?tambah=1' ?>#form-resep"
              enctype="multipart/form-data"
              class="register-form"
              novalidate
            >
              <input type="hidden" name="form_action" value="save_article">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="article_id" value="<?= (int) $formValues['id'] ?>">

              <fieldset class="form-fieldset">
                <legend class="fieldset-legend">1. Identitas Hidangan</legend>

                <div class="register-grid-2">
                  <div>
                    <label for="art_judul" class="field-label">Judul resep <span class="req-mark">*</span></label>
                    <input
                      type="text"
                      id="art_judul"
                      name="judul"
                      maxlength="150"
                      class="field-control<?= isset($errors['judul']) ? ' is-invalid' : '' ?>"
                      value="<?= e($formValues['judul']) ?>"
                      placeholder="Contoh: Sate Lilit Ikan Tuna Khas Bali"
                      required
                      aria-describedby="art_judul_err"
                      <?= isset($errors['judul']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="art_judul_err" class="field-error" role="alert"><?= e($errors['judul'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_daerah" class="field-label">Daerah asal <span class="req-mark">*</span></label>
                    <select
                      id="art_daerah"
                      name="daerah"
                      class="field-control<?= isset($errors['daerah']) ? ' is-invalid' : '' ?>"
                      required
                      aria-describedby="art_daerah_err"
                      <?= isset($errors['daerah']) ? 'aria-invalid="true"' : '' ?>
                    >
                      <option value="">Pilih daerah asal</option>
                      <?php foreach (DAFTAR_DAERAH as $daerah): ?>
                        <option value="<?= e($daerah) ?>"<?= $formValues['daerah'] === $daerah ? ' selected' : '' ?>>
                          <?= e($daerah) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <p id="art_daerah_err" class="field-error" role="alert"><?= e($errors['daerah'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_kategori" class="field-label">Jenis makanan <span class="req-mark">*</span></label>
                    <select
                      id="art_kategori"
                      name="kategori"
                      class="field-control<?= isset($errors['kategori']) ? ' is-invalid' : '' ?>"
                      required
                      aria-describedby="art_kategori_err"
                      <?= isset($errors['kategori']) ? 'aria-invalid="true"' : '' ?>
                    >
                      <option value="">Pilih jenis makanan</option>
                      <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                        <option value="<?= e($kat) ?>"<?= $formValues['kategori'] === $kat ? ' selected' : '' ?>>
                          <?= e($kat) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <p id="art_kategori_err" class="field-error" role="alert"><?= e($errors['kategori'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_ringkasan" class="field-label">Ringkasan singkat (opsional)</label>
                    <textarea
                      id="art_ringkasan"
                      name="ringkasan"
                      rows="2"
                      maxlength="350"
                      class="field-control field-textarea field-textarea--sm<?= isset($errors['ringkasan']) ? ' is-invalid' : '' ?>"
                      placeholder="Satu atau dua kalimat pembuka yang menggambarkan rasa dan ciri hidangan..."
                      aria-describedby="art_ringkasan_err"
                      <?= isset($errors['ringkasan']) ? 'aria-invalid="true"' : '' ?>
                    ><?= e($formValues['ringkasan']) ?></textarea>
                    <p id="art_ringkasan_err" class="field-error" role="alert"><?= e($errors['ringkasan'] ?? '') ?></p>
                  </div>
                </div>
              </fieldset>

              <fieldset class="form-fieldset">
                <legend class="fieldset-legend">2. Cerita Asal-Usul dan Spesifikasi</legend>

                <div class="register-grid-2">
                  <div>
                    <label for="art_asal_usul" class="field-label">Cerita asal-usul hidangan <span class="req-mark">*</span></label>
                    <textarea
                      id="art_asal_usul"
                      name="asal_usul"
                      rows="4"
                      class="field-control field-textarea<?= isset($errors['asal_usul']) ? ' is-invalid' : '' ?>"
                      placeholder="Ceritakan sejarah singkat, kebiasaan penyajian di daerah asal, atau kenangan dapur keluarga terkait makanan ini (minimal 100 karakter)..."
                      required
                      aria-describedby="art_asal_usul_hint art_asal_usul_err"
                      <?= isset($errors['asal_usul']) ? 'aria-invalid="true"' : '' ?>
                    ><?= e($formValues['asal_usul']) ?></textarea>
                    <p id="art_asal_usul_hint" class="field-hint">
                      Minimal 100 karakter (<span id="asalUsulCount"><?= mb_strlen($formValues['asal_usul']) ?></span> karakter tertulis).
                    </p>
                    <p id="art_asal_usul_err" class="field-error" role="alert"><?= e($errors['asal_usul'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_narasumber" class="field-label">Narasumber resep <span class="req-mark">*</span></label>
                    <input
                      type="text"
                      id="art_narasumber"
                      name="narasumber"
                      maxlength="150"
                      class="field-control<?= isset($errors['narasumber']) ? ' is-invalid' : '' ?>"
                      value="<?= e($formValues['narasumber']) ?>"
                      placeholder="Contoh: Ibu Siti Aminah (Kediri) atau Buku Resep Keluarga"
                      required
                      aria-describedby="art_narasumber_err"
                      <?= isset($errors['narasumber']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="art_narasumber_err" class="field-error" role="alert"><?= e($errors['narasumber'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_porsi" class="field-label">Jumlah porsi (orang) <span class="req-mark">*</span></label>
                    <input
                      type="number"
                      id="art_porsi"
                      name="porsi"
                      min="1"
                      max="200"
                      step="1"
                      class="field-control<?= isset($errors['porsi']) ? ' is-invalid' : '' ?>"
                      value="<?= e($formValues['porsi']) ?>"
                      required
                      aria-describedby="art_porsi_err"
                      <?= isset($errors['porsi']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="art_porsi_err" class="field-error" role="alert"><?= e($errors['porsi'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_waktu" class="field-label">Waktu memasak (dalam menit) <span class="req-mark">*</span></label>
                    <input
                      type="number"
                      id="art_waktu"
                      name="waktu_masak"
                      min="1"
                      max="1440"
                      step="1"
                      class="field-control<?= isset($errors['waktu_masak']) ? ' is-invalid' : '' ?>"
                      value="<?= e($formValues['waktu_masak']) ?>"
                      required
                      aria-describedby="art_waktu_err"
                      <?= isset($errors['waktu_masak']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="art_waktu_err" class="field-error" role="alert"><?= e($errors['waktu_masak'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_kesulitan" class="field-label">Tingkat kesulitan <span class="req-mark">*</span></label>
                    <select
                      id="art_kesulitan"
                      name="kesulitan"
                      class="field-control<?= isset($errors['kesulitan']) ? ' is-invalid' : '' ?>"
                      required
                      aria-describedby="art_kesulitan_err"
                      <?= isset($errors['kesulitan']) ? 'aria-invalid="true"' : '' ?>
                    >
                      <option value="mudah"<?= $formValues['kesulitan'] === 'mudah' ? ' selected' : '' ?>>Mudah</option>
                      <option value="sedang"<?= $formValues['kesulitan'] === 'sedang' ? ' selected' : '' ?>>Sedang</option>
                      <option value="sulit"<?= $formValues['kesulitan'] === 'sulit' ? ' selected' : '' ?>>Sulit</option>
                    </select>
                    <p id="art_kesulitan_err" class="field-error" role="alert"><?= e($errors['kesulitan'] ?? '') ?></p>
                  </div>
                </div>
              </fieldset>

              <fieldset class="form-fieldset">
                <legend class="fieldset-legend">3. Daftar Bahan dan Langkah Memasak</legend>

                <div class="register-grid-2">
                  <div>
                    <label for="art_bahan" class="field-label">Daftar bahan (satu item per baris) <span class="req-mark">*</span></label>
                    <textarea
                      id="art_bahan"
                      name="bahan"
                      rows="6"
                      class="field-control field-textarea<?= isset($errors['bahan']) ? ' is-invalid' : '' ?>"
                      placeholder="500 gram daging sapi, potong dadu&#10;8 siung bawang merah&#10;2 batang serai, memarkan"
                      required
                      aria-describedby="art_bahan_hint art_bahan_err"
                      <?= isset($errors['bahan']) ? 'aria-invalid="true"' : '' ?>
                    ><?= e($formValues['bahan']) ?></textarea>
                    <p id="art_bahan_hint" class="field-hint">Tekan Enter untuk memisahkan setiap bahan.</p>
                    <p id="art_bahan_err" class="field-error" role="alert"><?= e($errors['bahan'] ?? '') ?></p>
                  </div>

                  <div>
                    <label for="art_langkah" class="field-label">Langkah memasak (satu langkah per baris) <span class="req-mark">*</span></label>
                    <textarea
                      id="art_langkah"
                      name="langkah"
                      rows="6"
                      class="field-control field-textarea<?= isset($errors['langkah']) ? ' is-invalid' : '' ?>"
                      placeholder="Haluskan semua bumbu hingga lembut.&#10;Tumis bumbu halus bersama serai dan daun jeruk sampai harum.&#10;Masukkan daging dan masak dengan api kecil hingga empuk."
                      required
                      aria-describedby="art_langkah_hint art_langkah_err"
                      <?= isset($errors['langkah']) ? 'aria-invalid="true"' : '' ?>
                    ><?= e($formValues['langkah']) ?></textarea>
                    <p id="art_langkah_hint" class="field-hint">Nomor urut langkah akan ditampilkan otomatis di halaman detail artikel.</p>
                    <p id="art_langkah_err" class="field-error" role="alert"><?= e($errors['langkah'] ?? '') ?></p>
                  </div>
                </div>
              </fieldset>

              <fieldset class="form-fieldset">
                <legend class="fieldset-legend">4. Foto Hidangan (Opsional)</legend>

                <div class="register-grid-2">
                  <div>
                    <label for="art_gambar" class="field-label">
                      <?= $isEditing ? 'Tambah foto hidangan (bisa pilih 1 sampai 5 foto sekaligus)' : 'Unggah foto hidangan (bisa pilih 1 sampai 5 foto sekaligus)' ?>
                    </label>
                    <input
                      type="file"
                      id="art_gambar"
                      name="gambar[]"
                      accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                      class="field-control field-file<?= isset($errors['gambar']) ? ' is-invalid' : '' ?>"
                      data-image-preview="artFotoPreview"
                      data-max-files="5"
                      multiple
                      aria-describedby="art_gambar_hint art_gambar_err"
                      <?= isset($errors['gambar']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="art_gambar_hint" class="field-hint">
                      Format JPG atau PNG asli, maksimal 2 MB per foto (maksimal 5 foto sekali unggah). Jika mengunggah beberapa foto, semuanya tampil sebagai slider di halaman detail resep.
                    </p>
                    <p id="art_gambar_err" class="field-error" role="alert"><?= e($errors['gambar'] ?? '') ?></p>

                    <div id="artFotoPreview" class="upload-preview-grid" hidden></div>

                    <?php if ($isEditing && $currentEditImg !== null): ?>
                      <label class="inline-check-label inline-check-label--compact">
                        <input type="checkbox" name="ganti_sampul" value="1">
                        <span>Jadikan foto baru pertama sebagai sampul utama resep</span>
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
                </div>
              </fieldset>

              <div class="register-actions">
                <button type="submit" id="articleSubmitBtn" class="btn-sogan">
                  <?= $isEditing ? 'Simpan Perubahan Resep' : 'Publikasikan Resep' ?>
                </button>
                <a href="resep.php" class="btn-outline-nila">Batal</a>
              </div>
            </form>
          </section>
        </div>
      <?php endif; ?>

      <section class="dash-card" aria-labelledby="heading-list-resep">
        <div class="crud-card-head">
          <h2 id="heading-list-resep" class="dash-card-title" style="margin:0;">
            Daftar Resep Milik Anda (<?= count($myArticles) ?>)
          </h2>
          <?php if (!$showForm): ?>
            <a href="resep.php?tambah=1#form-resep" class="btn-outline-nila btn-sm">+ Tulis Resep</a>
          <?php endif; ?>
        </div>

        <?php if (empty($myArticles)): ?>
          <div class="state-box" style="margin-top:0.85rem;">
            <h3 class="state-title">Anda belum memiliki artikel resep</h3>
            <p class="state-desc">
              Bagikan resep tradisional daerah atau warisan keluarga Anda agar dapat dipelajari pembaca Nusantara Plate.
            </p>
            <a href="resep.php?tambah=1#form-resep" class="btn-sogan">Tulis Resep Pertama</a>
          </div>
        <?php else: ?>
          <div class="crud-item-list">
            <?php foreach ($myArticles as $art): ?>
              <?php $thumb = resolve_upload_image($art['gambar'] ?? null, 'articles'); ?>
              <article class="crud-item-row">
                <div class="crud-item-thumb">
                  <?php if ($thumb !== null): ?>
                    <img src="../<?= e($thumb) ?>" alt="<?= e($art['judul']) ?>" width="120" height="90" loading="lazy">
                  <?php else: ?>
                    <div class="crud-thumb-empty">Tanpa foto</div>
                  <?php endif; ?>
                </div>

                <div class="crud-item-info">
                  <div class="tag-row" style="margin-bottom:0.35rem;">
                    <span class="region-badge"><?= icon_location() ?><span><?= e($art['daerah']) ?></span></span>
                    <span class="category-tag"><?= e($art['kategori']) ?></span>
                    <span class="category-tag"><?= e(label_kesulitan((string) $art['kesulitan'])) ?></span>
                  </div>
                  <h3 class="crud-item-title">
                    <a href="../detail-artikel.php?id=<?= (int) $art['id'] ?>" class="table-item-link">
                      <?= e($art['judul']) ?>
                    </a>
                  </h3>
                  <p class="dash-muted" style="margin:0.3rem 0 0;">
                    <?= (int) $art['porsi'] ?> porsi &middot; <?= e(format_durasi((int) $art['waktu_masak'])) ?> &middot; <?= (int) $art['views'] ?> dibaca &middot; <?= e(format_tanggal_id($art['created_at'] ?? null)) ?>
                  </p>
                </div>

                <div class="crud-item-actions">
                  <a href="../detail-artikel.php?id=<?= (int) $art['id'] ?>" class="btn-outline-nila btn-sm">Lihat</a>
                  <a href="resep.php?edit=<?= (int) $art['id'] ?>#form-resep" class="btn-outline-nila btn-sm">Edit</a>
                  <form
                    method="post"
                    action="resep.php"
                    class="inline-delete-form"
                    data-confirm-delete="Hapus artikel resep '<?= e($art['judul']) ?>'? Foto dan seluruh catatan resep ini akan ikut terhapus."
                  >
                    <input type="hidden" name="form_action" value="delete_article">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="delete_id" value="<?= (int) $art['id'] ?>">
                    <button type="submit" class="btn-danger-outline btn-sm">Hapus</button>
                  </form>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
