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
$chartUsersByMonth = ['labels' => [], 'values' => []];
$chartArticlesByRegion = ['labels' => [], 'values' => []];
$chartArticlesByCategory = ['labels' => [], 'values' => []];

$bulanSingkat = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
];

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

        $monthlyRows = $pdo->query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM users
             GROUP BY ym
             ORDER BY ym ASC"
        )->fetchAll();

        foreach ($monthlyRows as $row) {
            $ym = (string) ($row['ym'] ?? '');
            if (preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
                $label = ($bulanSingkat[$m[2]] ?? $m[2]) . ' ' . $m[1];
            } else {
                $label = $ym;
            }
            $chartUsersByMonth['labels'][] = $label;
            $chartUsersByMonth['values'][] = (int) $row['total'];
        }

        $regionRows = $pdo->query(
            'SELECT daerah, COUNT(*) AS total
             FROM articles
             GROUP BY daerah
             ORDER BY total DESC, daerah ASC'
        )->fetchAll();

        foreach ($regionRows as $row) {
            $chartArticlesByRegion['labels'][] = (string) $row['daerah'];
            $chartArticlesByRegion['values'][] = (int) $row['total'];
        }

        $catRows = $pdo->query(
            'SELECT kategori, COUNT(*) AS total
             FROM articles
             GROUP BY kategori
             ORDER BY total DESC, kategori ASC'
        )->fetchAll();

        foreach ($catRows as $row) {
            $chartArticlesByCategory['labels'][] = (string) $row['kategori'];
            $chartArticlesByCategory['values'][] = (int) $row['total'];
        }

        $recentUsers = $pdo->query(
            'SELECT id, nama, username, email, role, status, created_at
             FROM users
             ORDER BY created_at DESC, id DESC
             LIMIT 5'
        )->fetchAll();

        $recentArticles = $pdo->query(
            'SELECT a.id, a.judul, a.daerah, a.kategori, a.status, a.views, a.created_at, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 5'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Statistik dan grafik admin belum dapat dimuat dari database.';
    }
}

$chartsPayload = [
    'usersByMonth' => $chartUsersByMonth,
    'articlesByRegion' => $chartArticlesByRegion,
    'articlesByCategory' => $chartArticlesByCategory,
];

