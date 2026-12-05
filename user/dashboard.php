<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login('../login.php');

if (is_admin()) {
    header('Location: ../admin/dashboard.php');
    exit;
}

$sessionUser = current_user();
$userId = (int) ($sessionUser['id'] ?? 0);

$dbError = null;
$pdo = get_db_connection($dbError);

$profile = $sessionUser;
$myStats = ['resep' => 0, 'galeri' => 0];
$myArticles = [];

if ($pdo !== null && $userId > 0) {
    try {
        $uStmt = $pdo->prepare('SELECT id, nama, username, alamat, telp, email, foto, role, status, created_at FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute([':id' => $userId]);
        $freshUser = $uStmt->fetch();

        if ($freshUser === false || ($freshUser['status'] ?? '') !== 'aktif') {
            logout_user_session();
            init_session();
            $_SESSION['flash_warning'] = 'Akun Anda tidak lagi aktif. Silakan hubungi admin.';
            header('Location: ../login.php');
            exit;
        }

        $profile = $freshUser;

        $countStmt = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM articles WHERE user_id = :uid1) AS total_resep,
                (SELECT COUNT(*) FROM gallery WHERE user_id = :uid2) AS total_galeri'
        );
        $countStmt->execute([':uid1' => $userId, ':uid2' => $userId]);
        $counts = $countStmt->fetch();
        if ($counts !== false) {
            $myStats['resep'] = (int) $counts['total_resep'];
            $myStats['galeri'] = (int) $counts['total_galeri'];
        }

        $artStmt = $pdo->prepare(
            'SELECT id, judul, daerah, kategori, views, status, created_at
             FROM articles
             WHERE user_id = :uid
             ORDER BY created_at DESC
             LIMIT 5'
        );
        $artStmt->execute([':uid' => $userId]);
        $myArticles = $artStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Data dashboard pribadi belum dapat dimuat dari database.';
    }
}

$avatarRelative = resolve_upload_image($profile['foto'] ?? null, 'users');
$initials = '';
foreach (preg_split('/\s+/', trim((string) ($profile['nama'] ?? 'U'))) ?: [] as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}

$basePath = '../';
$pageTitle = 'Dashboard Anggota | Nusantara Plate';
$pageDescription = 'Ringkasan profil, jumlah resep, dan kiriman terbaru milik anggota Nusantara Plate.';
$activeNav = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Dashboard Anggota</h1>
          <p class="section-subtitle">
            Halo, <?= e($profile['nama'] ?? '') ?>. Ringkasan akun dan kontribusi kuliner Anda tersimpan di sini.
          </p>
        </div>
        <div class="register-actions">
          <a href="../index.php" class="btn-outline-nila">Lihat Beranda</a>
          <a href="../logout.php" class="btn-sogan">Keluar</a>
        </div>
      </div>

      <?php if ($dbError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <div class="dash-grid">
        <aside class="dash-card">
          <div class="dash-profile-head">
            <?php if ($avatarRelative !== null): ?>
              <img src="../<?= e($avatarRelative) ?>" alt="Foto profil <?= e($profile['nama'] ?? '') ?>" class="dash-avatar" width="72" height="72">
            <?php else: ?>
              <div class="dash-avatar dash-avatar--initials" aria-hidden="true"><?= e($initials ?: 'NP') ?></div>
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
              <dt>Alamat</dt>
              <dd><?= e($profile['alamat'] ?? '-') ?></dd>
            </div>
            <div>
              <dt>Terdaftar sejak</dt>
              <dd><?= e(format_tanggal_id($profile['created_at'] ?? null)) ?></dd>
            </div>
          </dl>
        </aside>

        <div class="dash-main-col">
          <div class="dash-stats-row">
            <div class="dash-stat-box">
              <span class="dash-stat-label">Artikel Resep Saya</span>
              <strong class="dash-stat-value"><?= $myStats['resep'] ?></strong>
            </div>
            <div class="dash-stat-box">
              <span class="dash-stat-label">Foto Galeri Saya</span>
              <strong class="dash-stat-value"><?= $myStats['galeri'] ?></strong>
            </div>
          </div>

          <div class="dash-card">
            <h2 class="dash-card-title">Artikel Resep Terbaru Milik Anda</h2>
            <?php if (empty($myArticles)): ?>
              <p class="dash-muted" style="margin:0;">
                Anda belum menulis artikel resep. Menu tambah &amp; kelola resep akan diaktifkan pada Tahap 5.
              </p>
            <?php else: ?>
              <div class="dash-table-wrap">
                <table class="dash-table">
                  <thead>
                    <tr>
                      <th>Judul Resep</th>
                      <th>Daerah</th>
                      <th>Jenis</th>
                      <th>Dibaca</th>
                      <th>Tanggal</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($myArticles as $art): ?>
                      <tr>
                        <td>
                          <a href="../detail-artikel.php?id=<?= (int) $art['id'] ?>" class="table-item-link">
                            <strong><?= e($art['judul']) ?></strong>
                          </a>
                        </td>
                        <td><?= e($art['daerah']) ?></td>
                        <td><?= e($art['kategori']) ?></td>
                        <td><?= (int) $art['views'] ?></td>
                        <td><?= e(format_tanggal_id($art['created_at'])) ?></td>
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
