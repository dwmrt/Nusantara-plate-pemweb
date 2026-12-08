<?php
declare(strict_types=1);

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'Nusantara Plate | Arsip Resep & Kuliner Tradisional Indonesia';
$pageDescription = $pageDescription ?? 'Portal dokumentasi resep autentik, cerita asal-usul, dan galeri kuliner tradisional dari berbagai daerah di Indonesia.';
$activeNav = $activeNav ?? 'beranda';

$loggedIn = function_exists('is_logged_in') && is_logged_in();
$isAdminUser = $loggedIn && function_exists('is_admin') && is_admin();
$dashboardHref = $basePath . ($isAdminUser ? 'admin/dashboard.php' : 'user/dashboard.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
  <?php if (!empty($loadDataTables)): ?>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
  <?php endif; ?>
  <?php $cssVer = @filemtime(dirname(__DIR__) . '/assets/css/style.css') ?: '1'; ?>
  <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css?v=<?= e((string) $cssVer) ?>">
</head>
<body>
  <a class="skip-link" href="#konten-utama">Langsung ke konten utama</a>

  <header class="site-header">
    <div class="page-container header-inner">
      <a class="brand-mark" href="<?= e($basePath) ?>index.php#beranda">
        <span class="brand-title">Nusantara Plate</span>
      </a>

      <button
        type="button"
        id="navToggle"
        class="nav-toggle"
        aria-expanded="false"
        aria-controls="primaryNav"
      >
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
          <path d="M2 4.5H16M2 9H16M2 13.5H16" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
        </svg>
        <span>Menu</span>
      </button>

      <nav id="primaryNav" class="primary-nav" aria-label="Navigasi utama">
        <ul class="nav-list">
          <li>
            <a class="nav-link-item<?= $activeNav === 'beranda' ? ' is-active' : '' ?>" href="<?= e($basePath) ?>index.php#beranda"<?= $activeNav === 'beranda' ? ' aria-current="location"' : '' ?>>Beranda</a>
          </li>
          <li>
            <a class="nav-link-item<?= $activeNav === 'tentang' ? ' is-active' : '' ?>" href="<?= e($basePath) ?>tentang.php"<?= $activeNav === 'tentang' ? ' aria-current="page"' : '' ?>>Tentang</a>
          </li>
          <li>
            <a class="nav-link-item<?= $activeNav === 'artikel' ? ' is-active' : '' ?>" href="<?= e($basePath) ?>artikel.php"<?= $activeNav === 'artikel' ? ' aria-current="page"' : '' ?>>Artikel</a>
          </li>
          <li>
            <a class="nav-link-item<?= $activeNav === 'galeri' ? ' is-active' : '' ?>" href="<?= e($basePath) ?>galeri.php"<?= $activeNav === 'galeri' ? ' aria-current="page"' : '' ?>>Galeri</a>
          </li>
          <li>
            <a class="nav-link-item" href="<?= e($basePath) ?>index.php#kontak">Kontak</a>
          </li>

          <?php if ($loggedIn): ?>
            <li>
              <a class="nav-link-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>" href="<?= e($dashboardHref) ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>>
                <?= $isAdminUser ? 'Dashboard Admin' : 'Dashboard' ?>
              </a>
            </li>
            <li>
              <a class="nav-link-item nav-link-cta" href="<?= e($basePath) ?>logout.php" data-confirm-logout="Yakin ingin keluar dari akun Nusantara Plate?">Keluar</a>
            </li>
          <?php else: ?>
            <li>
              <a class="nav-link-item<?= $activeNav === 'login' ? ' is-active' : '' ?>" href="<?= e($basePath) ?>login.php"<?= $activeNav === 'login' ? ' aria-current="page"' : '' ?>>Masuk</a>
            </li>
            <li>
              <a class="nav-link-item nav-link-cta<?= $activeNav === 'register' ? ' is-active' : '' ?>" href="<?= e($basePath) ?>register.php"<?= $activeNav === 'register' ? ' aria-current="page"' : '' ?>>Daftar</a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>
