<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$dbError = null;
$pdo = get_db_connection($dbError);

$profile = require_user_segment($pdo);
$userId = (int) ($profile['id'] ?? 0);

$myStats = ['resep' => 0, 'galeri' => 0, 'favorit' => 0];
$myArticles = [];

if ($pdo !== null && $userId > 0) {
    try {
        $countStmt = $pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM articles WHERE user_id = :uid1) AS total_resep,
                (SELECT COUNT(*) FROM gallery WHERE user_id = :uid2) AS total_galeri,
                (SELECT COUNT(*) FROM favorites f INNER JOIN articles a ON a.id = f.article_id WHERE f.user_id = :uid3 AND a.status = 'publish') AS total_favorit"
        );
        $countStmt->execute([':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId]);
        $counts = $countStmt->fetch();
        if ($counts !== false) {
            $myStats['resep'] = (int) $counts['total_resep'];
            $myStats['galeri'] = (int) $counts['total_galeri'];
            $myStats['favorit'] = (int) $counts['total_favorit'];
        }

        $artStmt = $pdo->prepare(
            'SELECT id, judul, daerah, kategori, views, status, created_at
             FROM articles
             WHERE user_id = :uid
             ORDER BY created_at DESC, id DESC
             LIMIT 5'
        );
        $artStmt->execute([':uid' => $userId]);
        $myArticles = $artStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Data dashboard pribadi belum dapat dimuat dari database.';
    }
}

$avatarRelative = resolve_upload_image($profile['foto'] ?? null, 'users');
$initials = user_initials((string) ($profile['nama'] ?? 'NP'));

$basePath = '../';
$pageTitle = 'Dashboard Anggota | Nusantara Plate';
$pageDescription = 'Ringkasan profil, jumlah resep, dan kiriman terbaru milik anggota Nusantara Plate.';
$activeNav = 'dashboard';
$activeUserNav = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Dashboard Anggota</h1>
          <p class="section-subtitle">
            Halo, <?= e($profile['nama'] ?? '') ?>. Kelola profil, artikel resep, dan foto galeri kuliner Anda dari sini.
          </p>
        </div>
        <div class="register-actions">
          <a href="resep.php?tambah=1#form-resep" class="btn-sogan">Tulis Resep Baru</a>
          <a href="galeri.php" class="btn-outline-nila">Unggah Foto Galeri</a>
        </div>
      </div>

      <?php require __DIR__ . '/../includes/user_nav.php'; ?>

      <?php if ($dbError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <div class="dash-grid">
        <aside class="dash-card">
          <div class="dash-profile-head">
            <?php if ($avatarRelative !== null): ?>
              <img src="../<?= e($avatarRelative) ?>" alt="Foto profil <?= e($profile['nama'] ?? '') ?>" class="dash-avatar" width="72" height="72">
            <?php else: ?>
              <div class="dash-avatar dash-avatar--initials" aria-hidden="true"><?= e($initials) ?></div>
            <?php endif; ?>
            <div>
              <h2 class="dash-card-title" style="margin-bottom:0.2rem;"><?= e($profile['nama'] ?? '') ?></h2>
              <p class="dash-muted" style="margin:0;">@<?= e($profile['username'] ?? '') ?> &middot; Anggota</p>
            </div>
          </div>

          <dl class="dash-dl">
            <div>
              <dt>Email</dt>
              <dd><?= e($profile['email'] ?? '-') ?></dd>
            </div>
            <div>
              <dt>Telepon</dt>
              <dd><?= e($profile['telp'] ?? '-') ?></dd>
            </div>
            <div>
              <dt>Kota / Domisili</dt>
              <dd><?= e($profile['alamat'] ?? '-') ?></dd>
            </div>
            <div>
              <dt>Terdaftar sejak</dt>
              <dd><?= e(format_tanggal_id($profile['created_at'] ?? null)) ?></dd>
            </div>
          </dl>

          <div class="recipe-sidebar-actions">
            <a href="profil.php" class="btn-outline-nila">Edit Profil &amp; Password</a>
          </div>
        </aside>

        <div class="dash-main-col">
          <div class="dash-stats-row">
            <a href="resep.php" class="dash-stat-box dash-stat-box--link">
              <span class="dash-stat-label">Artikel Resep Saya</span>
              <strong class="dash-stat-value"><?= $myStats['resep'] ?></strong>
              <span class="dash-stat-cta">Kelola resep &rarr;</span>
            </a>
            <a href="galeri.php" class="dash-stat-box dash-stat-box--link">
              <span class="dash-stat-label">Foto Galeri Saya</span>
              <strong class="dash-stat-value"><?= $myStats['galeri'] ?></strong>
              <span class="dash-stat-cta">Kelola galeri &rarr;</span>
            </a>
            <a href="favorit.php" class="dash-stat-box dash-stat-box--link">
              <span class="dash-stat-label">Resep Favorit</span>
              <strong class="dash-stat-value"><?= $myStats['favorit'] ?></strong>
              <span class="dash-stat-cta">Lihat favorit &rarr;</span>
            </a>
          </div>

          <div class="dash-card">
            <div class="crud-card-head">
              <h2 class="dash-card-title" style="margin:0;">Artikel Resep Terbaru Milik Anda</h2>
              <a href="resep.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Lihat semua &rarr;</a>
            </div>
            <?php if (empty($myArticles)): ?>
              <p class="dash-muted" style="margin:0.75rem 0 1rem;">
                Anda belum menulis artikel resep. Mulai catat resep masakan khas keluarga Anda sekarang.
              </p>
              <a href="resep.php?tambah=1#form-resep" class="btn-sogan">Tulis Resep Pertama</a>
            <?php else: ?>
              <div class="dash-table-wrap" style="margin-top:0.75rem;">
                <table class="dash-table">
                  <thead>
                    <tr>
                      <th>Judul Resep</th>
                      <th>Daerah</th>
                      <th>Jenis</th>
                      <th>Dibaca</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($myArticles as $art): ?>
                      <tr>
                        <td>
                          <a href="../detail-artikel.php?id=<?= (int) $art['id'] ?>" class="table-item-link">
                            <strong><?= e($art['judul']) ?></strong>
                          </a>
                          <br>
                          <span class="dash-muted"><?= e(format_tanggal_id($art['created_at'])) ?></span>
                        </td>
                        <td><?= e($art['daerah']) ?></td>
                        <td><?= e($art['kategori']) ?></td>
                        <td><?= (int) $art['views'] ?></td>
                        <td>
                          <a href="resep.php?edit=<?= (int) $art['id'] ?>#form-resep" class="btn-link-editorial" style="min-height:auto;padding:0;">Edit</a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
