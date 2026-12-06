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
$editingItem = null;

$authorOptions = [];
if ($pdo !== null) {
    try {
        $authorOptions = $pdo->query('SELECT id, nama, username FROM users ORDER BY nama ASC')->fetchAll();
    } catch (PDOException $e) {
        $authorOptions = [];
    }
}
$validAuthorIds = array_map(static fn (array $row): int => (int) $row['id'], $authorOptions);

$formValues = [
    'id' => 0,
    'user_id' => $currentAdminId,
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
        $showForm = ($action === 'save_gallery');
    } elseif ($pdo === null) {
        $submitError = 'Aksi tidak dapat diproses karena koneksi database tidak aktif.';
        $showForm = ($action === 'save_gallery');
    } elseif ($action === 'delete_gallery') {
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($deleteId) || $deleteId <= 0) {
            $_SESSION['flash_error'] = 'ID foto galeri tidak valid.';
            header('Location: gallery.php');
            exit;
        }

        try {
            $stmt = $pdo->prepare('SELECT id, file_foto FROM gallery WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $deleteId]);
            $row = $stmt->fetch();

            if ($row === false) {
                $_SESSION['flash_error'] = 'Foto galeri tidak ditemukan.';
                header('Location: gallery.php');
                exit;
            }

            $extraPhotosToDelete = fetch_gallery_extra_photos($pdo, $deleteId);

            $del = $pdo->prepare('DELETE FROM gallery WHERE id = :id');
            $del->execute([':id' => $deleteId]);

            if (!empty($row['file_foto'])) {
                delete_upload_file((string) $row['file_foto'], 'gallery');
            }
            foreach ($extraPhotosToDelete as $ep) {
                delete_upload_file((string) ($ep['file_foto'] ?? ''), 'gallery');
            }

            $_SESSION['flash_success'] = 'Foto galeri berhasil dihapus dari sistem.';
            header('Location: gallery.php');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal menghapus foto galeri dari database.';
        }
    } elseif ($action === 'save_gallery') {
        $showForm = true;
        $editId = filter_var($_POST['gallery_id'] ?? 0, FILTER_VALIDATE_INT);
        $editId = (is_int($editId) && $editId > 0) ? $editId : 0;

        $ownerId = filter_var($_POST['user_id'] ?? $currentAdminId, FILTER_VALIDATE_INT);
        $ownerId = (is_int($ownerId) && $ownerId > 0) ? $ownerId : $currentAdminId;

        $formValues['id'] = $editId;
        $formValues['user_id'] = $ownerId;
        $formValues['nama_makanan'] = trim((string) ($_POST['nama_makanan'] ?? ''));
        $formValues['daerah'] = trim((string) ($_POST['daerah'] ?? ''));
        $formValues['kategori'] = trim((string) ($_POST['kategori'] ?? ''));
        $formValues['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));

        if ($editId > 0) {
            $curStmt = $pdo->prepare('SELECT * FROM gallery WHERE id = :id LIMIT 1');
            $curStmt->execute([':id' => $editId]);
            $editingItem = $curStmt->fetch() ?: null;
            if ($editingItem === null) {
                $_SESSION['flash_error'] = 'Foto galeri yang akan diperbarui tidak ditemukan.';
                header('Location: gallery.php');
                exit;
            }
            $formValues['file_foto'] = (string) ($editingItem['file_foto'] ?? '');
        }

        if (!in_array($formValues['user_id'], $validAuthorIds, true)) {
            $errors['user_id'] = 'Pilih kontributor yang terdaftar di sistem.';
        }

        if ($formValues['nama_makanan'] === '') {
            $errors['nama_makanan'] = 'Nama makanan wajib diisi.';
        } elseif (mb_strlen($formValues['nama_makanan']) < 2 || mb_strlen($formValues['nama_makanan']) > 150) {
            $errors['nama_makanan'] = 'Nama makanan harus 2 sampai 150 karakter.';
        }

        if ($formValues['daerah'] === '' || !in_array($formValues['daerah'], DAFTAR_DAERAH, true)) {
            $errors['daerah'] = 'Silakan pilih daerah asal.';
        }

        if ($formValues['kategori'] === '' || !in_array($formValues['kategori'], KATEGORI_MAKANAN, true)) {
            $errors['kategori'] = 'Silakan pilih jenis makanan.';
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
                         SET user_id = :uid, nama_makanan = :nama, daerah = :daerah, kategori = :kategori,
                             file_foto = :foto, deskripsi = :deskripsi
                         WHERE id = :id'
                    );
                    $upd->execute([
                        ':uid' => $formValues['user_id'],
                        ':nama' => $formValues['nama_makanan'],
                        ':daerah' => $formValues['daerah'],
                        ':kategori' => $formValues['kategori'],
                        ':foto' => $finalCover,
                        ':deskripsi' => $formValues['deskripsi'] !== '' ? $formValues['deskripsi'] : null,
                        ':id' => $editId,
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

                    $_SESSION['flash_success'] = 'Album foto galeri berhasil diperbarui.';
                } else {
                    $coverFile = $uploadedFileNames[0];
                    $extraToInsert = array_slice($uploadedFileNames, 1);

                    $ins = $pdo->prepare(
                        'INSERT INTO gallery (user_id, nama_makanan, daerah, kategori, file_foto, deskripsi)
                         VALUES (:uid, :nama, :daerah, :kategori, :foto, :deskripsi)'
                    );
                    $ins->execute([
                        ':uid' => $formValues['user_id'],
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
                        : 'Foto galeri baru berhasil ditambahkan.';
                }

                header('Location: gallery.php');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($uploadedFileNames as $savedFile) {
                    delete_upload_file($savedFile, 'gallery');
                }
                $submitError = 'Gagal menyimpan foto galeri ke database.';
            }
        }
    }
} elseif (isset($_GET['edit']) && $pdo !== null) {
    $requestedId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!is_int($requestedId) || $requestedId <= 0) {
        $flashError = 'ID foto galeri tidak valid.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM gallery WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $requestedId]);
            $row = $stmt->fetch();
            if ($row === false) {
                $flashError = 'Foto galeri yang dicari tidak ditemukan.';
            } else {
                $editingItem = $row;
                $showForm = true;
                $formValues = [
                    'id' => (int) $row['id'],
                    'user_id' => (int) $row['user_id'],
                    'nama_makanan' => (string) $row['nama_makanan'],
                    'daerah' => (string) $row['daerah'],
                    'kategori' => (string) $row['kategori'],
                    'deskripsi' => (string) ($row['deskripsi'] ?? ''),
                    'file_foto' => (string) ($row['file_foto'] ?? ''),
                ];
            }
        } catch (PDOException $e) {
            $dbError = 'Data foto galeri belum dapat dibaca dari database.';
        }
    }
}

