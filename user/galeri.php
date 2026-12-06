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
$editingItem = null;

$formValues = [
    'id' => 0,
    'nama_makanan' => '',
    'daerah' => '',
    'kategori' => '',
    'deskripsi' => '',
    'file_foto' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['form_action'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $submitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($pdo === null) {
        $submitError = 'Aksi tidak dapat diproses karena koneksi database tidak aktif.';
    } elseif ($action === 'delete_gallery') {
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($deleteId) || $deleteId <= 0) {
            $_SESSION['flash_error'] = 'ID foto galeri tidak valid.';
            header('Location: galeri.php');
            exit;
        }

        try {
            $checkStmt = $pdo->prepare('SELECT id, file_foto FROM gallery WHERE id = :id AND user_id = :uid LIMIT 1');
            $checkStmt->execute([':id' => $deleteId, ':uid' => $userId]);
            $owned = $checkStmt->fetch();

            if ($owned === false) {
                $_SESSION['flash_error'] = 'Aksi ditolak. Foto galeri tidak ditemukan atau bukan milik akun Anda.';
                header('Location: galeri.php');
                exit;
            }

            $extraPhotosToDelete = fetch_gallery_extra_photos($pdo, $deleteId);

            $delStmt = $pdo->prepare('DELETE FROM gallery WHERE id = :id AND user_id = :uid');
            $delStmt->execute([':id' => $deleteId, ':uid' => $userId]);

            if (!empty($owned['file_foto'])) {
                delete_upload_file((string) $owned['file_foto'], 'gallery');
            }
            foreach ($extraPhotosToDelete as $ep) {
                delete_upload_file((string) ($ep['file_foto'] ?? ''), 'gallery');
            }

            $_SESSION['flash_success'] = 'Foto makanan berhasil dihapus dari galeri Anda.';
            header('Location: galeri.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal menghapus foto galeri dari database.';
        }
    } elseif ($action === 'save_gallery') {
        $editId = filter_var($_POST['gallery_id'] ?? 0, FILTER_VALIDATE_INT);
        $editId = (is_int($editId) && $editId > 0) ? $editId : 0;

        $formValues['id'] = $editId;
        $formValues['nama_makanan'] = trim((string) ($_POST['nama_makanan'] ?? ''));
        $formValues['daerah'] = trim((string) ($_POST['daerah'] ?? ''));
        $formValues['kategori'] = trim((string) ($_POST['kategori'] ?? ''));
        $formValues['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));

        if ($editId > 0) {
            $ownStmt = $pdo->prepare('SELECT * FROM gallery WHERE id = :id AND user_id = :uid LIMIT 1');
            $ownStmt->execute([':id' => $editId, ':uid' => $userId]);
            $editingItem = $ownStmt->fetch() ?: null;

            if ($editingItem === null) {
                $_SESSION['flash_error'] = 'Perubahan ditolak. Foto galeri tersebut tidak ditemukan atau bukan milik akun Anda.';
                header('Location: galeri.php');
                exit;
            }

            $formValues['file_foto'] = (string) ($editingItem['file_foto'] ?? '');
        }

        if ($formValues['nama_makanan'] === '') {
            $errors['nama_makanan'] = 'Nama makanan wajib diisi.';
        } elseif (mb_strlen($formValues['nama_makanan']) < 2 || mb_strlen($formValues['nama_makanan']) > 150) {
            $errors['nama_makanan'] = 'Nama makanan harus terdiri dari 2 sampai 150 karakter.';
        }

        if ($formValues['daerah'] === '' || !in_array($formValues['daerah'], DAFTAR_DAERAH, true)) {
            $errors['daerah'] = 'Silakan pilih daerah asal dari daftar yang tersedia.';
        }

        if ($formValues['kategori'] === '' || !in_array($formValues['kategori'], KATEGORI_MAKANAN, true)) {
            $errors['kategori'] = 'Silakan pilih jenis makanan dari daftar yang tersedia.';
        }

        if (mb_strlen($formValues['deskripsi']) > 1000) {
            $errors['deskripsi'] = 'Deskripsi maksimal 1000 karakter.';
        }

        $selectedFiles = normalize_uploaded_files($_FILES['file_foto'] ?? null);
        $uploadedFileNames = [];

        if ($editId === 0 && empty($selectedFiles)) {
            $errors['file_foto'] = 'Foto makanan wajib diunggah (1 sampai 5 foto JPG/PNG, maksimal 2 MB per foto).';
        } elseif (empty($errors) && !empty($selectedFiles)) {
            $uploadResult = handle_multi_image_upload($selectedFiles, 'gallery', 5);
            if (!$uploadResult['ok']) {
                $errors['file_foto'] = $uploadResult['error'] ?? 'Foto gagal diunggah.';
            } else {
                $uploadedFileNames = $uploadResult['filenames'] ?? [];
            }
        }

        if (empty($errors)) {
            $replaceCover = !empty($_POST['ganti_sampul']);
            $removeExtraIds = array_values(array_filter(
                array_map(static fn ($v): int => (int) $v, (array) ($_POST['hapus_foto_tambahan'] ?? [])),
                static fn (int $id): bool => $id > 0
            ));

            try {
                $pdo->beginTransaction();

                if ($editId > 0) {
                    $oldFile = $editingItem['file_foto'] ?? null;
                    $finalCover = $oldFile;
                    $extraToInsert = [];
                    $deleteOldCover = false;

                    if (!empty($uploadedFileNames)) {
                        if (empty($oldFile) || $replaceCover) {
                            $finalCover = $uploadedFileNames[0];
                            $extraToInsert = array_slice($uploadedFileNames, 1);
                            $deleteOldCover = !empty($oldFile) && $oldFile !== $finalCover;
                        } else {
                            $extraToInsert = $uploadedFileNames;
                        }
                    }

                    $upd = $pdo->prepare(
                        'UPDATE gallery
                         SET nama_makanan = :nama, daerah = :daerah, kategori = :kategori, file_foto = :foto, deskripsi = :deskripsi
                         WHERE id = :id AND user_id = :uid'
                    );
                    $upd->execute([
                        ':nama' => $formValues['nama_makanan'],
                        ':daerah' => $formValues['daerah'],
                        ':kategori' => $formValues['kategori'],
                        ':foto' => $finalCover,
                        ':deskripsi' => $formValues['deskripsi'] !== '' ? $formValues['deskripsi'] : null,
                        ':id' => $editId,
                        ':uid' => $userId,
                    ]);

                    $removedExtraFiles = [];
                    if (!empty($removeExtraIds)) {
                        $selExtra = $pdo->prepare('SELECT id, file_foto FROM gallery_photos WHERE id = :pid AND gallery_id = :gid LIMIT 1');
                        $delExtra = $pdo->prepare('DELETE FROM gallery_photos WHERE id = :pid AND gallery_id = :gid');
                        foreach ($removeExtraIds as $pid) {
                            $selExtra->execute([':pid' => $pid, ':gid' => $editId]);
                            $extraRow = $selExtra->fetch();
                            if ($extraRow !== false) {
                                $delExtra->execute([':pid' => $pid, ':gid' => $editId]);
                                $removedExtraFiles[] = (string) $extraRow['file_foto'];
                            }
                        }
                    }

                    if (!empty($extraToInsert)) {
                        $maxUrutanStmt = $pdo->prepare('SELECT COALESCE(MAX(urutan), 0) FROM gallery_photos WHERE gallery_id = :gid');
                        $maxUrutanStmt->execute([':gid' => $editId]);
                        $urutan = (int) $maxUrutanStmt->fetchColumn();
                        $insPhoto = $pdo->prepare('INSERT INTO gallery_photos (gallery_id, file_foto, urutan) VALUES (:gid, :file, :urutan)');
                        foreach ($extraToInsert as $extraFile) {
                            $urutan++;
                            $insPhoto->execute([':gid' => $editId, ':file' => $extraFile, ':urutan' => $urutan]);
                        }
                    }

                    $pdo->commit();

                    if ($deleteOldCover) {
                        delete_upload_file((string) $oldFile, 'gallery');
                    }
                    foreach ($removedExtraFiles as $rf) {
                        delete_upload_file($rf, 'gallery');
                    }

                    $_SESSION['flash_success'] = 'Album foto galeri berhasil diperbarui dan langsung tampil di galeri publik.';
                } else {
                    $coverFile = $uploadedFileNames[0];
                    $extraToInsert = array_slice($uploadedFileNames, 1);

                    $ins = $pdo->prepare(
                        'INSERT INTO gallery (user_id, nama_makanan, daerah, kategori, file_foto, deskripsi)
                         VALUES (:uid, :nama, :daerah, :kategori, :foto, :deskripsi)'
                    );
                    $ins->execute([
                        ':uid' => $userId,
                        ':nama' => $formValues['nama_makanan'],
                        ':daerah' => $formValues['daerah'],
                        ':kategori' => $formValues['kategori'],
                        ':foto' => $coverFile,
                        ':deskripsi' => $formValues['deskripsi'] !== '' ? $formValues['deskripsi'] : null,
                    ]);

                    $newGalleryId = (int) $pdo->lastInsertId();
                    if ($newGalleryId > 0 && !empty($extraToInsert)) {
                        $insPhoto = $pdo->prepare('INSERT INTO gallery_photos (gallery_id, file_foto, urutan) VALUES (:gid, :file, :urutan)');
                        foreach ($extraToInsert as $idx => $extraFile) {
                            $insPhoto->execute([':gid' => $newGalleryId, ':file' => $extraFile, ':urutan' => $idx + 1]);
                        }
                    }

                    $pdo->commit();

                    $uploadedCount = count($uploadedFileNames);
                    $_SESSION['flash_success'] = $uploadedCount > 1
                        ? '1 item galeri baru berhasil ditambahkan dengan ' . $uploadedCount . ' foto di dalamnya.'
                        : 'Foto makanan baru berhasil ditambahkan ke galeri Anda.';
                }

                header('Location: galeri.php');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($uploadedFileNames as $savedFile) {
                    delete_upload_file($savedFile, 'gallery');
                }
                $submitError = 'Gagal menyimpan data foto galeri ke database. Silakan coba lagi.';
            }
        }
    }
} elseif (isset($_GET['edit']) && $pdo !== null) {
    $requestedEditId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!is_int($requestedEditId) || $requestedEditId <= 0) {
        $flashError = 'ID foto galeri untuk diedit tidak valid.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM gallery WHERE id = :id AND user_id = :uid LIMIT 1');
            $stmt->execute([':id' => $requestedEditId, ':uid' => $userId]);
            $row = $stmt->fetch();

            if ($row === false) {
                $flashError = 'Akses edit ditolak. Foto galeri tidak ditemukan atau bukan milik akun Anda.';
            } else {
                $editingItem = $row;
                $formValues = [
                    'id' => (int) $row['id'],
                    'nama_makanan' => (string) $row['nama_makanan'],
                    'daerah' => (string) $row['daerah'],
                    'kategori' => (string) $row['kategori'],
                    'deskripsi' => (string) ($row['deskripsi'] ?? ''),
                    'file_foto' => (string) ($row['file_foto'] ?? ''),
                ];
            }
        } catch (PDOException $e) {
            $dbError = 'Data foto untuk diedit belum dapat dibaca dari database.';
        }
    }
}

