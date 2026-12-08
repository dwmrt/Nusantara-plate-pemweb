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

$loggedIn = is_logged_in();
$currentUser = current_user();
$currentUserId = (int) ($currentUser['id'] ?? 0);
$currentIsAdmin = is_admin();

$flashSuccess = get_flash('flash_success');
$flashError = get_flash('flash_error');

$commentErrors = [];
$commentOld = [
    'rating' => 5,
    'komentar' => '',
];

// Tangani interaksi Favorit, Suka, Tambah Komentar, dan Hapus Komentar (FR-30, FR-31).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $articleId > 0) {
    $action = (string) ($_POST['form_action'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $flashError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif (!$loggedIn || $currentUserId <= 0) {
        $_SESSION['flash_warning'] = 'Silakan masuk terlebih dahulu untuk menyimpan favorit atau mengirim ulasan.';
        header('Location: login.php');
        exit;
    } elseif ($pdo === null) {
        $flashError = 'Aksi tidak dapat diproses karena koneksi database tidak aktif.';
    } else {
        try {
            $artCheck = $pdo->prepare("SELECT id FROM articles WHERE id = :id AND status = 'publish' LIMIT 1");
            $artCheck->execute([':id' => $articleId]);
            if ($artCheck->fetchColumn() === false) {
                $_SESSION['flash_error'] = 'Artikel resep tidak ditemukan.';
                header('Location: artikel.php');
                exit;
            }

            if ($action === 'toggle_favorite') {
                $favCheck = $pdo->prepare('SELECT id FROM favorites WHERE user_id = :uid AND article_id = :aid LIMIT 1');
                $favCheck->execute([':uid' => $currentUserId, ':aid' => $articleId]);
                $favId = $favCheck->fetchColumn();

                if ($favId !== false) {
                    $delFav = $pdo->prepare('DELETE FROM favorites WHERE id = :id AND user_id = :uid');
                    $delFav->execute([':id' => (int) $favId, ':uid' => $currentUserId]);
                    $_SESSION['flash_success'] = 'Resep dihapus dari daftar favorit Anda.';
                } else {
                    $insFav = $pdo->prepare('INSERT INTO favorites (user_id, article_id) VALUES (:uid, :aid)');
                    $insFav->execute([':uid' => $currentUserId, ':aid' => $articleId]);
                    $_SESSION['flash_success'] = 'Resep disimpan ke daftar favorit Anda.';
                }

                header('Location: detail-artikel.php?id=' . $articleId);
                exit;
            }

            if ($action === 'toggle_like') {
                $likeCheck = $pdo->prepare('SELECT id FROM likes WHERE user_id = :uid AND article_id = :aid LIMIT 1');
                $likeCheck->execute([':uid' => $currentUserId, ':aid' => $articleId]);
                $likeId = $likeCheck->fetchColumn();

                if ($likeId !== false) {
                    $delLike = $pdo->prepare('DELETE FROM likes WHERE id = :id AND user_id = :uid');
                    $delLike->execute([':id' => (int) $likeId, ':uid' => $currentUserId]);
                } else {
                    $insLike = $pdo->prepare('INSERT INTO likes (user_id, article_id) VALUES (:uid, :aid)');
                    $insLike->execute([':uid' => $currentUserId, ':aid' => $articleId]);
                }

                header('Location: detail-artikel.php?id=' . $articleId);
                exit;
            }

            if ($action === 'add_comment') {
                $ratingVal = filter_var($_POST['rating'] ?? 0, FILTER_VALIDATE_INT);
                $komentarVal = trim((string) ($_POST['komentar'] ?? ''));

                $commentOld['rating'] = is_int($ratingVal) ? $ratingVal : 5;
                $commentOld['komentar'] = $komentarVal;

                if (!is_int($ratingVal) || $ratingVal < 1 || $ratingVal > 5) {
                    $commentErrors['rating'] = 'Pilih rating antara 1 sampai 5 bintang.';
                }

                if ($komentarVal === '') {
                    $commentErrors['komentar'] = 'Komentar wajib diisi.';
                } elseif (mb_strlen($komentarVal) < 5) {
                    $commentErrors['komentar'] = 'Komentar minimal terdiri dari 5 karakter.';
                } elseif (mb_strlen($komentarVal) > 1000) {
                    $commentErrors['komentar'] = 'Komentar maksimal 1000 karakter.';
                }

                if (empty($commentErrors)) {
                    $insCom = $pdo->prepare(
                        'INSERT INTO comments (article_id, user_id, rating, komentar)
                         VALUES (:aid, :uid, :rating, :komentar)'
                    );
                    $insCom->execute([
                        ':aid' => $articleId,
                        ':uid' => $currentUserId,
                        ':rating' => $ratingVal,
                        ':komentar' => $komentarVal,
                    ]);

                    $_SESSION['flash_success'] = 'Terima kasih! Komentar dan rating Anda berhasil ditambahkan.';
                    header('Location: detail-artikel.php?id=' . $articleId . '#komentar');
                    exit;
                }
            }

            if ($action === 'delete_comment') {
                $commentId = filter_var($_POST['comment_id'] ?? 0, FILTER_VALIDATE_INT);
                if (is_int($commentId) && $commentId > 0) {
                    if ($currentIsAdmin) {
                        $delCom = $pdo->prepare('DELETE FROM comments WHERE id = :cid AND article_id = :aid');
                        $delCom->execute([':cid' => $commentId, ':aid' => $articleId]);
                    } else {
                        $delCom = $pdo->prepare('DELETE FROM comments WHERE id = :cid AND article_id = :aid AND user_id = :uid');
                        $delCom->execute([':cid' => $commentId, ':aid' => $articleId, ':uid' => $currentUserId]);
                    }

                    if ($delCom->rowCount() > 0) {
                        $_SESSION['flash_success'] = 'Komentar berhasil dihapus.';
                    } else {
                        $_SESSION['flash_error'] = 'Anda tidak memiliki izin menghapus komentar tersebut.';
                    }
                }
                header('Location: detail-artikel.php?id=' . $articleId . '#komentar');
                exit;
            }
        } catch (PDOException $e) {
            $flashError = 'Terjadi kendala saat memproses interaksi Anda. Silakan coba lagi.';
        }
    }
}

$article = null;
$relatedArticles = [];
$commentsList = [];
$ratingStats = ['avg' => 0.0, 'count' => 0];
$favoriteCount = 0;
$likeCount = 0;
$isFavorited = false;
$isLiked = false;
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

            $metaStmt = $pdo->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM favorites WHERE article_id = :aid1) AS fav_count,
                    (SELECT COUNT(*) FROM likes WHERE article_id = :aid2) AS like_count,
                    (SELECT COUNT(*) FROM comments WHERE article_id = :aid3) AS com_count,
                    (SELECT COALESCE(AVG(rating), 0) FROM comments WHERE article_id = :aid4) AS avg_rating'
            );
            $metaStmt->execute([
                ':aid1' => $articleId,
                ':aid2' => $articleId,
                ':aid3' => $articleId,
                ':aid4' => $articleId,
            ]);
            $meta = $metaStmt->fetch();
            if ($meta !== false) {
                $favoriteCount = (int) $meta['fav_count'];
                $likeCount = (int) $meta['like_count'];
                $ratingStats['count'] = (int) $meta['com_count'];
                $ratingStats['avg'] = round((float) $meta['avg_rating'], 1);
            }

            if ($loggedIn && $currentUserId > 0) {
                $uFav = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = :uid AND article_id = :aid LIMIT 1');
                $uFav->execute([':uid' => $currentUserId, ':aid' => $articleId]);
                $isFavorited = $uFav->fetchColumn() !== false;

                $uLike = $pdo->prepare('SELECT 1 FROM likes WHERE user_id = :uid AND article_id = :aid LIMIT 1');
                $uLike->execute([':uid' => $currentUserId, ':aid' => $articleId]);
                $isLiked = $uLike->fetchColumn() !== false;
            }

            $comStmt = $pdo->prepare(
                'SELECT c.id, c.user_id, c.rating, c.komentar, c.created_at, u.nama, u.username, u.foto
                 FROM comments c
                 INNER JOIN users u ON u.id = c.user_id
                 WHERE c.article_id = :aid
                 ORDER BY c.created_at DESC, c.id DESC'
            );
            $comStmt->execute([':aid' => $articleId]);
            $commentsList = $comStmt->fetchAll();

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

