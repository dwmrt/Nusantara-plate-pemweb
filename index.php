<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$keyword = trim((string) ($_GET['q'] ?? ''));
$selectedDaerah = trim((string) ($_GET['daerah'] ?? ''));
$selectedKategori = trim((string) ($_GET['kategori'] ?? ''));

if ($selectedKategori !== '' && !in_array($selectedKategori, KATEGORI_MAKANAN, true)) {
    $selectedKategori = '';
}

$hasActiveFilter = ($keyword !== '' || $selectedDaerah !== '' || $selectedKategori !== '');

$dbError = null;
$pdo = get_db_connection($dbError);

$contactErrors = [];
$contactOld = [
    'nama' => '',
    'email' => '',
    'pesan' => '',
];
$contactSuccess = null;
$contactSubmitError = null;

if (!empty($_SESSION['contact_success'])) {
    $contactSuccess = (string) $_SESSION['contact_success'];
    unset($_SESSION['contact_success']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['form_action'] ?? '') === 'contact') {
    $contactOld['nama'] = trim((string) ($_POST['nama'] ?? ''));
    $contactOld['email'] = trim((string) ($_POST['email'] ?? ''));
    $contactOld['pesan'] = trim((string) ($_POST['pesan'] ?? ''));

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $contactSubmitError = 'Sesi formulir tidak valid. Silakan kirim ulang pesan Anda.';
    } else {
        if ($contactOld['nama'] === '') {
            $contactErrors['nama'] = 'Nama wajib diisi.';
        } elseif (!preg_match('/^[\p{L}\s]{2,100}$/u', $contactOld['nama'])) {
            $contactErrors['nama'] = 'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).';
        }

        if ($contactOld['email'] === '') {
            $contactErrors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($contactOld['email'], FILTER_VALIDATE_EMAIL) || strlen($contactOld['email']) > 150) {
            $contactErrors['email'] = 'Masukkan alamat email yang valid.';
        }

        if ($contactOld['pesan'] === '') {
            $contactErrors['pesan'] = 'Pesan wajib diisi.';
        } elseif (mb_strlen($contactOld['pesan']) < 10) {
            $contactErrors['pesan'] = 'Pesan minimal terdiri dari 10 karakter.';
        }

        if (empty($contactErrors)) {
            if ($pdo === null) {
                $contactSubmitError = 'Pesan belum dapat dikirim karena koneksi database tidak aktif.';
            } else {
                try {
                    $insertMsg = $pdo->prepare(
                        'INSERT INTO messages (nama, email, pesan) VALUES (:nama, :email, :pesan)'
                    );
                    $insertMsg->execute([
                        ':nama' => $contactOld['nama'],
                        ':email' => $contactOld['email'],
                        ':pesan' => $contactOld['pesan'],
                    ]);
                    $_SESSION['contact_success'] = 'Terima kasih. Pesan Anda sudah tersimpan dan akan dibaca oleh pengelola Nusantara Plate.';
                    header('Location: index.php#kontak');
                    exit;
                } catch (PDOException $e) {
                    $contactSubmitError = 'Terjadi kendala saat menyimpan pesan ke database. Silakan coba lagi.';
                }
            }
        }
    }
}

$featuredArticles = [];
$heroSlides = [];
$latestArticles = [];
$galleryItems = [];
$daerahOptions = DAFTAR_DAERAH;
$archiveCounts = null;

