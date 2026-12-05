<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$keyword = trim((string) ($_GET['q'] ?? ''));
$selectedDaerah = trim((string) ($_GET['daerah'] ?? ''));
$selectedKategori = trim((string) ($_GET['kategori'] ?? ''));
$selectedSort = trim((string) ($_GET['urut'] ?? 'terbaru'));
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));

if ($selectedKategori !== '' && !in_array($selectedKategori, KATEGORI_MAKANAN, true)) {
    $selectedKategori = '';
}

$allowedSorts = ['terbaru', 'populer', 'tercepat'];
if (!in_array($selectedSort, $allowedSorts, true)) {
    $selectedSort = 'terbaru';
}

$orderBySql = match ($selectedSort) {
    'populer' => 'a.views DESC, a.created_at DESC',
    'tercepat' => 'a.waktu_masak ASC, a.created_at DESC',
    default => 'a.created_at DESC, a.id DESC',
};

$hasActiveFilter = ($keyword !== '' || $selectedDaerah !== '' || $selectedKategori !== '' || $selectedSort !== 'terbaru');
$perPage = 6;

$dbError = null;
$pdo = get_db_connection($dbError);

$daerahOptions = DAFTAR_DAERAH;
$articles = [];
$totalItems = 0;
$totalPages = 1;
$currentPage = $requestedPage;

if ($pdo !== null) {
    try {
        $dbDaerahList = $pdo->query("SELECT DISTINCT daerah FROM articles WHERE status = 'publish' ORDER BY daerah ASC")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($dbDaerahList)) {
            $daerahOptions = array_values(array_unique(array_merge($dbDaerahList, DAFTAR_DAERAH)));
        }

        $conditions = ["a.status = 'publish'"];
        $params = [];

        if ($keyword !== '') {
            $conditions[] = '(a.judul LIKE :kw_judul OR a.ringkasan LIKE :kw_ringkasan OR a.asal_usul LIKE :kw_asal OR a.bahan LIKE :kw_bahan OR a.narasumber LIKE :kw_narasumber)';
            $likeTerm = '%' . $keyword . '%';
            $params[':kw_judul'] = $likeTerm;
            $params[':kw_ringkasan'] = $likeTerm;
            $params[':kw_asal'] = $likeTerm;
            $params[':kw_bahan'] = $likeTerm;
            $params[':kw_narasumber'] = $likeTerm;
        }

        if ($selectedDaerah !== '') {
            $conditions[] = 'a.daerah = :daerah';
            $params[':daerah'] = $selectedDaerah;
        }

        if ($selectedKategori !== '') {
            $conditions[] = 'a.kategori = :kategori';
            $params[':kategori'] = $selectedKategori;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $conditions);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM articles a {$whereSql}");
        $countStmt->execute($params);
        $totalItems = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $listStmt = $pdo->prepare(
            "SELECT a.*, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             {$whereSql}
             ORDER BY {$orderBySql}
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $val) {
            $listStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();

        $articles = $listStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar artikel resep belum dapat dimuat dari database. Pastikan tabel articles sudah tersedia.';
    }
}

$filterQueryParams = [
    'q' => $keyword,
    'daerah' => $selectedDaerah,
    'kategori' => $selectedKategori,
    'urut' => $selectedSort !== 'terbaru' ? $selectedSort : '',
];

$showingFrom = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$showingTo = $totalItems > 0 ? min($totalItems, $currentPage * $perPage) : 0;

