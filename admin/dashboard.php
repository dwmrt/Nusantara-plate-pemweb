<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin('../login.php', '../');

$adminUser = current_user();
$dbError = null;
$pdo = get_db_connection($dbError);

$stats = [
    'users' => 0,
    'articles' => 0,
    'gallery' => 0,
    'messages' => 0,
];
$recentUsers = [];
$recentArticles = [];

if ($pdo !== null) {
    try {
        $counts = $pdo->query(
            'SELECT
                (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM articles) AS total_articles,
                (SELECT COUNT(*) FROM gallery) AS total_gallery,
                (SELECT COUNT(*) FROM messages) AS total_messages'
        )->fetch();

        if ($counts !== false) {
            $stats['users'] = (int) $counts['total_users'];
            $stats['articles'] = (int) $counts['total_articles'];
            $stats['gallery'] = (int) $counts['total_gallery'];
            $stats['messages'] = (int) $counts['total_messages'];
        }

        $recentUsers = $pdo->query(
            'SELECT id, nama, username, email, role, status, created_at
             FROM users
             ORDER BY created_at DESC
             LIMIT 5'
        )->fetchAll();

        $recentArticles = $pdo->query(
            'SELECT a.id, a.judul, a.daerah, a.kategori, a.views, a.created_at, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC
             LIMIT 5'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Statistik admin belum dapat dimuat dari database.';
    }
}

$basePath = '../';
$pageTitle = 'Dashboard Admin | Nusantara Plate';
$pageDescription = 'Ringkasan data anggota, resep, galeri, dan pesan masuk portal Nusantara Plate.';
$activeNav = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Dashboard Admin</h1>
          <p class="section-subtitle">
            Masuk sebagai <?= e($adminUser['nama'] ?? 'Admin') ?>. Seluruh ringkasan di bawah diambil langsung dari database Nusantara Plate.
          </p>
        </div>
        <div class="register-actions">
          <a href="../index.php" class="btn-outline-nila">Lihat Situs Publik</a>
          <a href="../logout.php" class="btn-sogan">Keluar</a>
        </div>
      </div>

      <?php if ($dbError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <div class="dash-stats-row dash-stats-row--4">
        <div class="dash-stat-box">
          <span class="dash-stat-label">Total Akun</span>
          <strong class="dash-stat-value"><?= $stats['users'] ?></strong>
        </div>
        <div class="dash-stat-box">
          <span class="dash-stat-label">Total Resep</span>
          <strong class="dash-stat-value"><?= $stats['articles'] ?></strong>
        </div>
        <div class="dash-stat-box">
          <span class="dash-stat-label">Total Foto Galeri</span>
          <strong class="dash-stat-value"><?= $stats['gallery'] ?></strong>
        </div>
        <div class="dash-stat-box">
          <span class="dash-stat-label">Pesan Contact Us</span>
          <strong class="dash-stat-value"><?= $stats['messages'] ?></strong>
        </div>
      </div>

      <div class="dash-admin-tables">
        <div class="dash-card">
          <h2 class="dash-card-title">5 Akun Terbaru</h2>
          <?php if (empty($recentUsers)): ?>
            <p class="dash-muted" style="margin:0;">Belum ada data akun.</p>
          <?php else: ?>
            <div class="dash-table-wrap">
              <table class="dash-table">
                <thead>
                  <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentUsers as $u): ?>
                    <tr>
                      <td><strong><?= e($u['nama']) ?></strong><br><span class="dash-muted">@<?= e($u['username']) ?></span></td>
                      <td><?= e($u['email']) ?></td>
                      <td><?= e($u['role']) ?></td>
                      <td><?= e($u['status']) ?></td>
                      <td><?= e(format_tanggal_id($u['created_at'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="dash-card">
          <h2 class="dash-card-title">5 Resep Terbaru</h2>
          <?php if (empty($recentArticles)): ?>
            <p class="dash-muted" style="margin:0;">Belum ada data artikel resep.</p>
          <?php else: ?>
            <div class="dash-table-wrap">
              <table class="dash-table">
                <thead>
                  <tr>
                    <th>Judul</th>
                    <th>Daerah</th>
                    <th>Penulis</th>
                    <th>Dibaca</th>
                    <th>Tanggal</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentArticles as $a): ?>
                    <tr>
                      <td>
                        <a href="../detail-artikel.php?id=<?= (int) $a['id'] ?>" class="table-item-link">
                          <strong><?= e($a['judul']) ?></strong>
                        </a>
                      </td>
                      <td><?= e($a['daerah']) ?></td>
                      <td><?= e($a['penulis']) ?></td>
                      <td><?= (int) $a['views'] ?></td>
                      <td><?= e(format_tanggal_id($a['created_at'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
