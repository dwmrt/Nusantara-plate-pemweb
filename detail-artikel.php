<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$articleId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!is_int($articleId) || $articleId <= 0) {
    $articleId = 0;
}

$dbError = null;
$pdo = get_db_connection($dbError);

$article = null;
$relatedArticles = [];
$notFound = false;

if ($pdo !== null && $articleId > 0) {
    try {
        $stmt = $pdo->prepare(
            "SELECT a.*, u.nama AS penulis, u.username AS penulis_username, u.foto AS penulis_foto
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             WHERE a.id = :id AND a.status = 'publish'
             LIMIT 1"
        );
        $stmt->execute([':id' => $articleId]);
        $row = $stmt->fetch();

        if ($row === false) {
            $notFound = true;
        } else {
            $article = $row;

            if (!isset($_SESSION['viewed_articles']) || !is_array($_SESSION['viewed_articles'])) {
                $_SESSION['viewed_articles'] = [];
            }

            if (empty($_SESSION['viewed_articles'][$articleId])) {
                $viewStmt = $pdo->prepare('UPDATE articles SET views = views + 1 WHERE id = :id');
                $viewStmt->execute([':id' => $articleId]);
                $_SESSION['viewed_articles'][$articleId] = true;
                $article['views'] = (int) $article['views'] + 1;
            }

            $relStmt = $pdo->prepare(
                "SELECT a.id, a.judul, a.daerah, a.kategori, a.ringkasan, a.asal_usul, a.waktu_masak, a.porsi, a.views, a.gambar, u.nama AS penulis
                 FROM articles a
                 INNER JOIN users u ON u.id = a.user_id
                 WHERE a.status = 'publish' AND a.id <> :current_id
                 ORDER BY (a.daerah = :daerah) DESC, (a.kategori = :kategori) DESC, a.views DESC, a.created_at DESC
                 LIMIT 3"
            );
            $relStmt->execute([
                ':current_id' => $articleId,
                ':daerah' => (string) $article['daerah'],
                ':kategori' => (string) $article['kategori'],
            ]);
            $relatedArticles = $relStmt->fetchAll();
        }
    } catch (PDOException $e) {
        $dbError = 'Detail artikel resep belum dapat dimuat dari database.';
    }
} elseif ($articleId === 0) {
    $notFound = true;
}

if ($notFound) {
    http_response_code(404);
}

$bahanList = $article !== null ? parse_baris((string) ($article['bahan'] ?? '')) : [];
$langkahList = $article !== null ? parse_baris((string) ($article['langkah'] ?? '')) : [];
$asalUsulParagraphs = $article !== null ? parse_baris((string) ($article['asal_usul'] ?? '')) : [];
$dishImages = [];
if ($article !== null) {
    $primaryImg = resolve_upload_image($article['gambar'] ?? null, 'articles');
    if ($primaryImg !== null) {
        $dishImages[] = $primaryImg;
    }
    if ($pdo !== null) {
        foreach (fetch_article_extra_photos($pdo, (int) $article['id']) as $ep) {
            $epUrl = resolve_upload_image($ep['file_foto'] ?? null, 'articles');
            if ($epUrl !== null && !in_array($epUrl, $dishImages, true)) {
                $dishImages[] = $epUrl;
            }
        }
    }
}
$dishImage = $dishImages[0] ?? null;
$authorAvatar = $article !== null ? resolve_upload_image($article['penulis_foto'] ?? null, 'users') : null;

$pageTitle = $article !== null
    ? ($article['judul'] . ' | Nusantara Plate')
    : 'Artikel Tidak Ditemukan | Nusantara Plate';
$pageDescription = $article !== null
    ? ((string) ($article['ringkasan'] ?: $article['asal_usul']))
    : 'Artikel resep yang dicari tidak tersedia di arsip Nusantara Plate.';
$activeNav = 'artikel';

require __DIR__ . '/includes/header.php';
?>