if ($pdo !== null) {
    try {
        $countStmt = $pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM articles WHERE status = 'publish') AS total_resep,
                (SELECT COUNT(*) FROM gallery) AS total_galeri,
                (SELECT COUNT(DISTINCT daerah) FROM articles WHERE status = 'publish') AS total_daerah"
        );
        $archiveCounts = $countStmt->fetch() ?: null;

        $dbDaerahStmt = $pdo->query("SELECT DISTINCT daerah FROM articles WHERE status = 'publish' ORDER BY daerah ASC");
        $dbDaerahList = $dbDaerahStmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($dbDaerahList)) {
            $daerahOptions = array_values(array_unique(array_merge($dbDaerahList, DAFTAR_DAERAH)));
        }

        $heroSlideStmt = $pdo->query(
            "SELECT a.*, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             WHERE a.status = 'publish'
             ORDER BY a.created_at DESC
             LIMIT 5"
        );
        $heroSlides = $heroSlideStmt->fetchAll();

        $featuredStmt = $pdo->query(
            "SELECT a.*, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             WHERE a.status = 'publish'
             ORDER BY a.views DESC, a.created_at DESC
             LIMIT 3"
        );
        $featuredArticles = $featuredStmt->fetchAll();

        $conditions = ["a.status = 'publish'"];
        $params = [];

        if ($keyword !== '') {
            $conditions[] = "(a.judul LIKE :kw_judul OR a.ringkasan LIKE :kw_ringkasan OR a.asal_usul LIKE :kw_asal OR a.bahan LIKE :kw_bahan)";
            $likeTerm = '%' . $keyword . '%';
            $params[':kw_judul'] = $likeTerm;
            $params[':kw_ringkasan'] = $likeTerm;
            $params[':kw_asal'] = $likeTerm;
            $params[':kw_bahan'] = $likeTerm;
        }

        if ($selectedDaerah !== '') {
            $conditions[] = 'a.daerah = :daerah';
            $params[':daerah'] = $selectedDaerah;
        }

        if ($selectedKategori !== '') {
            $conditions[] = 'a.kategori = :kategori';
            $params[':kategori'] = $selectedKategori;
        }

        $limitClause = $hasActiveFilter ? '' : 'LIMIT 6';
        $sqlLatest = sprintf(
            "SELECT a.*, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             WHERE %s
             ORDER BY a.created_at DESC
             %s",
            implode(' AND ', $conditions),
            $limitClause
        );

        $latestStmt = $pdo->prepare($sqlLatest);
        $latestStmt->execute($params);
        $latestArticles = $latestStmt->fetchAll();

        $galleryStmt = $pdo->query(
            "SELECT g.*, u.nama AS penulis
             FROM gallery g
             INNER JOIN users u ON u.id = g.user_id
             ORDER BY g.created_at DESC
             LIMIT 8"
        );
        $galleryItems = $galleryStmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Data tidak dapat dibaca dari database. Pastikan seluruh tabel di database.sql sudah dibuat.';
    }
}

$gallerySliderItems = array_slice($galleryItems, 0, 5);
$renderedPayloads = [];

/**
 * Mencetak payload JSON resep sekali per ID artikel untuk dipakai tombol modal.
 */
function register_recipe_payload(array $article, array &$renderedPayloads): string
{
    $payloadId = 'recipe-data-' . (int) $article['id'];
    if (isset($renderedPayloads[$payloadId])) {
        return $payloadId;
    }

    $renderedPayloads[$payloadId] = [
        'judul' => $article['judul'] ?? '',
        'daerah' => $article['daerah'] ?? '',
        'kategori' => $article['kategori'] ?? '',
        'asalUsul' => $article['asal_usul'] ?? '',
        'bahan' => parse_baris((string) ($article['bahan'] ?? '')),
        'langkah' => parse_baris((string) ($article['langkah'] ?? '')),
        'porsi' => (int) ($article['porsi'] ?? 1),
        'waktu' => format_durasi((int) ($article['waktu_masak'] ?? 0)),
        'kesulitan' => label_kesulitan((string) ($article['kesulitan'] ?? 'sedang')),
        'narasumber' => $article['narasumber'] ?? '-',
        'penulis' => $article['penulis'] ?? '-',
        'views' => (int) ($article['views'] ?? 0),
        'tanggal' => format_tanggal_id($article['created_at'] ?? null),
        'imageUrl' => resolve_upload_image($article['gambar'] ?? null, 'articles'),
    ];

    return $payloadId;
}

$pageTitle = 'Nusantara Plate | Arsip Resep & Kuliner Tradisional Indonesia';
$activeNav = 'beranda';

require __DIR__ . '/includes/header.php';
?>

