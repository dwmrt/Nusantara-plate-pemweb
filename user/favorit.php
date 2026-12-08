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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['form_action'] ?? '') === 'remove_favorite') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } elseif ($pdo !== null) {
        $articleId = filter_var($_POST['article_id'] ?? 0, FILTER_VALIDATE_INT);
        if (is_int($articleId) && $articleId > 0) {
            try {
                $del = $pdo->prepare('DELETE FROM favorites WHERE user_id = :uid AND article_id = :aid');
                $del->execute([':uid' => $userId, ':aid' => $articleId]);
                $_SESSION['flash_success'] = 'Resep telah dihapus dari daftar favorit Anda.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal menghapus resep dari daftar favorit.';
            }
        }
    }
    header('Location: favorit.php');
    exit;
}

$favoritesList = [];
if ($pdo !== null && $userId > 0) {
    try {
        $stmt = $pdo->prepare(
            "SELECT
                f.created_at AS favorited_at,
                a.id, a.judul, a.daerah, a.kategori, a.ringkasan, a.asal_usul, a.porsi, a.waktu_masak, a.kesulitan, a.views, a.gambar,
                u.nama AS penulis,
                (SELECT COALESCE(AVG(c.rating), 0) FROM comments c WHERE c.article_id = a.id) AS avg_rating,
                (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id) AS com_count
             FROM favorites f
             INNER JOIN articles a ON a.id = f.article_id
             INNER JOIN users u ON u.id = a.user_id
             WHERE f.user_id = :uid AND a.status = 'publish'
             ORDER BY f.created_at DESC, f.id DESC"
        );
        $stmt->execute([':uid' => $userId]);
        $favoritesList = $stmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar resep favorit belum dapat dimuat dari database.';
    }
}

$basePath = '../';
$pageTitle = 'Resep Favorit Saya | Nusantara Plate';
$pageDescription = 'Kumpulan resep tradisional pilihan yang Anda simpan ke daftar favorit Nusantara Plate.';
$activeNav = 'dashboard';
$activeUserNav = 'favorit';
$loadSweetAlert = true;

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Resep Favorit Saya</h1>
          <p class="section-subtitle">
            Kumpulan resep tradisional yang Anda tandai agar mudah ditemukan kembali saat ingin memasak.
          </p>
        </div>
        <div class="register-actions">
          <a href="../artikel.php" class="btn-outline-nila">Jelajahi Semua Resep</a>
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

      <?php if (empty($favoritesList)): ?>
        <div class="state-box">
          <h2 class="state-title">Belum ada resep favorit</h2>
          <p class="state-desc">
            Buka halaman detail resep mana saja lalu klik tombol <strong>Simpan Favorit</strong> untuk menyimpannya di sini.
          </p>
          <a href="../artikel.php" class="btn-sogan">Cari Resep Nusantara</a>
        </div>
      <?php else: ?>
        <div class="recipe-grid">
          <?php foreach ($favoritesList as $fav): ?>
            <?php
            $detailHref = '../detail-artikel.php?id=' . (int) $fav['id'];
            $imgPath = resolve_upload_image($fav['gambar'] ?? null, 'articles');
            $avgRating = round((float) ($fav['avg_rating'] ?? 0), 1);
            $comCount = (int) ($fav['com_count'] ?? 0);
            ?>
            <article class="recipe-card" data-motion-card>
              <a href="<?= e($detailHref) ?>" class="dish-media-link" aria-label="Baca artikel <?= e($fav['judul']) ?>">
                <div class="dish-media">
                  <?php if ($imgPath !== null): ?>
                    <img src="../<?= e($imgPath) ?>" alt="<?= e($fav['judul']) ?>" width="480" height="300" loading="lazy">
                  <?php else: ?>
                    <div class="dish-media-placeholder">
                      <span class="placeholder-region"><?= icon_location() ?><span><?= e($fav['daerah']) ?></span></span>
                      <div>
                        <p class="placeholder-dish"><?= e($fav['judul']) ?></p>
                        <p class="placeholder-note">Foto belum diunggah ke uploads/articles</p>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </a>

              <div class="recipe-card-body">
                <div class="tag-row">
                  <span class="region-badge"><?= icon_location() ?><span><?= e($fav['daerah']) ?></span></span>
                  <span class="category-tag"><?= e($fav['kategori']) ?></span>
                </div>
                <h2 class="card-heading">
                  <a href="<?= e($detailHref) ?>" class="card-heading-link"><?= e($fav['judul']) ?></a>
                </h2>
                <p class="card-summary"><?= e($fav['ringkasan'] ?: $fav['asal_usul']) ?></p>
                <div class="meta-line">
                  <span><?= e(format_durasi((int) $fav['waktu_masak'])) ?></span>
                  <span class="meta-item"><?= icon_views() ?><span><?= (int) $fav['views'] ?> dibaca</span></span>
                  <?php if ($comCount > 0): ?>
                    <span>Rating <?= number_format($avgRating, 1, ',', '.') ?>/5</span>
                  <?php endif; ?>
                </div>
                <div class="card-footer-row">
                  <a href="<?= e($detailHref) ?>" class="btn-outline-nila btn-sm">Baca Resep</a>
                  <form
                    method="post"
                    action="favorit.php"
                    class="inline-delete-form"
                    data-confirm-delete="Hapus '<?= e($fav['judul']) ?>' dari daftar favorit Anda?"
                  >
                    <input type="hidden" name="form_action" value="remove_favorite">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="article_id" value="<?= (int) $fav['id'] ?>">
                    <button type="submit" class="btn-danger-outline btn-sm">Hapus</button>
                  </form>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
