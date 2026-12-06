<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$keyword = trim((string) ($_GET['q'] ?? ''));
$selectedDaerah = trim((string) ($_GET['daerah'] ?? ''));
$selectedKategori = trim((string) ($_GET['kategori'] ?? ''));
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));

if ($selectedKategori !== '' && !in_array($selectedKategori, KATEGORI_MAKANAN, true)) {
    $selectedKategori = '';
}

$hasActiveFilter = ($keyword !== '' || $selectedDaerah !== '' || $selectedKategori !== '');
$perPage = 9;

$dbError = null;
$pdo = get_db_connection($dbError);

$daerahOptions = DAFTAR_DAERAH;
$galleryItems = [];
$totalItems = 0;
$totalPages = 1;
$currentPage = $requestedPage;
$renderedPayloads = [];

if ($pdo !== null) {
    try {
        $dbDaerahList = $pdo->query('SELECT DISTINCT daerah FROM gallery ORDER BY daerah ASC')->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($dbDaerahList)) {
            $daerahOptions = array_values(array_unique(array_merge($dbDaerahList, DAFTAR_DAERAH)));
        }

        $conditions = [];
        $params = [];

        if ($keyword !== '') {
            $conditions[] = '(g.nama_makanan LIKE :kw_nama OR g.deskripsi LIKE :kw_desc OR g.daerah LIKE :kw_daerah)';
            $likeTerm = '%' . $keyword . '%';
            $params[':kw_nama'] = $likeTerm;
            $params[':kw_desc'] = $likeTerm;
            $params[':kw_daerah'] = $likeTerm;
        }

        if ($selectedDaerah !== '') {
            $conditions[] = 'g.daerah = :daerah';
            $params[':daerah'] = $selectedDaerah;
        }

        if ($selectedKategori !== '') {
            $conditions[] = 'g.kategori = :kategori';
            $params[':kategori'] = $selectedKategori;
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM gallery g {$whereSql}");
        $countStmt->execute($params);
        $totalItems = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $listStmt = $pdo->prepare(
            "SELECT g.*, u.nama AS penulis
             FROM gallery g
             INNER JOIN users u ON u.id = g.user_id
             {$whereSql}
             ORDER BY g.created_at DESC, g.id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $val) {
            $listStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();

        $galleryItems = $listStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Data galeri belum dapat dimuat dari database. Pastikan tabel gallery sudah tersedia.';
    }
}

$filterQueryParams = [
    'q' => $keyword,
    'daerah' => $selectedDaerah,
    'kategori' => $selectedKategori,
];

$showingFrom = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$showingTo = $totalItems > 0 ? min($totalItems, $currentPage * $perPage) : 0;

$pageTitle = 'Galeri Kuliner Daerah | Nusantara Plate';
$pageDescription = 'Kumpulan foto makanan khas daerah di Indonesia dengan filter daerah, jenis makanan, dan tampilan foto besar.';
$activeNav = 'galeri';

require __DIR__ . '/includes/header.php';
?>

<main id="konten-utama">
  <section class="page-hero">
    <svg class="motif-corner motif-corner--hero" viewBox="0 0 280 240" fill="none" aria-hidden="true">
      <g stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <g transform="translate(132 24) rotate(-10 40 34)">
          <path d="M10 64 C24 44, 44 26, 74 10"/>
          <path d="M22 52 C14 32, 34 14, 74 10 C68 42, 46 60, 22 52 Z"/>
          <path d="M36 39 L30 28 M48 30 L45 18 M48 30 L59 31" stroke-width="1.2"/>
        </g>
        <g transform="translate(36 86)">
          <path d="M32 6 V16"/>
          <path d="M26 9 L32 16 L38 9"/>
          <path d="M32 16 C14 21, 9 39, 14 52 C18 62, 27 66, 32 66 C37 66, 46 62, 50 52 C55 39, 50 21, 32 16 Z"/>
          <path d="M32 16 C24 30, 24 50, 32 66" stroke-width="1.2"/>
          <path d="M32 16 C40 30, 40 50, 32 66" stroke-width="1.2"/>
        </g>
      </g>
    </svg>

    <div class="page-container page-hero-inner">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
          <li><a href="index.php">Beranda</a></li>
          <li aria-current="page">Galeri Kuliner</li>
        </ol>
      </nav>
      <h1 class="page-hero-title" data-reveal-words="load">Galeri Kuliner Nusantara</h1>
      <p class="page-hero-lead">
        Dokumentasi visual makanan khas dari berbagai daerah di Indonesia. Klik foto mana saja untuk membuka tampilan besar beserta deskripsi dan nama kontributornya.
      </p>
    </div>
  </section>

  <section class="content-section">
    <div class="page-container">
      <div class="catalog-filter-panel">
        <form method="get" action="galeri.php" class="catalog-filter-grid" aria-label="Filter galeri kuliner">
          <div>
            <label for="galeri_q" class="field-label">Cari nama makanan</label>
            <input
              type="search"
              id="galeri_q"
              name="q"
              class="field-control"
              value="<?= e($keyword) ?>"
              placeholder="Contoh: rawon, gudeg, pempek"
            >
          </div>

          <div>
            <label for="galeri_daerah" class="field-label">Daerah asal</label>
            <select id="galeri_daerah" name="daerah" class="field-control">
              <option value="">Semua daerah</option>
              <?php foreach ($daerahOptions as $daerah): ?>
                <option value="<?= e($daerah) ?>"<?= $selectedDaerah === $daerah ? ' selected' : '' ?>>
                  <?= e($daerah) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="galeri_kategori" class="field-label">Jenis makanan</label>
            <select id="galeri_kategori" name="kategori" class="field-control">
              <option value="">Semua jenis</option>
              <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                <option value="<?= e($kat) ?>"<?= $selectedKategori === $kat ? ' selected' : '' ?>>
                  <?= e($kat) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="catalog-filter-actions">
            <button type="submit" class="btn-sogan">Terapkan Filter</button>
            <?php if ($hasActiveFilter): ?>
              <a href="galeri.php" class="btn-outline-nila">Reset</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <?php if ($dbError !== null): ?>
        <div class="state-box state-box--error" role="alert">
          <h2 class="state-title">Galeri Tidak Dapat Dimuat</h2>
          <p class="state-desc"><?= e($dbError) ?></p>
          <a href="galeri.php" class="btn-sogan">Coba Muat Ulang</a>
        </div>
      <?php else: ?>
        <div class="filter-status" role="status">
          <span>
            <?php if ($totalItems > 0): ?>
              Menampilkan <strong><?= $showingFrom ?></strong> sampai <strong><?= $showingTo ?></strong> dari <strong><?= $totalItems ?></strong> foto
            <?php else: ?>
              Ditemukan <strong>0</strong> foto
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
            <a href="galeri.php" class="btn-link-editorial">Hapus semua filter</a>
          <?php else: ?>
            <span class="dash-muted">Halaman <?= $currentPage ?> dari <?= $totalPages ?> (maksimal <?= $perPage ?> foto/halaman)</span>
          <?php endif; ?>
        </div>

        <?php if (empty($galleryItems)): ?>
          <div class="state-box">
            <h2 class="state-title">
              <?= $hasActiveFilter ? 'Tidak ada foto yang cocok dengan filter' : 'Galeri kuliner masih kosong' ?>
            </h2>
            <p class="state-desc">
              <?= $hasActiveFilter
                ? 'Coba ubah kata kunci atau pilih daerah dan jenis makanan lain.'
                : 'Belum ada foto makanan khas daerah yang tersimpan di database.' ?>
            </p>
            <?php if ($hasActiveFilter): ?>
              <a href="galeri.php" class="btn-sogan">Reset Filter</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="gallery-grid gallery-grid--catalog">
            <?php foreach ($galleryItems as $photo): ?>
              <?php
              $payloadId = 'gallery-data-' . (int) $photo['id'];
              $allGalleryImgs = resolve_gallery_all_images($pdo, $photo);
              $imgPath = $allGalleryImgs[0] ?? null;
              $photoCount = count($allGalleryImgs);
              $renderedPayloads[$payloadId] = [
                  'nama' => $photo['nama_makanan'] ?? '',
                  'daerah' => $photo['daerah'] ?? '',
                  'kategori' => $photo['kategori'] ?? '',
                  'deskripsi' => $photo['deskripsi'] ?: 'Tidak ada deskripsi tambahan.',
                  'penulis' => $photo['penulis'] ?? '-',
                  'tanggal' => format_tanggal_id($photo['created_at'] ?? null),
                  'imageUrl' => $imgPath,
                  'images' => $allGalleryImgs,
              ];
              ?>
              <article class="gallery-card" data-motion-card>
                <button
                  type="button"
                  class="gallery-media-trigger"
                  data-gallery-trigger="<?= e($payloadId) ?>"
                  aria-label="Buka tampilan besar foto <?= e($photo['nama_makanan']) ?>"
                >
                  <div class="dish-media dish-media--square">
                    <?php if ($imgPath !== null): ?>
                      <img
                        src="<?= e($imgPath) ?>"
                        alt="<?= e($photo['nama_makanan']) ?>"
                        width="480"
                        height="360"
                        loading="lazy"
                      >
                    <?php else: ?>
                      <div class="dish-media-placeholder">
                        <span class="placeholder-region"><?= icon_location() ?><span><?= e($photo['daerah']) ?></span></span>
                        <div>
                          <p class="placeholder-dish"><?= e($photo['nama_makanan']) ?></p>
                          <p class="placeholder-note">Foto belum diunggah ke uploads/gallery</p>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                  <?php if ($photoCount > 1): ?>
                    <span class="gallery-zoom-hint" aria-hidden="true"><?= $photoCount ?> Foto</span>
                  <?php endif; ?>
                </button>

                <div class="gallery-card-body">
                  <div class="tag-row" style="margin-bottom:0.2rem;">
                    <span class="region-badge"><?= icon_location() ?><span><?= e($photo['daerah']) ?></span></span>
                    <span class="category-tag"><?= e($photo['kategori']) ?></span>
                  </div>
                  <h2 class="gallery-card-title"><?= e($photo['nama_makanan']) ?></h2>
                  <p class="gallery-card-desc">
                    <?= e($photo['deskripsi'] ?: 'Dokumentasi makanan khas daerah oleh kontributor Nusantara Plate.') ?>
                  </p>
                  <p class="gallery-card-meta">
                    Oleh <?= e($photo['penulis']) ?> &middot; <?= e(format_tanggal_id($photo['created_at'] ?? null)) ?>
                  </p>
                  <div style="margin-top:auto;padding-top:0.4rem;">
                    <button
                      type="button"
                      class="btn-outline-nila"
                      data-gallery-trigger="<?= e($payloadId) ?>"
                    >
                      Lihat Foto Besar
                    </button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <?php if ($totalPages > 1): ?>
            <nav class="pagination-nav" aria-label="Navigasi halaman galeri">
              <ul class="pagination-list">
                <li>
                  <?php if ($currentPage > 1): ?>
                    <a
                      class="pagination-link"
                      href="<?= e(build_query_url('galeri.php', array_merge($filterQueryParams, ['page' => $currentPage - 1]))) ?>"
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
                        href="<?= e(build_query_url('galeri.php', array_merge($filterQueryParams, ['page' => $p]))) ?>"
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
                      href="<?= e(build_query_url('galeri.php', array_merge($filterQueryParams, ['page' => $currentPage + 1]))) ?>"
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

<?php foreach ($renderedPayloads as $id => $payload): ?>
  <script type="application/json" id="<?= e($id) ?>">
    <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
  </script>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