$basePath = '../';
$pageTitle = 'Dashboard Admin | Nusantara Plate';
$pageDescription = 'Laporan statistik, grafik pendaftar, sebaran resep daerah, dan ringkasan data portal Nusantara Plate.';
$activeNav = 'dashboard';
$activeAdminNav = 'dashboard';
$loadChartJs = true;
$loadAdminJs = true;

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Dashboard Admin</h1>
          <p class="section-subtitle">
            Masuk sebagai <?= e($adminUser['nama'] ?? 'Admin') ?>. Seluruh statistik, grafik, dan tabel di bawah bersumber langsung dari database Nusantara Plate.
          </p>
        </div>
        <div class="register-actions">
          <a href="../index.php" class="btn-outline-nila">Lihat Situs Publik</a>
          <a href="articles.php?tambah=1#form-admin-article" class="btn-sogan">Tambah Artikel</a>
        </div>
      </div>

      <?php require __DIR__ . '/../includes/admin_nav.php'; ?>

      <?php if ($dbError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <div class="dash-stats-row dash-stats-row--4">
        <a href="users.php" class="dash-stat-box dash-stat-box--link">
          <span class="dash-stat-label">Total Akun</span>
          <strong class="dash-stat-value"><?= $stats['users'] ?></strong>
          <span class="dash-stat-cta">Kelola user &rarr;</span>
        </a>
        <a href="articles.php" class="dash-stat-box dash-stat-box--link">
          <span class="dash-stat-label">Total Resep</span>
          <strong class="dash-stat-value"><?= $stats['articles'] ?></strong>
          <span class="dash-stat-cta">Kelola artikel &rarr;</span>
        </a>
        <a href="gallery.php" class="dash-stat-box dash-stat-box--link">
          <span class="dash-stat-label">Total Foto Galeri</span>
          <strong class="dash-stat-value"><?= $stats['gallery'] ?></strong>
          <span class="dash-stat-cta">Kelola galeri &rarr;</span>
        </a>
        <a href="messages.php" class="dash-stat-box dash-stat-box--link">
          <span class="dash-stat-label">Pesan Contact Us</span>
          <strong class="dash-stat-value"><?= $stats['messages'] ?></strong>
          <span class="dash-stat-cta">Baca pesan &rarr;</span>
        </a>
      </div>

      <section class="dash-card export-strip" aria-label="Export laporan data">
        <div>
          <h2 class="dash-card-title" style="margin:0 0 0.2rem;font-size:1.05rem;">Export Laporan Data</h2>
          <p class="dash-muted" style="margin:0;">Unduh rekap data pengguna dan artikel resep dalam format Excel (.xls) atau laporan siap cetak PDF.</p>
        </div>
        <div class="export-strip-actions">
          <a href="export.php?type=users&format=excel" class="btn-outline-nila btn-sm">User (Excel)</a>
          <a href="export.php?type=users&format=pdf" class="btn-outline-nila btn-sm" target="_blank" rel="noopener">User (PDF)</a>
          <a href="export.php?type=articles&format=excel" class="btn-outline-nila btn-sm">Artikel (Excel)</a>
          <a href="export.php?type=articles&format=pdf" class="btn-outline-nila btn-sm" target="_blank" rel="noopener">Artikel (PDF)</a>
        </div>
      </section>

      <div class="admin-charts-grid" aria-label="Grafik laporan portal">
        <section class="dash-card chart-card" aria-labelledby="chart-users-title">
          <h2 id="chart-users-title" class="dash-card-title">Pendaftar Akun per Bulan</h2>
          <p class="dash-muted chart-card-sub">Tren pertumbuhan akun terdaftar berdasarkan tanggal pendaftaran.</p>
          <div class="chart-canvas-wrap">
            <canvas id="chartUsersMonth" aria-label="Grafik batang pendaftar akun per bulan" role="img"></canvas>
          </div>
        </section>

        <section class="dash-card chart-card" aria-labelledby="chart-category-title">
          <h2 id="chart-category-title" class="dash-card-title">Artikel per Jenis Makanan</h2>
          <p class="dash-muted chart-card-sub">Komposisi resep pada lima kategori kuliner Nusantara.</p>
          <div class="chart-canvas-wrap">
            <canvas id="chartArticlesCategory" aria-label="Grafik donat artikel per jenis makanan" role="img"></canvas>
          </div>
        </section>

        <section class="dash-card chart-card chart-card--wide" aria-labelledby="chart-region-title">
          <h2 id="chart-region-title" class="dash-card-title">Persebaran Resep per Daerah</h2>
          <p class="dash-muted chart-card-sub">Jumlah artikel resep yang terdokumentasi dari masing-masing wilayah asal.</p>
          <div class="chart-canvas-wrap chart-canvas-wrap--tall">
            <canvas id="chartArticlesRegion" aria-label="Grafik batang horizontal resep per daerah" role="img"></canvas>
          </div>
        </section>
      </div>

      <div class="dash-admin-tables">
        <section class="dash-card" aria-labelledby="heading-recent-users">
          <div class="crud-card-head">
            <h2 id="heading-recent-users" class="dash-card-title" style="margin:0;">5 Akun Terbaru</h2>
            <a href="users.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Kelola semua &rarr;</a>
          </div>
          <?php if (empty($recentUsers)): ?>
            <p class="dash-muted" style="margin:0;">Belum ada data akun.</p>
          <?php else: ?>
            <div class="dash-table-wrap">
              <table class="dash-table">
                <thead>
                  <tr>
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentUsers as $u): ?>
                    <tr>
                      <td>
                        <a href="users.php?edit=<?= (int) $u['id'] ?>#form-admin-user" class="table-item-link">
                          <strong><?= e($u['nama']) ?></strong>
                        </a>
                        <br>
                        <span class="dash-muted">@<?= e($u['username']) ?> &middot; <?= e($u['email']) ?></span>
                      </td>
                      <td><span class="status-pill status-pill--role"><?= e($u['role']) ?></span></td>
                      <td>
                        <span class="status-pill <?= ($u['status'] === 'aktif') ? 'status-pill--aktif' : 'status-pill--nonaktif' ?>">
                          <?= e($u['status']) ?>
                        </span>
                      </td>
                      <td><?= e(format_tanggal_id($u['created_at'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section class="dash-card" aria-labelledby="heading-recent-articles">
          <div class="crud-card-head">
            <h2 id="heading-recent-articles" class="dash-card-title" style="margin:0;">5 Resep Terbaru</h2>
            <a href="articles.php" class="btn-link-editorial" style="min-height:auto;padding:0;">Kelola semua &rarr;</a>
          </div>
          <?php if (empty($recentArticles)): ?>
            <p class="dash-muted" style="margin:0;">Belum ada data artikel resep.</p>
          <?php else: ?>
            <div class="dash-table-wrap">
              <table class="dash-table">
                <thead>
                  <tr>
                    <th>Judul</th>
                    <th>Daerah</th>
                    <th>Status</th>
                    <th>Dibaca</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentArticles as $a): ?>
                    <tr>
                      <td>
                        <a href="../detail-artikel.php?id=<?= (int) $a['id'] ?>" class="table-item-link">
                          <strong><?= e($a['judul']) ?></strong>
                        </a>
                        <br>
                        <span class="dash-muted">Oleh <?= e($a['penulis']) ?> &middot; <?= e(format_tanggal_id($a['created_at'])) ?></span>
                      </td>
                      <td><?= e($a['daerah']) ?></td>
                      <td>
                        <span class="status-pill <?= ($a['status'] === 'publish') ? 'status-pill--aktif' : 'status-pill--pending' ?>">
                          <?= e($a['status']) ?>
                        </span>
                      </td>
                      <td><?= (int) $a['views'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </section>
</main>

<script type="application/json" id="adminChartsData">
  <?= json_encode($chartsPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