$galleryList = [];
if ($pdo !== null) {
    try {
        $galleryList = $pdo->query(
            'SELECT g.*, u.nama AS penulis, u.username
             FROM gallery g
             INNER JOIN users u ON u.id = g.user_id
             ORDER BY g.created_at DESC, g.id DESC'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar foto galeri belum dapat dimuat dari database.';
    }
}

$isEditing = $formValues['id'] > 0;
$currentEditImg = $isEditing ? resolve_upload_image($formValues['file_foto'], 'gallery') : null;
$existingExtraPhotos = ($isEditing && $pdo !== null) ? fetch_gallery_extra_photos($pdo, (int) $formValues['id']) : [];

$basePath = '../';
$pageTitle = 'Kelola Galeri | Dashboard Admin Nusantara Plate';
$pageDescription = 'Kelola, tambah, ubah, dan hapus seluruh foto galeri kuliner Nusantara Plate.';
$activeNav = 'dashboard';
$activeAdminNav = 'gallery';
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
          <h1 class="auth-title" data-reveal-words="load">Kelola Foto Galeri</h1>
          <p class="section-subtitle">
            Kelola seluruh foto makanan daerah dari semua anggota kontributor. Perubahan langsung tercermin di halaman Galeri Publik.
          </p>
        </div>
        <div class="register-actions">
          <?php if (!$showForm): ?>
            <a href="gallery.php?tambah=1#form-admin-gallery" class="btn-sogan">Tambah Foto</a>
          <?php else: ?>
            <a href="gallery.php" class="btn-outline-nila">Tutup Formulir</a>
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
        <section id="form-admin-gallery" class="dash-card admin-form-card" aria-labelledby="heading-admin-gal-form">
          <div class="crud-card-head">
            <h2 id="heading-admin-gal-form" class="dash-card-title" style="margin:0;">
              <?= $isEditing ? 'Edit Foto Galeri' : 'Tambah Foto Galeri Baru' ?>
            </h2>
            <a href="gallery.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Batal</a>
          </div>

          <form
            id="userGalleryForm"
            method="post"
            action="gallery.php<?= $isEditing ? '?edit=' . (int) $formValues['id'] : '?tambah=1' ?>#form-admin-gallery"
            enctype="multipart/form-data"
            class="vertical-form"
            data-mode="<?= $isEditing ? 'edit' : 'create' ?>"
            novalidate
          >
            <input type="hidden" name="form_action" value="save_gallery">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="gallery_id" value="<?= (int) $formValues['id'] ?>">

            <div>
              <label for="gal_user_id" class="field-label">Kontributor / Pemilik Foto <span class="req-mark">*</span></label>
              <select id="gal_user_id" name="user_id" class="field-control<?= isset($errors['user_id']) ? ' is-invalid' : '' ?>">
                <?php foreach ($authorOptions as $opt): ?>
                  <option value="<?= (int) $opt['id'] ?>"<?= (int) $formValues['user_id'] === (int) $opt['id'] ? ' selected' : '' ?>>
                    <?= e($opt['nama']) ?> (@<?= e($opt['username']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <p class="field-error" role="alert"><?= e($errors['user_id'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_nama" class="field-label">Nama makanan <span class="req-mark">*</span></label>
              <input type="text" id="gal_nama" name="nama_makanan" maxlength="150" class="field-control<?= isset($errors['nama_makanan']) ? ' is-invalid' : '' ?>" value="<?= e($formValues['nama_makanan']) ?>" required>
              <p id="gal_nama_err" class="field-error" role="alert"><?= e($errors['nama_makanan'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_daerah" class="field-label">Daerah asal <span class="req-mark">*</span></label>
              <select id="gal_daerah" name="daerah" class="field-control<?= isset($errors['daerah']) ? ' is-invalid' : '' ?>" required>
                <option value="">Pilih daerah asal</option>
                <?php foreach (DAFTAR_DAERAH as $daerah): ?>
                  <option value="<?= e($daerah) ?>"<?= $formValues['daerah'] === $daerah ? ' selected' : '' ?>><?= e($daerah) ?></option>
                <?php endforeach; ?>
              </select>
              <p id="gal_daerah_err" class="field-error" role="alert"><?= e($errors['daerah'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_kategori" class="field-label">Jenis makanan <span class="req-mark">*</span></label>
              <select id="gal_kategori" name="kategori" class="field-control<?= isset($errors['kategori']) ? ' is-invalid' : '' ?>" required>
                <option value="">Pilih jenis makanan</option>
                <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                  <option value="<?= e($kat) ?>"<?= $formValues['kategori'] === $kat ? ' selected' : '' ?>><?= e($kat) ?></option>
                <?php endforeach; ?>
              </select>
              <p id="gal_kategori_err" class="field-error" role="alert"><?= e($errors['kategori'] ?? '') ?></p>
            </div>

            <div>
              <label for="gal_deskripsi" class="field-label">Deskripsi singkat</label>
              <textarea id="gal_deskripsi" name="deskripsi" rows="3" maxlength="1000" class="field-control field-textarea field-textarea--sm"><?= e($formValues['deskripsi']) ?></textarea>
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
                data-image-preview="adminGalPreview"
                data-max-files="5"
                multiple
                aria-describedby="gal_foto_err"
                <?= !$isEditing ? 'required' : '' ?>
              >
              <p class="field-hint">
                Hanya JPG atau PNG asli, maksimal 2 MB per foto (maksimal 5 foto sekaligus). Semua foto tersimpan sebagai album dalam 1 item galeri ini.
              </p>
              <p id="gal_foto_err" class="field-error" role="alert"><?= e($errors['file_foto'] ?? '') ?></p>

              <div id="adminGalPreview" class="upload-preview-grid" hidden></div>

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
                <?= $isEditing ? 'Simpan Perubahan' : 'Simpan Foto' ?>
              </button>
              <a href="gallery.php" class="btn-outline-nila">Batal</a>
            </div>
          </form>
        </section>
      <?php endif; ?>

      <section class="dash-card" aria-labelledby="heading-gallery-table">
        <div class="crud-card-head">
          <h2 id="heading-gallery-table" class="dash-card-title" style="margin:0;">
            Semua Foto Galeri (<?= count($galleryList) ?>)
          </h2>
        </div>

        <div class="dash-table-wrap">
          <table class="dash-table js-admin-datatable" data-order-col="3" data-order-dir="desc">
            <thead>
              <tr>
                <th>Foto &amp; Nama Makanan</th>
                <th>Daerah &amp; Jenis</th>
                <th>Kontributor</th>
                <th>Tanggal</th>
                <th data-orderable="false">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($galleryList as $item): ?>
                <?php $thumb = resolve_upload_image($item['file_foto'] ?? null, 'gallery'); ?>
                <tr>
                  <td>
                    <div class="table-media-cell">
                      <?php if ($thumb !== null): ?>
                        <img src="../<?= e($thumb) ?>" alt="<?= e($item['nama_makanan']) ?>" class="table-thumb" width="56" height="42" loading="lazy">
                      <?php endif; ?>
                      <div>
                        <strong><?= e($item['nama_makanan']) ?></strong>
                        <?php if (!empty($item['deskripsi'])): ?>
                          <br><span class="dash-muted"><?= e(mb_strimwidth((string) $item['deskripsi'], 0, 80, '...')) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td>
                    <?= e($item['daerah']) ?><br>
                    <span class="dash-muted"><?= e($item['kategori']) ?></span>
                  </td>
                  <td>
                    <?= e($item['penulis']) ?><br>
                    <span class="dash-muted">@<?= e($item['username']) ?></span>
                  </td>
                  <td data-order="<?= e($item['created_at']) ?>"><?= e(format_tanggal_id($item['created_at'])) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="gallery.php?edit=<?= (int) $item['id'] ?>#form-admin-gallery" class="btn-outline-nila btn-xs">Edit</a>
                      <form
                        method="post"
                        action="gallery.php"
                        class="inline-delete-form"
                        data-confirm-delete="Hapus foto '<?= e($item['nama_makanan']) ?>' dari galeri?"
                      >
                        <input type="hidden" name="form_action" value="delete_gallery">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="delete_id" value="<?= (int) $item['id'] ?>">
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