$renderStars = static function (float $score, int $size = 16): string {
    $filled = (int) round($score);
    $html = '<span class="star-row" aria-label="Rating ' . number_format($score, 1, ',', '.') . ' dari 5 bintang">';
    for ($i = 1; $i <= 5; $i++) {
        $isOn = $i <= $filled;
        $html .= '<svg class="star-svg' . ($isOn ? ' is-filled' : '') . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . ($isOn ? 'currentColor' : 'none') . '" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
    }
    $html .= '</span>';
    return $html;
};

$pageTitle = $article !== null
    ? ($article['judul'] . ' | Nusantara Plate')
    : 'Artikel Tidak Ditemukan | Nusantara Plate';
$pageDescription = $article !== null
    ? ((string) ($article['ringkasan'] ?: $article['asal_usul']))
    : 'Artikel resep yang dicari tidak tersedia di arsip Nusantara Plate.';
$activeNav = 'artikel';
$loadSweetAlert = $loggedIn;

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
          <nav class="breadcrumb-nav no-print" aria-label="Breadcrumb">
            <ol class="breadcrumb-list">
              <li><a href="index.php">Beranda</a></li>
              <li><a href="artikel.php">Artikel Resep</a></li>
              <li aria-current="page"><?= e($article['judul']) ?></li>
            </ol>
          </nav>

          <?php if ($flashSuccess !== null): ?>
            <div class="alert-banner alert-banner--success no-print" role="status">
              <strong>Berhasil.</strong> <?= e($flashSuccess) ?>
            </div>
          <?php endif; ?>

          <?php if ($flashError !== null): ?>
            <div class="alert-banner alert-banner--error no-print" role="alert"><?= e($flashError) ?></div>
          <?php endif; ?>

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
              <?php if ($ratingStats['count'] > 0): ?>
                <span class="meta-item">
                  <?= $renderStars($ratingStats['avg'], 15) ?>
                  <strong><?= number_format($ratingStats['avg'], 1, ',', '.') ?></strong>
                  <span>(<?= $ratingStats['count'] ?> ulasan)</span>
                </span>
              <?php endif; ?>
            </div>

            <div class="recipe-action-bar no-print">
              <?php if ($loggedIn): ?>
                <form method="post" action="detail-artikel.php?id=<?= (int) $article['id'] ?>" class="inline-delete-form">
                  <input type="hidden" name="form_action" value="toggle_favorite">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <button type="submit" class="<?= $isFavorited ? 'btn-sogan' : 'btn-outline-nila' ?> btn-action-pill">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isFavorited ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span><?= $isFavorited ? 'Tersimpan di Favorit' : 'Simpan Favorit' ?> (<?= $favoriteCount ?>)</span>
                  </button>
                </form>

                <form method="post" action="detail-artikel.php?id=<?= (int) $article['id'] ?>" class="inline-delete-form">
                  <input type="hidden" name="form_action" value="toggle_like">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <button type="submit" class="<?= $isLiked ? 'btn-sogan' : 'btn-outline-nila' ?> btn-action-pill">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isLiked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                    <span><?= $isLiked ? 'Disukai' : 'Suka' ?> (<?= $likeCount ?>)</span>
                  </button>
                </form>
              <?php else: ?>
                <a href="login.php" class="btn-outline-nila btn-action-pill">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                  </svg>
                  <span>Masuk untuk Simpan Favorit (<?= $favoriteCount ?>)</span>
                </a>
              <?php endif; ?>

              <a href="#komentar" class="btn-link-editorial" style="min-height:44px;">
                Lihat Ulasan (<?= $ratingStats['count'] ?>)
              </a>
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

                  <button type="button" class="np-slider-arrow np-slider-arrow--prev no-print" data-slider-prev aria-label="Foto sebelumnya">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                  </button>
                  <button type="button" class="np-slider-arrow np-slider-arrow--next no-print" data-slider-next aria-label="Foto berikutnya">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                  </button>
                </div>

                <div class="recipe-thumbs-strip no-print" role="tablist" aria-label="Pilih foto hidangan">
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
                <dd id="specPorsiValue" class="spec-value"><?= (int) $article['porsi'] ?> porsi</dd>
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

              <section id="komentar" class="recipe-block no-print" aria-labelledby="heading-komentar">
                <div class="crud-card-head" style="margin-bottom:1rem;padding-bottom:0.75rem;border-bottom:1px solid var(--border-krem);">
                  <div>
                    <h2 id="heading-komentar" class="dash-card-title" style="margin:0;">
                      Ulasan dan Rating Pembaca
                    </h2>
                    <p class="dash-muted" style="margin:0.2rem 0 0;">
                      <?php if ($ratingStats['count'] > 0): ?>
                        Rata-rata <strong><?= number_format($ratingStats['avg'], 1, ',', '.') ?> / 5</strong> dari <?= $ratingStats['count'] ?> ulasan.
                      <?php else: ?>
                        Belum ada ulasan untuk resep ini. Jadilah yang pertama memberi penilaian!
                      <?php endif; ?>
                    </p>
                  </div>
                  <?php if ($ratingStats['count'] > 0): ?>
                    <div class="rating-summary-pill">
                      <?= $renderStars($ratingStats['avg'], 18) ?>
                      <strong><?= number_format($ratingStats['avg'], 1, ',', '.') ?></strong>
                    </div>
                  <?php endif; ?>
                </div>

                <?php if ($loggedIn): ?>
                  <form
                    id="commentForm"
                    method="post"
                    action="detail-artikel.php?id=<?= (int) $article['id'] ?>#komentar"
                    class="vertical-form comment-form-box"
                    novalidate
                  >
                    <input type="hidden" name="form_action" value="add_comment">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div>
                      <span class="field-label">Beri rating (1 sampai 5 bintang) <span class="req-mark">*</span></span>
                      <div class="star-picker" role="radiogroup" aria-label="Pilih rating bintang">
                        <?php for ($r = 1; $r <= 5; $r++): ?>
                          <label class="star-picker-label">
                            <input
                              type="radio"
                              name="rating"
                              value="<?= $r ?>"
                              class="sr-only"
                              <?= (int) $commentOld['rating'] === $r ? 'checked' : '' ?>
                            >
                            <span class="star-picker-chip" data-star-value="<?= $r ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                              </svg>
                              <span><?= $r ?></span>
                            </span>
                          </label>
                        <?php endfor; ?>
                      </div>
                      <p class="field-error" role="alert"><?= e($commentErrors['rating'] ?? '') ?></p>
                    </div>

                    <div>
                      <label for="comment_text" class="field-label">Tulis komentar atau pengalaman memasak <span class="req-mark">*</span></label>
                      <textarea
                        id="comment_text"
                        name="komentar"
                        rows="3"
                        maxlength="1000"
                        class="field-control field-textarea field-textarea--sm<?= isset($commentErrors['komentar']) ? ' is-invalid' : '' ?>"
                        placeholder="Bagikan kesan rasa, tips memasak, atau variasi bumbu yang Anda coba..."
                        required
                        aria-describedby="comment_text_err"
                        <?= isset($commentErrors['komentar']) ? 'aria-invalid="true"' : '' ?>
                      ><?= e($commentOld['komentar']) ?></textarea>
                      <p id="comment_text_err" class="field-error" role="alert"><?= e($commentErrors['komentar'] ?? '') ?></p>
                    </div>

                    <div>
                      <button type="submit" id="commentSubmitBtn" class="btn-sogan">Kirim Ulasan</button>
                    </div>
                  </form>
                <?php else: ?>
                  <div class="comment-login-nudge">
                    <p style="margin:0;">Ingin memberi rating bintang atau meninggalkan komentar pada resep ini?</p>
                    <div class="register-actions">
                      <a href="login.php" class="btn-sogan btn-sm">Masuk</a>
                      <a href="register.php" class="btn-outline-nila btn-sm">Daftar Akun</a>
                    </div>
                  </div>
                <?php endif; ?>

                <?php if (!empty($commentsList)): ?>
                  <div class="comments-list">
                    <?php foreach ($commentsList as $com): ?>
                      <?php
                      $comAvatar = resolve_upload_image($com['foto'] ?? null, 'users');
                      $canDeleteCom = $loggedIn && ($currentIsAdmin || (int) $com['user_id'] === $currentUserId);
                      ?>
                      <article class="comment-item">
                        <div class="comment-item-head">
                          <div class="comment-author-wrap">
                            <?php if ($comAvatar !== null): ?>
                              <img src="<?= e($comAvatar) ?>" alt="" class="comment-avatar" width="40" height="40" loading="lazy">
                            <?php else: ?>
                              <span class="comment-avatar comment-avatar--initials" aria-hidden="true">
                                <?= e(user_initials((string) $com['nama'])) ?>
                              </span>
                            <?php endif; ?>
                            <div>
                              <strong class="comment-author-name"><?= e($com['nama']) ?></strong>
                              <span class="dash-muted comment-date">&middot; <?= e(format_tanggal_id($com['created_at'])) ?></span>
                              <div><?= $renderStars((float) $com['rating'], 14) ?></div>
                            </div>
                          </div>

                          <?php if ($canDeleteCom): ?>
                            <form
                              method="post"
                              action="detail-artikel.php?id=<?= (int) $article['id'] ?>#komentar"
                              class="inline-delete-form"
                              data-confirm-delete="Hapus komentar Anda pada resep ini?"
                            >
                              <input type="hidden" name="form_action" value="delete_comment">
                              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                              <input type="hidden" name="comment_id" value="<?= (int) $com['id'] ?>">
                              <button type="submit" class="btn-link-editorial" style="min-height:36px;padding:0;font-size:0.825rem;">Hapus</button>
                            </form>
                          <?php endif; ?>
                        </div>
                        <p class="comment-body"><?= nl2br(e($com['komentar'])) ?></p>
                      </article>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </section>
            </div>

            <aside class="recipe-detail-sidebar" aria-label="Bahan dan informasi penulis">
              <section
                class="dash-card recipe-ingredients-card"
                aria-labelledby="heading-bahan"
                data-portion-scaler
                data-base-portions="<?= max(1, (int) $article['porsi']) ?>"
              >
                <div class="recipe-ingredients-head">
                  <h2 id="heading-bahan" class="dash-card-title" style="margin:0;">Daftar Bahan</h2>
                  <span class="dash-muted"><?= count($bahanList) ?> item</span>
                </div>

                <div class="portion-scaler-bar no-print" aria-label="Pengatur jumlah porsi">
                  <span class="portion-scaler-label">Hitung untuk</span>
                  <div class="portion-stepper">
                    <button type="button" class="portion-btn" data-portion-dec aria-label="Kurangi porsi">&minus;</button>
                    <output id="portionCurrentVal" class="portion-output" aria-live="polite"><?= max(1, (int) $article['porsi']) ?></output>
                    <button type="button" class="portion-btn" data-portion-inc aria-label="Tambah porsi">+</button>
                  </div>
                  <span class="portion-scaler-unit">porsi</span>
                  <button type="button" class="btn-link-editorial portion-reset-btn" data-portion-reset hidden>Reset</button>
                </div>

                <p class="field-hint no-print" style="margin:0 0 0.85rem;">
                  Ubah porsi untuk menghitung ulang takaran otomatis, dan centang bahan yang sudah siap.
                </p>

                <?php if (empty($bahanList)): ?>
                  <p class="dash-muted" style="margin:0;">Daftar bahan belum dicantumkan.</p>
                <?php else: ?>
                  <ul class="recipe-ingredients-list">
                    <?php foreach ($bahanList as $idx => $bahan): ?>
                      <li>
                        <label class="ingredient-check">
                          <input type="checkbox" class="ingredient-checkbox no-print" id="bahan_<?= $idx ?>">
                          <span class="ingredient-text" data-base-text="<?= e($bahan) ?>"><?= e($bahan) ?></span>
                        </label>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </section>

              <section class="dash-card no-print" aria-labelledby="heading-penulis">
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
      <section class="content-section content-section--warm no-print" data-reveal-section>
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