<main id="konten-utama">
  <?php if ($dbError !== null): ?>
    <section class="content-section">
      <div class="page-container">
        <div class="state-box state-box--error" role="alert">
          <h1 class="state-title">Gagal Memuat Detail Resep</h1>
          <p class="state-desc"><?= e($dbError) ?></p>
          <a href="artikel.php" class="btn-sogan">Kembali ke Daftar Artikel</a>
        </div>
      </div>
    </section>
  <?php elseif ($notFound || $article === null): ?>
    <section class="content-section">
      <div class="page-container">
        <div class="state-box">
          <h1 class="state-title">Artikel Resep Tidak Ditemukan</h1>
          <p class="state-desc">
            Resep yang Anda cari mungkin sudah dihapus, belum dipublikasikan, atau tautan alamatnya tidak sesuai.
          </p>
          <div class="register-actions">
            <a href="artikel.php" class="btn-sogan">Lihat Semua Artikel</a>
            <a href="index.php" class="btn-outline-nila">Kembali ke Beranda</a>
          </div>
        </div>
      </div>
    </section>
  <?php else: ?>
    <article class="recipe-detail-article">
      <header class="page-hero recipe-detail-hero">
        <div class="page-container">
          <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <ol class="breadcrumb-list">
              <li><a href="index.php">Beranda</a></li>
              <li><a href="artikel.php">Artikel Resep</a></li>
              <li aria-current="page"><?= e($article['judul']) ?></li>
            </ol>
          </nav>

          <div class="recipe-detail-head">
            <div class="tag-row">
              <a class="region-badge region-badge--link" href="<?= e(build_query_url('artikel.php', ['daerah' => $article['daerah']])) ?>">
                <?= icon_location() ?><span><?= e($article['daerah']) ?></span>
              </a>
              <a class="category-tag category-tag--link" href="<?= e(build_query_url('artikel.php', ['kategori' => $article['kategori']])) ?>">
                <?= e($article['kategori']) ?>
              </a>
              <span class="category-tag">Tingkat <?= e(label_kesulitan((string) $article['kesulitan'])) ?></span>
            </div>

            <h1 class="recipe-detail-title" data-reveal-words="load"><?= e($article['judul']) ?></h1>

            <?php if (!empty($article['ringkasan'])): ?>
              <p class="recipe-detail-summary"><?= e($article['ringkasan']) ?></p>
            <?php endif; ?>

            <div class="recipe-detail-byline">
              <span>Ditulis oleh <strong><?= e($article['penulis']) ?></strong></span>
              <span>Dipublikasikan <?= e(format_tanggal_id($article['created_at'] ?? null)) ?></span>
              <span class="meta-item"><?= icon_views() ?><span><?= (int) $article['views'] ?> kali dibaca</span></span>
            </div>
          </div>
        </div>
      </header>

      <section class="content-section recipe-detail-body-section">
        <div class="page-container">
          <div class="recipe-detail-media-wrap">
            <?php if (count($dishImages) > 1): ?>
              <div
                id="recipeDetailSlider"
                class="np-slider np-slider--detail"
                data-np-slider
                data-interval="5000"
                role="region"
                aria-roledescription="carousel"
                aria-label="Album foto <?= e($article['judul']) ?>"
              >
                <div class="np-slider-stage">
                  <div class="np-slider-viewport recipe-detail-media-viewport">
                    <div class="np-slider-track">
                      <?php foreach ($dishImages as $imgIdx => $imgUrl): ?>
                        <div
                          class="np-slide"
                          role="group"
                          aria-roledescription="slide"
                          aria-label="Foto <?= $imgIdx + 1 ?> dari <?= count($dishImages) ?>: <?= e($article['judul']) ?>"
                        >
                          <div class="dish-media recipe-detail-media recipe-detail-media--slide">
                            <img
                              src="<?= e($imgUrl) ?>"
                              alt="<?= e($article['judul']) ?> (Foto <?= $imgIdx + 1 ?>)"
                              width="1120"
                              height="640"
                              <?= $imgIdx === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                            >
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>

                  <button type="button" class="np-slider-arrow np-slider-arrow--prev" data-slider-prev aria-label="Foto sebelumnya">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                  </button>
                  <button type="button" class="np-slider-arrow np-slider-arrow--next" data-slider-next aria-label="Foto berikutnya">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                  </button>
                </div>

                <div class="recipe-thumbs-strip" role="tablist" aria-label="Pilih foto hidangan">
                  <?php foreach ($dishImages as $thumbIdx => $imgUrl): ?>
                    <button
                      type="button"
                      class="recipe-thumb-btn<?= $thumbIdx === 0 ? ' is-active' : '' ?>"
                      data-slider-dot="<?= $thumbIdx ?>"
                      aria-label="Tampilkan foto <?= $thumbIdx + 1 ?>"
                      aria-current="<?= $thumbIdx === 0 ? 'true' : 'false' ?>"
                    >
                      <img src="<?= e($imgUrl) ?>" alt="" width="96" height="64" loading="lazy">
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="dish-media recipe-detail-media">
                <?php if ($dishImage !== null): ?>
                  <img
                    src="<?= e($dishImage) ?>"
                    alt="<?= e($article['judul']) ?>"
                    width="1120"
                    height="640"
                    fetchpriority="high"
                  >
                <?php else: ?>
                  <div class="dish-media-placeholder">
                    <span class="placeholder-region"><?= icon_location() ?><span><?= e($article['daerah']) ?></span></span>
                    <div>
                      <p class="placeholder-dish"><?= e($article['judul']) ?></p>
                      <p class="placeholder-note">Foto hidangan belum tersedia di uploads/articles</p>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <dl class="recipe-specs recipe-specs--detail" aria-label="Ringkasan informasi resep">
              <div>
                <dt class="spec-label">Porsi Sajian</dt>
                <dd class="spec-value"><?= (int) $article['porsi'] ?> porsi</dd>
              </div>
              <div>
                <dt class="spec-label">Waktu Memasak</dt>
                <dd class="spec-value"><?= e(format_durasi((int) $article['waktu_masak'])) ?></dd>
              </div>
              <div>
                <dt class="spec-label">Tingkat Kesulitan</dt>
                <dd class="spec-value"><?= e(label_kesulitan((string) $article['kesulitan'])) ?></dd>
              </div>
              <div>
                <dt class="spec-label">Narasumber Resep</dt>
                <dd class="spec-value"><?= e($article['narasumber']) ?></dd>
              </div>
            </dl>
          </div>

          <div class="recipe-detail-layout">
            <div class="recipe-detail-main">
              <section class="recipe-block" aria-labelledby="heading-asal-usul">
                <h2 id="heading-asal-usul" class="recipe-block-title">Cerita Asal-Usul</h2>
                <div class="recipe-origin-prose">
                  <?php foreach ($asalUsulParagraphs as $paragraph): ?>
                    <p><?= e($paragraph) ?></p>
                  <?php endforeach; ?>
                </div>
              </section>

              <section class="recipe-block" aria-labelledby="heading-langkah">
                <h2 id="heading-langkah" class="recipe-block-title">Langkah Memasak</h2>
                <?php if (empty($langkahList)): ?>
                  <p class="dash-muted">Langkah memasak belum dicantumkan.</p>
                <?php else: ?>
                  <ol class="recipe-steps-list">
                    <?php foreach ($langkahList as $stepText): ?>
                      <li><?= e($stepText) ?></li>
                    <?php endforeach; ?>
                  </ol>
                <?php endif; ?>
              </section>
            </div>

            <aside class="recipe-detail-sidebar" aria-label="Bahan dan informasi penulis">
              <section class="dash-card recipe-ingredients-card" aria-labelledby="heading-bahan">
                <div class="recipe-ingredients-head">
                  <h2 id="heading-bahan" class="dash-card-title" style="margin:0;">Daftar Bahan</h2>
                  <span class="dash-muted"><?= count($bahanList) ?> item</span>
                </div>
                <p class="field-hint" style="margin:0 0 0.85rem;">
                  Centang bahan yang sudah disiapkan di meja dapur.
                </p>

                <?php if (empty($bahanList)): ?>
                  <p class="dash-muted" style="margin:0;">Daftar bahan belum dicantumkan.</p>
                <?php else: ?>
                  <ul class="recipe-ingredients-list">
                    <?php foreach ($bahanList as $idx => $bahan): ?>
                      <li>
                        <label class="ingredient-check">
                          <input type="checkbox" class="ingredient-checkbox" id="bahan_<?= $idx ?>">
                          <span class="ingredient-text"><?= e($bahan) ?></span>
                        </label>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </section>

              <section class="dash-card" aria-labelledby="heading-penulis">
                <h2 id="heading-penulis" class="dash-card-title">Catatan Sumber Resep</h2>
                <div class="contributor-card contributor-card--plain">
                  <?php if ($authorAvatar !== null): ?>
                    <img
                      src="<?= e($authorAvatar) ?>"
                      alt="Foto profil <?= e($article['penulis']) ?>"
                      class="contributor-avatar"
                      width="52"
                      height="52"
                      loading="lazy"
                    >
                  <?php else: ?>
                    <div class="contributor-avatar contributor-avatar--initials" aria-hidden="true">
                      <?= e(user_initials((string) $article['penulis'])) ?>
                    </div>
                  <?php endif; ?>
                  <div class="contributor-info">
                    <p class="contributor-name" style="margin:0;"><?= e($article['penulis']) ?></p>
                    <p class="contributor-handle">@<?= e($article['penulis_username']) ?></p>
                  </div>
                </div>

                <dl class="dash-dl" style="margin-top:0.9rem;padding-top:0.9rem;border-top:1px solid var(--border-krem);">
                  <div>
                    <dt>Narasumber Resep</dt>
                    <dd><?= e($article['narasumber']) ?></dd>
                  </div>
                  <div>
                    <dt>Daerah Asal</dt>
                    <dd><?= e($article['daerah']) ?></dd>
                  </div>
                  <div>
                    <dt>Tanggal Dicatat</dt>
                    <dd><?= e(format_tanggal_id($article['created_at'] ?? null)) ?></dd>
                  </div>
                </dl>

                <div class="recipe-sidebar-actions">
                  <a href="<?= e(build_query_url('artikel.php', ['daerah' => $article['daerah']])) ?>" class="btn-outline-nila">
                    Resep Lain dari <?= e($article['daerah']) ?>
                  </a>
                  <a href="artikel.php" class="btn-link-editorial">Kembali ke semua artikel</a>
                </div>
              </section>
            </aside>
          </div>
        </div>
      </section>
    </article>

    <?php if (!empty($relatedArticles)): ?>
      <section class="content-section content-section--warm" data-reveal-section>
        <div class="page-container">
          <div class="section-header">
            <div>
              <h2 class="section-title" data-reveal-words="scroll">Resep Terkait Lainnya</h2>
              <p class="section-subtitle">
                Pilihan resep dari daerah atau kategori hidangan serupa untuk melengkapi catatan dapur Anda.
              </p>
            </div>
            <a href="artikel.php" class="btn-link-editorial">Lihat semua artikel &rarr;</a>
          </div>

          <div class="recipe-grid">
            <?php foreach ($relatedArticles as $rel): ?>
              <?php
              $relHref = 'detail-artikel.php?id=' . (int) $rel['id'];
              $relImg = resolve_upload_image($rel['gambar'] ?? null, 'articles');
              ?>
              <article class="recipe-card" data-motion-card>
                <a href="<?= e($relHref) ?>" class="dish-media-link" aria-label="Baca artikel <?= e($rel['judul']) ?>">
                  <div class="dish-media">
                    <?php if ($relImg !== null): ?>
                      <img
                        src="<?= e($relImg) ?>"
                        alt="<?= e($rel['judul']) ?>"
                        width="480"
                        height="300"
                        loading="lazy"
                      >
                    <?php else: ?>
                      <div class="dish-media-placeholder">
                        <span class="placeholder-region"><?= icon_location() ?><span><?= e($rel['daerah']) ?></span></span>
                        <div>
                          <p class="placeholder-dish"><?= e($rel['judul']) ?></p>
                          <p class="placeholder-note">Foto belum diunggah ke uploads/articles</p>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </a>

                <div class="recipe-card-body">
                  <div class="tag-row">
                    <span class="region-badge"><?= icon_location() ?><span><?= e($rel['daerah']) ?></span></span>
                    <span class="category-tag"><?= e($rel['kategori']) ?></span>
                  </div>
                  <h3 class="card-heading">
                    <a href="<?= e($relHref) ?>" class="card-heading-link"><?= e($rel['judul']) ?></a>
                  </h3>
                  <p class="card-summary"><?= e($rel['ringkasan'] ?: $rel['asal_usul']) ?></p>
                  <div class="meta-line">
                    <span><?= e(format_durasi((int) $rel['waktu_masak'])) ?></span>
                    <span class="meta-item"><?= icon_views() ?><span><?= (int) $rel['views'] ?> dibaca</span></span>
                  </div>
                  <div>
                    <a href="<?= e($relHref) ?>" class="btn-outline-nila">Baca Resep</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
