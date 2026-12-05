<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$dbError = null;
$pdo = get_db_connection($dbError);

$stats = [
    'resep' => 0,
    'galeri' => 0,
    'daerah' => 0,
    'anggota' => 0,
];
$regionDistribution = [];
$contributors = [];
$admins = [];

if ($pdo !== null) {
    try {
        $countRow = $pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM articles WHERE status = 'publish') AS total_resep,
                (SELECT COUNT(*) FROM gallery) AS total_galeri,
                (SELECT COUNT(DISTINCT daerah) FROM articles WHERE status = 'publish') AS total_daerah,
                (SELECT COUNT(*) FROM users WHERE status = 'aktif') AS total_anggota"
        )->fetch();

        if ($countRow !== false) {
            $stats['resep'] = (int) $countRow['total_resep'];
            $stats['galeri'] = (int) $countRow['total_galeri'];
            $stats['daerah'] = (int) $countRow['total_daerah'];
            $stats['anggota'] = (int) $countRow['total_anggota'];
        }

        $regionDistribution = $pdo->query(
            "SELECT daerah, COUNT(*) AS jumlah_resep
             FROM articles
             WHERE status = 'publish'
             GROUP BY daerah
             ORDER BY jumlah_resep DESC, daerah ASC"
        )->fetchAll();

        $admins = $pdo->query(
            "SELECT id, nama, username, alamat, foto, created_at
             FROM users
             WHERE role = 'admin' AND status = 'aktif'
             ORDER BY created_at ASC"
        )->fetchAll();

        $contributors = $pdo->query(
            "SELECT
                u.id,
                u.nama,
                u.username,
                u.foto,
                u.created_at,
                (SELECT COUNT(*) FROM articles a WHERE a.user_id = u.id AND a.status = 'publish') AS total_resep,
                (SELECT COUNT(*) FROM gallery g WHERE g.user_id = u.id) AS total_galeri
             FROM users u
             WHERE u.role = 'user' AND u.status = 'aktif'
             ORDER BY total_resep DESC, total_galeri DESC, u.created_at ASC
             LIMIT 6"
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Sebagian data profil portal belum dapat dimuat dari database.';
    }
}

$pageTitle = 'Tentang Kami | Nusantara Plate';
$pageDescription = 'Profil portal Nusantara Plate, tujuan pelestarian resep warisan keluarga, persebaran kuliner daerah, dan pengelola komunitas.';
$activeNav = 'tentang';

require __DIR__ . '/includes/header.php';
?>