$myGallery = [];
if ($pdo !== null && $userId > 0) {
    try {
        $listStmt = $pdo->prepare(
            'SELECT * FROM gallery WHERE user_id = :uid ORDER BY created_at DESC, id DESC'
        );
        $listStmt->execute([':uid' => $userId]);
        $myGallery = $listStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar galeri Anda belum dapat dimuat dari database.';
    }
}

$isEditing = $formValues['id'] > 0;
$currentEditImg = $isEditing ? resolve_upload_image($formValues['file_foto'], 'gallery') : null;
$existingExtraPhotos = ($isEditing && $pdo !== null) ? fetch_gallery_extra_photos($pdo, (int) $formValues['id']) : [];

$basePath = '../';
$pageTitle = 'Galeri Saya | Nusantara Plate';
$pageDescription = 'Unggah, ubah, dan kelola koleksi foto makanan khas daerah milik Anda di Nusantara Plate.';
$activeNav = 'dashboard';
$activeUserNav = 'galeri';
$loadSweetAlert = true;

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Galeri Kuliner Saya</h1>
          <p class="section-subtitle">
            Kelola foto makanan khas daerah yang Anda unggah. Semua kiriman langsung tampil di halaman Galeri Publik.
          </p>
        </div>
        <div class="register-actions">
          <a href="../galeri.php" class="btn-outline-nila">Lihat Galeri Publik</a>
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

      <div class="crud-layout">
        <section id="form-galeri" class="dash-card crud-form-card" aria-labelledby="heading-form-galeri">
          <div class="crud-card-head">
            <h2 id="heading-form-galeri" class="dash-card-title" style="margin:0;">
              <?= $isEditing ? 'Edit Foto Galeri' : 'Unggah Foto Baru' ?>
            </h2>
            <?php if ($isEditing): ?>
              <a href="galeri.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Batal Edit</a>
            <?php endif; ?>
          </div>

          <form
            id="userGalleryForm"
            method="post"
            action="galeri.php<?= $isEditing ? '?edit=' . (int) $formValues['id'] : '' ?>"
            enctype="multipart/form-data"
            class="vertical-form"
            data-mode="<?= $isEditing ? 'edit' : 'create' ?>"
            novalidate
          >
            <input type="hidden" name="form_action" value="save_gallery">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="gallery_id" value="<?= (int) $formValues['id'] ?>">

            <div>
              <label for="gal_nama" class="field-label">Nama makanan <span class="req-mark">*</span></label>
              <input
                type="text"
                id="gal_nama"
                name="nama_makanan"
                class="field-control<?= isset($errors['nama_makanan']) ? ' is-invalid' : '' ?>"
                value="<?= e($formValues['nama_makanan']) ?>"
                maxlength="150"
                placeholder="Contoh: Rawon Daging Khas Surabaya"
                required
                aria-describedby="gal_nama_err"
                <?= isset($errors['nama_makanan']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="gal_nama_err" class="field-error" role="alert"><?= e($errors['nama_makanan'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_daerah" class="field-label">Daerah asal <span class="req-mark">*</span></label>
              <select
                id="gal_daerah"
                name="daerah"
                class="field-control<?= isset($errors['daerah']) ? ' is-invalid' : '' ?>"
                required
                aria-describedby="gal_daerah_err"
                <?= isset($errors['daerah']) ? 'aria-invalid="true"' : '' ?>
              >
                <option value="">Pilih daerah asal</option>
                <?php foreach (DAFTAR_DAERAH as $daerah): ?>
                  <option value="<?= e($daerah) ?>"<?= $formValues['daerah'] === $daerah ? ' selected' : '' ?>>
                    <?= e($daerah) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p id="gal_daerah_err" class="field-error" role="alert"><?= e($errors['daerah'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_kategori" class="field-label">Jenis makanan <span class="req-mark">*</span></label>
              <select
                id="gal_kategori"
                name="kategori"
                class="field-control<?= isset($errors['kategori']) ? ' is-invalid' : '' ?>"
                required
                aria-describedby="gal_kategori_err"
                <?= isset($errors['kategori']) ? 'aria-invalid="true"' : '' ?>
              >
                <option value="">Pilih jenis makanan</option>
                <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                  <option value="<?= e($kat) ?>"<?= $formValues['kategori'] === $kat ? ' selected' : '' ?>>
                    <?= e($kat) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p id="gal_kategori_err" class="field-error" role="alert"><?= e($errors['kategori'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_deskripsi" class="field-label">Deskripsi singkat</label>
              <textarea
                id="gal_deskripsi"
                name="deskripsi"
                rows="3"
                maxlength="1000"
                class="field-control field-textarea field-textarea--sm<?= isset($errors['deskripsi']) ? ' is-invalid' : '' ?>"
                placeholder="Ceritakan singkat sajian, pelengkap, atau keunikan hidangan pada foto ini..."
                aria-describedby="gal_deskripsi_err"
                <?= isset($errors['deskripsi']) ? 'aria-invalid="true"' : '' ?>
              ><?= e($formValues['deskripsi']) ?></textarea>
              <p id="gal_deskripsi_err" class="field-error" role="alert"><?= e($errors['deskripsi'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_foto" class="field-label">
                <?= $isEditing ? 'Tambah foto ke item ini (bisa pilih 1 sampai 5 foto sekaligus)' : 'Foto makanan (bisa pilih 1 sampai 5 foto sekaligus) <span class="req-mark">*</span>' ?>
              </label>
              <input
                type="file"
                id="gal_foto"
                name="file_foto[]"
                accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                class="field-control field-file<?= isset($errors['file_foto']) ? ' is-invalid' : '' ?>"
                data-image-preview="galFotoPreview"
                data-max-files="5"
                multiple
                <?= !$isEditing ? 'required' : '' ?>
                aria-describedby="gal_foto_hint gal_foto_err"
                <?= isset($errors['file_foto']) ? 'aria-invalid="true"' : '' ?>
              >
              <p id="gal_foto_hint" class="field-hint">
                Hanya JPG atau PNG asli, maksimal 2 MB per foto (maksimal 5 foto sekali unggah).
              </p>
              <p id="gal_foto_err" class="field-error" role="alert"><?= e($errors['file_foto'] ?? '') ?></p>

              <div id="galFotoPreview" class="upload-preview-grid" hidden></div>

              <?php if ($isEditing && $currentEditImg !== null): ?>
                <label class="inline-check-label inline-check-label--compact">
                  <input type="checkbox" name="ganti_sampul" value="1">
                  <span>Jadikan foto baru pertama sebagai sampul utama</span>
                </label>

                <div class="existing-photos-block">
                  <p class="field-label" style="margin-bottom:0.45rem;">Foto tersimpan pada item ini</p>
                  <div class="existing-photos-grid">
                    <div class="existing-photo-tile">
                      <img src="../<?= e($currentEditImg) ?>" alt="Sampul utama galeri" width="110" height="82">
                      <span class="existing-photo-tag">Sampul Utama</span>
                    </div>
                    <?php foreach ($existingExtraPhotos as $ep): ?>
                      <?php $epUrl = resolve_upload_image($ep['file_foto'] ?? null, 'gallery'); ?>
                      <?php if ($epUrl !== null): ?>
                        <div class="existing-photo-tile">
                          <img src="../<?= e($epUrl) ?>" alt="Foto tambahan galeri" width="110" height="82">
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
              <button type="submit" id="gallerySubmitBtn" class="btn-sogan">
                <?= $isEditing ? 'Simpan Perubahan' : 'Unggah ke Galeri' ?>
              </button>
              <?php if ($isEditing): ?>
                <a href="galeri.php" class="btn-outline-nila">Batal</a>
              <?php endif; ?>
            </div>
          </form>
        </section>

        <section class="dash-card crud-list-card" aria-labelledby="heading-list-galeri">
          <div class="crud-card-head">
            <h2 id="heading-list-galeri" class="dash-card-title" style="margin:0;">
              Daftar Foto Anda (<?= count($myGallery) ?>)
            </h2>
          </div>

          <?php if (empty($myGallery)): ?>
            <div class="state-box" style="margin-top:0.75rem;">
              <h3 class="state-title">Belum ada foto galeri</h3>
              <p class="state-desc" style="margin-bottom:0;">
                Unggah foto makanan tradisional pertama Anda melalui formulir di samping.
              </p>
            </div>
          <?php else: ?>
            <div class="crud-item-list">
              <?php foreach ($myGallery as $item): ?>
                <?php $thumb = resolve_upload_image($item['file_foto'] ?? null, 'gallery'); ?>
                <article class="crud-item-row">
                  <div class="crud-item-thumb">
                    <?php if ($thumb !== null): ?>
                      <img src="../<?= e($thumb) ?>" alt="<?= e($item['nama_makanan']) ?>" width="120" height="90" loading="lazy">
                    <?php else: ?>
                      <div class="crud-thumb-empty">Tanpa foto</div>
                    <?php endif; ?>
                  </div>

                  <div class="crud-item-info">
                    <div class="tag-row" style="margin-bottom:0.35rem;">
                      <span class="region-badge"><?= icon_location() ?><span><?= e($item['daerah']) ?></span></span>
                      <span class="category-tag"><?= e($item['kategori']) ?></span>
                    </div>
                    <h3 class="crud-item-title"><?= e($item['nama_makanan']) ?></h3>
                    <?php if (!empty($item['deskripsi'])): ?>
                      <p class="crud-item-desc"><?= e($item['deskripsi']) ?></p>
                    <?php endif; ?>
                    <p class="dash-muted" style="margin:0.35rem 0 0;">
                      Diunggah <?= e(format_tanggal_id($item['created_at'] ?? null)) ?>
                    </p>
                  </div>

                  <div class="crud-item-actions">
                    <a href="galeri.php?edit=<?= (int) $item['id'] ?>#form-galeri" class="btn-outline-nila btn-sm">Edit</a>
                    <form
                      method="post"
                      action="galeri.php"
                      class="inline-delete-form"
                      data-confirm-delete="Hapus foto '<?= e($item['nama_makanan']) ?>' dari galeri Anda? Tindakan ini tidak dapat dibatalkan."
                    >
                      <input type="hidden" name="form_action" value="delete_gallery">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="delete_id" value="<?= (int) $item['id'] ?>">
                      <button type="submit" class="btn-danger-outline btn-sm">Hapus</button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