$pageTitle = 'Artikel Resep Tradisional | Nusantara Plate';
$pageDescription = 'Kumpulan artikel resep autentik dan cerita asal-usul kuliner Nusantara lengkap dengan pencarian, filter daerah, dan jenis makanan.';
$activeNav = 'artikel';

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
          <li aria-current="page">Artikel Resep</li>
        </ol>
      </nav>
      <h1 class="page-hero-title" data-reveal-words="load">Arsip Artikel dan Resep Nusantara</h1>
      <p class="page-hero-lead">
        Telusuri resep tradisional beserta cerita asal-usul, daftar bahan, langkah memasak, dan narasumber dari berbagai daerah di Indonesia.
      </p>
    </div>
  </section>

  <section class="content-section">
    <div class="page-container">
      <div class="catalog-filter-panel">
        <form method="get" action="artikel.php" class="catalog-filter-grid catalog-filter-grid--articles" aria-label="Pencarian dan filter artikel resep">
          <div>
            <label for="art_q" class="field-label">Kata kunci resep atau bahan</label>
            <input
              type="search"
              id="art_q"
              name="q"
              class="field-control"
              value="<?= e($keyword) ?>"
              placeholder="Contoh: kluwek, santan, rendang, coto"
            >
          </div>

          <div>
            <label for="art_daerah" class="field-label">Daerah asal</label>
            <select id="art_daerah" name="daerah" class="field-control">
              <option value="">Semua daerah</option>
              <?php foreach ($daerahOptions as $daerah): ?>
                <option value="<?= e($daerah) ?>"<?= $selectedDaerah === $daerah ? ' selected' : '' ?>>
                  <?= e($daerah) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="art_kategori" class="field-label">Jenis makanan</label>
            <select id="art_kategori" name="kategori" class="field-control">
              <option value="">Semua jenis</option>
              <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                <option value="<?= e($kat) ?>"<?= $selectedKategori === $kat ? ' selected' : '' ?>>
                  <?= e($kat) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="art_urut" class="field-label">Urutkan</label>
            <select id="art_urut" name="urut" class="field-control">
              <option value="terbaru"<?= $selectedSort === 'terbaru' ? ' selected' : '' ?>>Terbaru</option>
              <option value="populer"<?= $selectedSort === 'populer' ? ' selected' : '' ?>>Paling Banyak Dibaca</option>
              <option value="tercepat"<?= $selectedSort === 'tercepat' ? ' selected' : '' ?>>Waktu Masak Tercepat</option>
            </select>
          </div>

          <div class="catalog-filter-actions">
            <button type="submit" class="btn-sogan">Cari Resep</button>
            <?php if ($hasActiveFilter): ?>
              <a href="artikel.php" class="btn-outline-nila">Reset</a>
            <?php endif; ?>
          </div>
        </form>

        <div class="category-quick-bar" role="navigation" aria-label="Filter cepat jenis makanan">
          <a
            href="<?= e(build_query_url('artikel.php', ['q' => $keyword, 'daerah' => $selectedDaerah, 'urut' => $selectedSort !== 'terbaru' ? $selectedSort : ''])) ?>"
            class="category-quick-link<?= $selectedKategori === '' ? ' is-active' : '' ?>"
            <?= $selectedKategori === '' ? 'aria-current="true"' : '' ?>
          >
            Semua Jenis
          </a>
          <?php foreach (KATEGORI_MAKANAN as $kat): ?>
            <a
              href="<?= e(build_query_url('artikel.php', ['q' => $keyword, 'daerah' => $selectedDaerah, 'kategori' => $kat, 'urut' => $selectedSort !== 'terbaru' ? $selectedSort : ''])) ?>"
              class="category-quick-link<?= $selectedKategori === $kat ? ' is-active' : '' ?>"
              <?= $selectedKategori === $kat ? 'aria-current="true"' : '' ?>
            >
              <?= e($kat) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($dbError !== null): ?>
        <div class="state-box state-box--error" role="alert">
          <h2 class="state-title">Artikel Tidak Dapat Dimuat</h2>
          <p class="state-desc"><?= e($dbError) ?></p>
          <a href="artikel.php" class="btn-sogan">Coba Muat Ulang</a>
        </div>
      <?php else: ?>
        <div class="filter-status" role="status">
          <span>
            <?php if ($totalItems > 0): ?>
              Menampilkan <strong><?= $showingFrom ?></strong> sampai <strong><?= $showingTo ?></strong> dari <strong><?= $totalItems ?></strong> artikel resep
            <?php else: ?>
              Ditemukan <strong>0</strong> artikel resep
            <?php endif; ?>
            <?php if ($keyword !== ''): ?>
              untuk "<?= e($keyword) ?>"
            <?php endif; ?>
            <?php if ($selectedDaerah !== ''): ?>
              dari <?= e($selectedDaerah) ?>
            <?php endif; ?>
            <?php if ($selectedKategori !== ''): ?>
              dalam kategori <?= e($selectedKategori) ?>
            <?php endif; ?>.
          </span>
          <?php if ($hasActiveFilter): ?>
            <a href="artikel.php" class="btn-link-editorial">Hapus semua filter</a>
          <?php else: ?>
            <span class="dash-muted">Halaman <?= $currentPage ?> dari <?= $totalPages ?></span>
          <?php endif; ?>
        </div>

        <?php if (empty($articles)): ?>
          <div class="state-box">
            <h2 class="state-title">
              <?= $hasActiveFilter ? 'Tidak ada resep yang cocok dengan pencarian' : 'Belum ada artikel resep' ?>
            </h2>
            <p class="state-desc">
              <?= $hasActiveFilter
                ? 'Coba kata kunci lain atau ubah pilihan daerah dan jenis makanan.'
                : 'Artikel resep dengan status publish belum tersedia di database.' ?>
            </p>
            <?php if ($hasActiveFilter): ?>
              <a href="artikel.php" class="btn-sogan">Reset Filter</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="recipe-grid">
            <?php foreach ($articles as $article): ?>
              <?php
              $detailHref = 'detail-artikel.php?id=' . (int) $article['id'];
              $imgPath = resolve_upload_image($article['gambar'] ?? null, 'articles');
              ?>
              <article class="recipe-card" data-motion-card>
                <a href="<?= e($detailHref) ?>" class="dish-media-link" aria-label="Baca artikel <?= e($article['judul']) ?>">
                  <div class="dish-media">
                    <?php if ($imgPath !== null): ?>
                      <img
                        src="<?= e($imgPath) ?>"
                        alt="<?= e($article['judul']) ?>"
                        width="480"
                        height="300"
                        loading="lazy"
                      >
                    <?php else: ?>
                      <div class="dish-media-placeholder">
                        <span class="placeholder-region"><?= icon_location() ?><span><?= e($article['daerah']) ?></span></span>
                        <div>
                          <p class="placeholder-dish"><?= e($article['judul']) ?></p>
                          <p class="placeholder-note">Foto belum diunggah ke uploads/articles</p>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </a>

                <div class="recipe-card-body">
                  <div class="tag-row">
                    <span class="region-badge"><?= icon_location() ?><span><?= e($article['daerah']) ?></span></span>
                    <span class="category-tag"><?= e($article['kategori']) ?></span>
                    <span class="category-tag"><?= e(label_kesulitan((string) $article['kesulitan'])) ?></span>
                  </div>

                  <h2 class="card-heading">
                    <a href="<?= e($detailHref) ?>" class="card-heading-link"><?= e($article['judul']) ?></a>
                  </h2>

                  <p class="card-summary"><?= e($article['ringkasan'] ?: $article['asal_usul']) ?></p>

                  <div class="meta-line">
                    <span><?= e(format_durasi((int) $article['waktu_masak'])) ?></span>
                    <span><?= (int) $article['porsi'] ?> porsi</span>
                    <span class="meta-item"><?= icon_views() ?><span><?= (int) $article['views'] ?> dibaca</span></span>
                  </div>

                  <div class="card-footer-row">
                    <span class="dash-muted">Oleh <?= e($article['penulis']) ?></span>
                    <a href="<?= e($detailHref) ?>" class="btn-outline-nila">Baca Resep</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <?php if ($totalPages > 1): ?>
            <nav class="pagination-nav" aria-label="Navigasi halaman artikel">
              <ul class="pagination-list">
                <li>
                  <?php if ($currentPage > 1): ?>
                    <a
                      class="pagination-link"
                      href="<?= e(build_query_url('artikel.php', array_merge($filterQueryParams, ['page' => $currentPage - 1]))) ?>"
                    >
                      &larr; Sebelumnya
                    </a>
                  <?php else: ?>
                    <span class="pagination-link is-disabled" aria-disabled="true">&larr; Sebelumnya</span>
                  <?php endif; ?>
                </li>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                  <li>
                    <?php if ($p === $currentPage): ?>
                      <span class="pagination-link is-current" aria-current="page"><?= $p ?></span>
                    <?php else: ?>
                      <a
                        class="pagination-link"
                        href="<?= e(build_query_url('artikel.php', array_merge($filterQueryParams, ['page' => $p]))) ?>"
                      >
                        <?= $p ?>
                      </a>
                    <?php endif; ?>
                  </li>
                <?php endfor; ?>

                <li>
                  <?php if ($currentPage < $totalPages): ?>
                    <a
                      class="pagination-link"
                      href="<?= e(build_query_url('artikel.php', array_merge($filterQueryParams, ['page' => $currentPage + 1]))) ?>"
                    >
                      Berikutnya &rarr;
                    </a>
                  <?php else: ?>
                    <span class="pagination-link is-disabled" aria-disabled="true">Berikutnya &rarr;</span>
                  <?php endif; ?>
                </li>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