<main id="konten-utama">
  <section id="beranda" class="hero-section">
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
        <g transform="translate(132 132) rotate(-10 40 34)">
          <path d="M10 64 C24 44, 44 26, 74 10"/>
          <path d="M22 52 C14 32, 34 14, 74 10 C68 42, 46 60, 22 52 Z"/>
          <path d="M36 39 L30 28 M48 30 L45 18 M48 30 L59 31" stroke-width="1.2"/>
        </g>
        <g transform="translate(36 138)">
          <path d="M32 6 V16"/>
          <path d="M26 9 L32 16 L38 9"/>
          <path d="M32 16 C14 21, 9 39, 14 52 C18 62, 27 66, 32 66 C37 66, 46 62, 50 52 C55 39, 50 21, 32 16 Z"/>
          <path d="M32 16 C24 30, 24 50, 32 66" stroke-width="1.2"/>
          <path d="M32 16 C40 30, 40 50, 32 66" stroke-width="1.2"/>
        </g>
      </g>
    </svg>

    <div class="page-container hero-grid">
      <div>
        <h1 class="hero-title" data-reveal-words="load">Arsip Resep dan Cerita Kuliner Tradisional Nusantara</h1>
        <p class="hero-lead">
          Catatan masakan khas daerah dari dapur keluarga di seluruh Indonesia, lengkap dengan takaran bahan, langkah memasak, narasumber, dan kisah asal-usul setiap hidangan.
        </p>

        <div class="search-panel">
          <form id="berandaSearchForm" method="get" action="index.php#resep-terbaru" class="search-form-grid">
            <div class="search-field-keyword">
              <label for="q" class="field-label">Kata kunci resep atau bahan</label>
              <input
                type="search"
                id="q"
                name="q"
                class="field-control"
                value="<?= e($keyword) ?>"
                placeholder="Contoh: rawon, kluwek, santan, rendang"
              >
            </div>

            <div>
              <label for="daerah" class="field-label">Daerah asal</label>
              <select id="daerah" name="daerah" class="field-control">
                <option value="">Semua daerah</option>
                <?php foreach ($daerahOptions as $daerah): ?>
                  <option value="<?= e($daerah) ?>"<?= $selectedDaerah === $daerah ? ' selected' : '' ?>>
                    <?= e($daerah) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="kategori" class="field-label">Jenis makanan</label>
              <select id="kategori" name="kategori" class="field-control">
                <option value="">Semua jenis</option>
                <?php foreach (KATEGORI_MAKANAN as $kat): ?>
                  <option value="<?= e($kat) ?>"<?= $selectedKategori === $kat ? ' selected' : '' ?>>
                    <?= e($kat) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="search-actions">
              <button type="submit" id="berandaSearchBtn" class="btn-sogan">Cari Resep</button>
              <?php if ($hasActiveFilter): ?>
                <a href="index.php#resep-terbaru" class="btn-outline-nila">Reset Filter</a>
              <?php else: ?>
                <a href="#resep-terbaru" class="btn-outline-nila">Lihat Daftar Resep</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>

      <div>
        <?php if (!empty($heroSlides)): ?>
          <div
            id="heroSlider"
            class="np-slider np-slider--hero"
            data-np-slider
            data-interval="4500"
            role="region"
            aria-roledescription="carousel"
            aria-label="Sorotan resep terbaru Nusantara Plate"
          >
            <div class="np-slider-stage">
              <div class="np-slider-viewport">
                <div class="np-slider-track">
                  <?php foreach ($heroSlides as $slideIndex => $slide): ?>
                    <?php
                    $slidePayloadId = register_recipe_payload($slide, $renderedPayloads);
                    $slideImg = resolve_upload_image($slide['gambar'] ?? null, 'articles');
                    ?>
                    <article
                      class="np-slide hero-spotlight"
                      role="group"
                      aria-roledescription="slide"
                      aria-label="<?= ($slideIndex + 1) . ' dari ' . count($heroSlides) . ': ' . e($slide['judul']) ?>"
                    >
                      <div class="dish-media">
                        <?php if ($slideImg !== null): ?>
                          <img
                            src="<?= e($slideImg) ?>"
                            alt="<?= e($slide['judul']) ?>"
                            width="640"
                            height="400"
                            <?= $slideIndex === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                          >
                        <?php else: ?>
                          <div class="dish-media-placeholder">
                            <span class="placeholder-region"><?= icon_location() ?><span><?= e($slide['daerah']) ?></span></span>
                            <div>
                              <p class="placeholder-dish"><?= e($slide['judul']) ?></p>
                              <p class="placeholder-note">Foto belum diunggah ke uploads/articles</p>
                            </div>
                          </div>
                        <?php endif; ?>
                      </div>
                      <div class="hero-spotlight-body">
                        <p class="hero-spotlight-label">Resep Terbaru Pilihan</p>
                        <h2 class="hero-spotlight-title"><?= e($slide['judul']) ?></h2>
                        <p class="hero-spotlight-meta">
                          <span class="meta-item"><?= icon_location() ?><span><?= e($slide['daerah']) ?></span></span>
                          <span><?= e($slide['kategori']) ?></span>
                          <span class="meta-item"><?= icon_views() ?><span><?= (int) $slide['views'] ?> dibaca</span></span>
                        </p>
                        <button
                          type="button"
                          class="btn-sogan"
                          data-recipe-trigger="<?= e($slidePayloadId) ?>"
                        >
                          Baca Resep Lengkap
                        </button>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              </div>

              <?php if (count($heroSlides) > 1): ?>
                <button type="button" class="np-slider-arrow np-slider-arrow--prev" data-slider-prev aria-label="Slide resep sebelumnya">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
                <button type="button" class="np-slider-arrow np-slider-arrow--next" data-slider-next aria-label="Slide resep berikutnya">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                </button>
              <?php endif; ?>
            </div>

            <?php if (count($heroSlides) > 1): ?>
              <div class="np-slider-footer">
                <div class="np-slider-dots" role="tablist" aria-label="Pilih slide resep">
                  <?php foreach ($heroSlides as $dotIndex => $slide): ?>
                    <button
                      type="button"
                      class="np-slider-dot<?= $dotIndex === 0 ? ' is-active' : '' ?>"
                      data-slider-dot="<?= $dotIndex ?>"
                      aria-label="Tampilkan slide <?= $dotIndex + 1 ?>: <?= e($slide['judul']) ?>"
                      aria-current="<?= $dotIndex === 0 ? 'true' : 'false' ?>"
                    ></button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="state-box<?= $dbError !== null ? ' state-box--error' : '' ?>">
            <h2 class="state-title">
              <?= $dbError !== null ? 'Koneksi Database Belum Siap' : 'Belum Ada Resep Pilihan' ?>
            </h2>
            <p class="state-desc">
              <?= e($dbError ?? 'Arsip resep masih kosong. Import database.sql atau tambahkan artikel resep pertama.') ?>
            </p>
            <a href="index.php" class="btn-outline-nila">Muat Ulang Halaman</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($dbError !== null): ?>
    <section class="content-section">
      <div class="page-container">
        <div class="state-box state-box--error" role="alert">
          <h2 class="state-title">Tidak Dapat Memuat Data Kuliner</h2>
          <p class="state-desc"><?= e($dbError) ?></p>
          <a href="index.php" class="btn-sogan">Coba Muat Ulang</a>
        </div>
      </div>
    </section>
  <?php else: ?>
    <section id="pilihan" class="content-section" data-reveal-section>
      <div class="page-container">
        <div class="section-header">
          <div>
            <h2 class="section-title" data-reveal-words="scroll">Makanan Khas Pilihan</h2>
            <p class="section-subtitle">
              Tiga resep daerah dengan jumlah pembaca tertinggi dari arsip Nusantara Plate.
            </p>
          </div>
        </div>

        <?php if (empty($featuredArticles)): ?>
          <div class="state-box">
            <h3 class="state-title">Belum ada hidangan pilihan</h3>
            <p class="state-desc">Data resep dengan status publish belum tersedia di database.</p>
          </div>
        <?php else: ?>
          <?php
          $leadFeatured = $featuredArticles[0];
          $sideFeatured = array_slice($featuredArticles, 1, 2);
          $leadId = register_recipe_payload($leadFeatured, $renderedPayloads);
          $leadImg = resolve_upload_image($leadFeatured['gambar'] ?? null, 'articles');
          ?>
          <div class="featured-layout">
            <article class="featured-lead-card" data-motion-card>
              <div class="dish-media">
                <?php if ($leadImg !== null): ?>
                  <img
                    src="<?= e($leadImg) ?>"
                    alt="<?= e($leadFeatured['judul']) ?>"
                    width="640"
                    height="400"
                    loading="lazy"
                  >
                <?php else: ?>
                  <div class="dish-media-placeholder">
                    <span class="placeholder-region"><?= icon_location() ?><span><?= e($leadFeatured['daerah']) ?></span></span>
                    <div>
                      <p class="placeholder-dish"><?= e($leadFeatured['judul']) ?></p>
                      <p class="placeholder-note">Foto belum diunggah ke uploads/articles</p>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
              <div class="recipe-card-body">
                <div class="tag-row">
                  <span class="region-badge"><?= icon_location() ?><span><?= e($leadFeatured['daerah']) ?></span></span>
                  <span class="category-tag"><?= e($leadFeatured['kategori']) ?></span>
                </div>
                <h3 class="card-heading"><?= e($leadFeatured['judul']) ?></h3>
                <p class="card-summary"><?= e($leadFeatured['ringkasan'] ?: $leadFeatured['asal_usul']) ?></p>
                <div class="meta-line">
                  <span>Waktu: <?= e(format_durasi((int) $leadFeatured['waktu_masak'])) ?></span>
                  <span>Porsi: <?= (int) $leadFeatured['porsi'] ?> orang</span>
                  <span class="meta-item"><?= icon_views() ?><span><?= (int) $leadFeatured['views'] ?> dibaca</span></span>
                </div>
                <div>
                  <button type="button" class="btn-sogan" data-recipe-trigger="<?= e($leadId) ?>">
                    Baca Resep
                  </button>
                </div>
              </div>
            </article>

            <?php if (!empty($sideFeatured)): ?>
              <div class="featured-side-stack">
                <?php foreach ($sideFeatured as $item): ?>
                  <?php $itemId = register_recipe_payload($item, $renderedPayloads); ?>
                  <article class="featured-row-card" data-motion-card>
                    <div>
                      <div class="tag-row">
                        <span class="region-badge"><?= icon_location() ?><span><?= e($item['daerah']) ?></span></span>
                        <span class="category-tag"><?= e($item['kategori']) ?></span>
                      </div>
                      <h3 class="card-heading"><?= e($item['judul']) ?></h3>
                      <p class="card-summary"><?= e($item['ringkasan'] ?: $item['asal_usul']) ?></p>
                    </div>
                    <div>
                      <div class="meta-line">
                        <span>Narasumber: <?= e($item['narasumber']) ?></span>
                        <span class="meta-item"><?= icon_views() ?><span><?= (int) $item['views'] ?> dibaca</span></span>
                      </div>
                      <button type="button" class="btn-outline-nila" data-recipe-trigger="<?= e($itemId) ?>">
                        Baca Resep
                      </button>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section id="resep-terbaru" class="content-section" data-reveal-section>
      <div class="page-container">
        <div class="section-header">
          <div>
            <h2 class="section-title" data-reveal-words="scroll">
              <?= $hasActiveFilter ? 'Hasil Pencarian Resep' : 'Resep Terbaru' ?>
            </h2>
            <p class="section-subtitle">
              <?= $hasActiveFilter
                ? 'Menampilkan resep yang cocok dengan kata kunci atau filter yang dipilih.'
                : 'Enam kiriman resep terbaru dari kontributor Nusantara Plate.' ?>
            </p>
          </div>
        </div>

        <?php if ($hasActiveFilter): ?>
          <div class="filter-status" role="status">
            <span>
              Ditemukan <strong><?= count($latestArticles) ?></strong> resep
              <?php if ($keyword !== ''): ?>
                untuk kata kunci "<?= e($keyword) ?>"
              <?php endif; ?>
              <?php if ($selectedDaerah !== ''): ?>
                dari daerah <?= e($selectedDaerah) ?>
              <?php endif; ?>
              <?php if ($selectedKategori !== ''): ?>
                dalam kategori <?= e($selectedKategori) ?>
              <?php endif; ?>.
            </span>
            <a href="index.php#resep-terbaru" class="btn-link-editorial">Hapus semua filter</a>
          </div>
        <?php endif; ?>

        <?php if (empty($latestArticles)): ?>
          <div class="state-box">
            <h3 class="state-title">
              <?= $hasActiveFilter ? 'Tidak ada resep yang cocok dengan filter' : 'Belum ada artikel resep' ?>
            </h3>
            <p class="state-desc">
              <?= $hasActiveFilter
                ? 'Coba ganti kata kunci atau pilih daerah dan jenis makanan lain.'
                : 'Tambahkan artikel resep dari akun kontributor atau import data contoh di database.sql.' ?>
            </p>
            <?php if ($hasActiveFilter): ?>
              <a href="index.php#resep-terbaru" class="btn-sogan">Reset Filter</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="recipe-grid">
            <?php foreach ($latestArticles as $article): ?>
              <?php
              $payloadId = register_recipe_payload($article, $renderedPayloads);
              $imgPath = resolve_upload_image($article['gambar'] ?? null, 'articles');
              ?>
              <article class="recipe-card" data-motion-card>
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

                <div class="recipe-card-body">
                  <div class="tag-row">
                    <span class="region-badge"><?= icon_location() ?><span><?= e($article['daerah']) ?></span></span>
                    <span class="category-tag"><?= e($article['kategori']) ?></span>
                  </div>
                  <h3 class="card-heading"><?= e($article['judul']) ?></h3>
                  <p class="card-summary"><?= e($article['ringkasan'] ?: $article['asal_usul']) ?></p>
                  <div class="meta-line">
                    <span><?= e(format_durasi((int) $article['waktu_masak'])) ?></span>
                    <span class="meta-item"><?= icon_views() ?><span><?= (int) $article['views'] ?> dibaca</span></span>
                    <span>Oleh <?= e($article['penulis']) ?></span>
                  </div>
                  <div>
                    <button type="button" class="btn-outline-nila" data-recipe-trigger="<?= e($payloadId) ?>">
                      Baca Resep
                    </button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section id="galeri-terbaru" class="content-section content-section--warm" data-reveal-section>
      <div class="page-container">
        <div class="section-header">
          <div>
            <h2 class="section-title" data-reveal-words="scroll">Galeri Kuliner Daerah</h2>
            <p class="section-subtitle">
              Lima foto makanan khas daerah terbaru yang bergeser otomatis. Arahkan kursor ke foto untuk menjeda atau klik untuk melihat rincian lengkap.
            </p>
          </div>
        </div>

        <?php if (empty($gallerySliderItems)): ?>
          <div class="state-box">
            <h3 class="state-title">Galeri masih kosong</h3>
            <p class="state-desc">Belum ada foto makanan khas daerah yang tersimpan di tabel gallery.</p>
          </div>
        <?php else: ?>
          <div
            id="gallerySlider"
            class="np-slider np-slider--gallery"
            data-np-slider
            data-interval="4500"
            role="region"
            aria-roledescription="carousel"
            aria-label="Slider galeri kuliner terbaru"
          >
            <div class="np-slider-stage">
              <div class="np-slider-viewport">
                <div class="np-slider-track">
                  <?php foreach ($gallerySliderItems as $gIndex => $photo): ?>
                    <?php
                    $galleryPayloadId = 'gallery-data-' . (int) $photo['id'];
                    $galleryImg = resolve_upload_image($photo['file_foto'] ?? null, 'gallery');
                    $renderedPayloads[$galleryPayloadId] = [
                        'nama' => $photo['nama_makanan'] ?? '',
                        'daerah' => $photo['daerah'] ?? '',
                        'kategori' => $photo['kategori'] ?? '',
                        'deskripsi' => $photo['deskripsi'] ?: 'Tidak ada deskripsi tambahan.',
                        'penulis' => $photo['penulis'] ?? '-',
                        'tanggal' => format_tanggal_id($photo['created_at'] ?? null),
                        'imageUrl' => $galleryImg,
                    ];
                    ?>
                    <article
                      class="np-slide gallery-slide-card"
                      role="group"
                      aria-roledescription="slide"
                      aria-label="<?= ($gIndex + 1) . ' dari ' . count($gallerySliderItems) . ': ' . e($photo['nama_makanan']) ?>"
                    >
                      <div class="dish-media gallery-slide-media">
                        <?php if ($galleryImg !== null): ?>
                          <img
                            src="<?= e($galleryImg) ?>"
                            alt="<?= e($photo['nama_makanan']) ?>"
                            width="640"
                            height="420"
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
                      <div class="gallery-slide-body">
                        <div class="tag-row">
                          <span class="region-badge"><?= icon_location() ?><span><?= e($photo['daerah']) ?></span></span>
                          <span class="category-tag"><?= e($photo['kategori']) ?></span>
                        </div>
                        <h3 class="gallery-slide-title"><?= e($photo['nama_makanan']) ?></h3>
                        <p class="gallery-slide-desc">
                          <?= e($photo['deskripsi'] ?: 'Dokumentasi kuliner khas daerah oleh kontributor Nusantara Plate.') ?>
                        </p>
                        <p class="meta-line">
                          <span>Kontributor: <?= e($photo['penulis']) ?></span>
                          <span>Diunggah: <?= e(format_tanggal_id($photo['created_at'] ?? null)) ?></span>
                        </p>
                        <div>
                          <button
                            type="button"
                            class="btn-outline-nila"
                            data-gallery-trigger="<?= e($galleryPayloadId) ?>"
                          >
                            Lihat Rincian Foto
                          </button>
                        </div>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              </div>

              <?php if (count($gallerySliderItems) > 1): ?>
                <button type="button" class="np-slider-arrow np-slider-arrow--prev" data-slider-prev aria-label="Foto galeri sebelumnya">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
                <button type="button" class="np-slider-arrow np-slider-arrow--next" data-slider-next aria-label="Foto galeri berikutnya">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                </button>
              <?php endif; ?>
            </div>

            <?php if (count($gallerySliderItems) > 1): ?>
              <div class="np-slider-footer">
                <div class="np-slider-dots" role="tablist" aria-label="Pilih slide galeri">
                  <?php foreach ($gallerySliderItems as $gDotIndex => $photo): ?>
                    <button
                      type="button"
                      class="np-slider-dot<?= $gDotIndex === 0 ? ' is-active' : '' ?>"
                      data-slider-dot="<?= $gDotIndex ?>"
                      aria-label="Tampilkan foto <?= $gDotIndex + 1 ?>: <?= e($photo['nama_makanan']) ?>"
                      aria-current="<?= $gDotIndex === 0 ? 'true' : 'false' ?>"
                    ></button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <section id="tentang-singkat" class="content-section" data-reveal-section>
    <div class="page-container about-grid">
      <div>
        <h2 class="section-title" data-reveal-words="scroll">Tentang Nusantara Plate</h2>
        <p>
          Nusantara Plate dibangun untuk menyimpan resep masakan daerah bersama cerita asal-usul dan narasumbernya dalam satu arsip yang mudah dicari berdasarkan daerah maupun jenis hidangan.
        </p>
        <p>
          Setiap resep mencantumkan daftar bahan per baris, langkah memasak, perkiraan porsi, waktu masak, serta tingkat kesulitan agar mudah dipraktikkan kembali di dapur rumah.
        </p>
      </div>

      <?php if ($archiveCounts !== null): ?>
        <aside class="archive-ledger" aria-label="Ringkasan data arsip saat ini" data-motion-card>
          <h3 class="ledger-title">Catatan Arsip Saat Ini</h3>
          <ul class="ledger-list">
            <li class="ledger-row">
              <span class="ledger-label">Resep terpublikasi</span>
              <span class="ledger-value"><?= (int) $archiveCounts['total_resep'] ?></span>
            </li>
            <li class="ledger-row">
              <span class="ledger-label">Foto galeri kuliner</span>
              <span class="ledger-value"><?= (int) $archiveCounts['total_galeri'] ?></span>
            </li>
            <li class="ledger-row">
              <span class="ledger-label">Daerah terdokumentasi</span>
              <span class="ledger-value"><?= (int) $archiveCounts['total_daerah'] ?></span>
            </li>
          </ul>
        </aside>
      <?php endif; ?>
    </div>
  </section>

  <section id="kontak" class="content-section content-section--warm" data-reveal-section>
    <div class="page-container contact-grid">
      <div>
        <h2 class="section-title" data-reveal-words="scroll">Hubungi Kami</h2>
        <p class="section-subtitle">
          Kirimkan saran pengembangan, koreksi resep daerah, atau pertanyaan seputar Nusantara Plate. Setiap pesan disimpan langsung ke kotak masuk pengelola.
        </p>
        <dl class="contact-info-list">
          <div>
            <dt>Tujuan pesan</dt>
            <dd>Masukan resep tradisional, laporan tautan, atau usulan kategori daerah.</dd>
          </div>
          <div>
            <dt>Penanganan data</dt>
            <dd>Nama, email, dan isi pesan disimpan di tabel pesan untuk ditinjau admin portal.</dd>
          </div>
        </dl>
      </div>

      <div class="contact-card" data-motion-card>
        <?php if ($contactSuccess !== null): ?>
          <div class="alert-banner alert-banner--success" role="status">
            <strong>Pesan terkirim.</strong> <?= e($contactSuccess) ?>
          </div>
        <?php endif; ?>

        <?php if ($contactSubmitError !== null): ?>
          <div class="alert-banner alert-banner--error" role="alert">
            <strong>Gagal mengirim.</strong> <?= e($contactSubmitError) ?>
          </div>
        <?php endif; ?>

        <form id="contactForm" method="post" action="index.php#kontak" class="contact-form" novalidate>
          <input type="hidden" name="form_action" value="contact">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div>
            <label for="contact_nama" class="field-label">Nama lengkap</label>
            <input
              type="text"
              id="contact_nama"
              name="nama"
              class="field-control<?= isset($contactErrors['nama']) ? ' is-invalid' : '' ?>"
              value="<?= e($contactOld['nama']) ?>"
              placeholder="Nama lengkap Anda"
              autocomplete="name"
              required
              aria-describedby="contact_nama_err"
              <?= isset($contactErrors['nama']) ? 'aria-invalid="true"' : '' ?>
            >
            <p id="contact_nama_err" class="field-error" role="alert"><?= e($contactErrors['nama'] ?? '') ?></p>
          </div>

          <div>
            <label for="contact_email" class="field-label">Alamat email</label>
            <input
              type="email"
              id="contact_email"
              name="email"
              class="field-control<?= isset($contactErrors['email']) ? ' is-invalid' : '' ?>"
              value="<?= e($contactOld['email']) ?>"
              placeholder="email@domain.com"
              autocomplete="email"
              required
              aria-describedby="contact_email_err"
              <?= isset($contactErrors['email']) ? 'aria-invalid="true"' : '' ?>
            >
            <p id="contact_email_err" class="field-error" role="alert"><?= e($contactErrors['email'] ?? '') ?></p>
          </div>

          <div>
            <label for="contact_pesan" class="field-label">Pesan</label>
            <textarea
              id="contact_pesan"
              name="pesan"
              rows="4"
              class="field-control field-textarea<?= isset($contactErrors['pesan']) ? ' is-invalid' : '' ?>"
              placeholder="Tulis saran, pertanyaan, atau informasi kuliner daerah..."
              required
              aria-describedby="contact_pesan_err"
              <?= isset($contactErrors['pesan']) ? 'aria-invalid="true"' : '' ?>
            ><?= e($contactOld['pesan']) ?></textarea>
            <p id="contact_pesan_err" class="field-error" role="alert"><?= e($contactErrors['pesan'] ?? '') ?></p>
          </div>

          <div>
            <button type="submit" id="contactSubmitBtn" class="btn-sogan">Kirim Pesan</button>
          </div>
        </form>
      </div>
    </div>
  </section>
</main>

<?php foreach ($renderedPayloads as $id => $payload): ?>
  <script type="application/json" id="<?= e($id) ?>">
    <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
  </script>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