<main id="konten-utama">
  <section class="page-hero">
    <svg class="motif-corner motif-corner--hero" viewBox="0 0 280 240" fill="none" aria-hidden="true">
      <g stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <g transform="translate(154 14) rotate(-18 42 48)">
          <path d="M36 12 C38 4, 48 2, 54 7"/>
          <path d="M29 20 C33 12, 43 12, 48 18"/>
          <path d="M28 21 C19 40, 22 66, 42 84 C48 89, 55 87, 56 80 C50 68, 47 48, 51 24 C50 18, 34 15, 28 21 Z"/>
          <path d="M34 33 C32 46, 35 58, 44 70" stroke-width="1.2"/>
        </g>
        <g transform="translate(26 26)">
          <path d="M12 48 H94 C92 72, 76 84, 53 84 C30 84, 14 72, 12 48 Z"/>
          <ellipse cx="53" cy="48" rx="41" ry="8"/>
          <path d="M58 46 L80 16 C83 11, 90 14, 87 20 L69 47"/>
        </g>
      </g>
    </svg>

    <div class="page-container page-hero-inner">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
          <li><a href="index.php">Beranda</a></li>
          <li aria-current="page">Tentang Kami</li>
        </ol>
      </nav>
      <h1 class="page-hero-title" data-reveal-words="load">Merawat Resep dan Cerita Kuliner Tradisional Indonesia</h1>
      <p class="page-hero-lead">
        Nusantara Plate adalah ruang dokumentasi terbuka bagi siapa saja yang ingin mencatat resep masakan daerah, kisah asal-usul hidangan, narasumber keluarga, dan foto sajian autentik dari berbagai penjuru Indonesia.
      </p>
    </div>
  </section>

  <?php if ($dbError !== null): ?>
    <section class="content-section">
      <div class="page-container">
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      </div>
    </section>
  <?php endif; ?>

  <section class="content-section" data-reveal-section>
    <div class="page-container about-story-grid">
      <div class="editorial-prose">
        <h2 class="section-title" data-reveal-words="scroll">Mengapa Nusantara Plate Dibuat</h2>
        <p>
          Banyak resep tradisional Indonesia hanya hidup di ingatan orang tua atau catatan dapur yang terpisah-pisah. Ketika generasi berganti, takaran rempah, teknik memasak perlahan, hingga cerita di balik nama hidangan sering kali ikut hilang.
        </p>
        <p>
          Nusantara Plate hadir sebagai arsip terstruktur yang memudahkan pengunjung menelusuri masakan berdasarkan daerah asal, jenis hidangan, maupun bahan utama. Setiap artikel resep wajib mencantumkan narasumber agar asal-usul pengetahuan kuliner tetap dihargai.
        </p>
        <div class="about-cta-row">
          <a href="artikel.php" class="btn-sogan">Jelajahi Artikel Resep</a>
          <a href="galeri.php" class="btn-outline-nila">Buka Galeri Kuliner</a>
        </div>
      </div>

      <aside class="auth-rules-card" aria-label="Tujuan utama Nusantara Plate">
        <h3 class="auth-rules-title">Tujuan dan Prinsip Arsip</h3>
        <ol class="auth-rules-list">
          <li>Menyimpan resep daerah lengkap dengan daftar bahan per baris, langkah memasak, porsi, waktu masak, dan tingkat kesulitan.</li>
          <li>Mencatat cerita asal-usul serta narasumber resep seperti ibu, nenek, atau tokoh kuliner setempat.</li>
          <li>Memudahkan pencarian kuliner Nusantara berdasarkan wilayah asal dan lima kategori makanan utama.</li>
          <li>Menjaga keaslian tulisan dan foto kontributor tanpa menyalin langsung dari situs lain.</li>
        </ol>
      </aside>
    </div>
  </section>

  <section class="content-section content-section--warm" data-reveal-section>
    <div class="page-container">
      <div class="section-header">
        <div>
          <h2 class="section-title" data-reveal-words="scroll">Jejak Arsip Nusantara</h2>
          <p class="section-subtitle">
            Ringkasan jumlah catatan kuliner dan persebaran wilayah yang sudah terdokumentasi di database saat ini.
          </p>
        </div>
      </div>

      <div class="dash-stats-row dash-stats-row--4">
        <div class="dash-stat-box">
          <span class="dash-stat-label">Resep Terpublikasi</span>
          <strong class="dash-stat-value"><?= $stats['resep'] ?></strong>
        </div>
        <div class="dash-stat-box">
          <span class="dash-stat-label">Foto Galeri Kuliner</span>
          <strong class="dash-stat-value"><?= $stats['galeri'] ?></strong>
        </div>
        <div class="dash-stat-box">
          <span class="dash-stat-label">Daerah Terdokumentasi</span>
          <strong class="dash-stat-value"><?= $stats['daerah'] ?></strong>
        </div>
        <div class="dash-stat-box">
          <span class="dash-stat-label">Anggota Aktif</span>
          <strong class="dash-stat-value"><?= $stats['anggota'] ?></strong>
        </div>
      </div>

      <?php if (!empty($regionDistribution)): ?>
        <div class="region-map-card">
          <div class="region-map-head">
            <h3 class="dash-card-title" style="margin:0;">Persebaran Resep per Daerah</h3>
            <span class="dash-muted">Pilih daerah untuk melihat daftar resepnya</span>
          </div>
          <ul class="region-dist-grid">
            <?php foreach ($regionDistribution as $reg): ?>
              <li>
                <a class="region-dist-item" href="<?= e(build_query_url('artikel.php', ['daerah' => $reg['daerah']])) ?>">
                  <span class="region-dist-name"><?= icon_location() ?><span><?= e($reg['daerah']) ?></span></span>
                  <span class="region-dist-count"><?= (int) $reg['jumlah_resep'] ?> resep</span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="content-section" data-reveal-section>
    <div class="page-container">
      <div class="section-header">
        <div>
          <h2 class="section-title" data-reveal-words="scroll">Tim Pengelola dan Kontributor</h2>
          <p class="section-subtitle">
            Portal ini dikelola bersama oleh pengelola sistem dan anggota kontributor dari berbagai daerah di Indonesia.
          </p>
        </div>
        <?php if (!is_logged_in()): ?>
          <a href="register.php" class="btn-outline-nila">Bergabung Jadi Kontributor</a>
        <?php endif; ?>
      </div>

      <div class="team-pillars-grid">
        <article class="team-pillar-card" data-motion-card>
          <span class="category-tag">Pengelola Portal</span>
          <h3 class="card-heading">Kurasi dan Moderasi</h3>
          <p class="card-summary">
            Memastikan struktur bahan, langkah memasak, narasumber, dan foto makanan tersaji rapi serta mudah dipraktikkan oleh pembaca.
          </p>
          <?php if (!empty($admins)): ?>
            <p class="meta-line" style="margin-bottom:0;">
              <span>Admin aktif: <strong><?= e($admins[0]['nama']) ?></strong></span>
            </p>
          <?php endif; ?>
        </article>

        <article class="team-pillar-card" data-motion-card>
          <span class="category-tag">Kontributor Resep</span>
          <h3 class="card-heading">Penulis Dapur Daerah</h3>
          <p class="card-summary">
            Anggota terdaftar dapat menulis resep warisan keluarga sendiri, mengunggah foto masakan daerah ke galeri, dan memperbarui catatan kapan saja.
          </p>
          <p class="meta-line" style="margin-bottom:0;">
            <span>Total anggota aktif: <strong><?= $stats['anggota'] ?> orang</strong></span>
          </p>
        </article>

        <article class="team-pillar-card" data-motion-card>
          <span class="category-tag">Akses Terbuka</span>
          <h3 class="card-heading">Terbuka untuk Publik</h3>
          <p class="card-summary">
            Pengunjung dapat membaca seluruh artikel resep, melihat galeri foto resolusi besar, serta menyampaikan masukan langsung lewat formulir Contact Us.
          </p>
          <p class="meta-line" style="margin-bottom:0;">
            <span><a href="index.php#kontak" class="btn-link-editorial" style="min-height:auto;padding:0;">Kirim masukan via Contact Us</a></span>
          </p>
        </article>
      </div>

      <?php if (!empty($contributors)): ?>
        <div class="contributors-block">
          <h3 class="subsection-title">Kontributor Terdaftar</h3>
          <div class="contributors-grid">
            <?php foreach ($contributors as $person): ?>
              <?php $avatarUrl = resolve_upload_image($person['foto'] ?? null, 'users'); ?>
              <article class="contributor-card">
                <?php if ($avatarUrl !== null): ?>
                  <img
                    src="<?= e($avatarUrl) ?>"
                    alt="Foto profil <?= e($person['nama']) ?>"
                    class="contributor-avatar"
                    width="52"
                    height="52"
                    loading="lazy"
                  >
                <?php else: ?>
                  <div class="contributor-avatar contributor-avatar--initials" aria-hidden="true">
                    <?= e(user_initials((string) $person['nama'])) ?>
                  </div>
                <?php endif; ?>
                <div class="contributor-info">
                  <h4 class="contributor-name"><?= e($person['nama']) ?></h4>
                  <p class="contributor-handle">@<?= e($person['username']) ?></p>
                  <p class="contributor-meta">
                    <?= (int) $person['total_resep'] ?> resep &middot; <?= (int) $person['total_galeri'] ?> foto galeri
                  </p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
