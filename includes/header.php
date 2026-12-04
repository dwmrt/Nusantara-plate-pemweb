<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Nusantara Plate | Arsip Resep & Kuliner Tradisional Indonesia';
$pageDescription = $pageDescription ?? 'Portal dokumentasi resep autentik, cerita asal-usul, dan galeri kuliner tradisional dari berbagai daerah di Indonesia.';
$activeNav = $activeNav ?? 'beranda';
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
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <a class="skip-link" href="#konten-utama">Langsung ke konten utama</a>

  <header class="site-header">
    <div class="page-container header-inner">
      <a class="brand-mark" href="index.php#beranda">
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
            <a class="nav-link-item<?= $activeNav === 'beranda' ? ' is-active' : '' ?>" href="index.php#beranda"<?= $activeNav === 'beranda' ? ' aria-current="location"' : '' ?>>Beranda</a>
          </li>
          <li>
            <a class="nav-link-item" href="index.php#pilihan">Pilihan</a>
          </li>
          <li>
            <a class="nav-link-item" href="index.php#resep-terbaru">Resep</a>
          </li>
          <li>
            <a class="nav-link-item" href="index.php#galeri-terbaru">Galeri</a>
          </li>
          <li>
            <a class="nav-link-item" href="index.php#tentang-singkat">Tentang</a>
          </li>
          <li>
            <a class="nav-link-item" href="index.php#kontak">Contact Us</a>
          </li>
          <li>
            <a class="nav-link-item nav-link-cta<?= $activeNav === 'register' ? ' is-active' : '' ?>" href="register.php"<?= $activeNav === 'register' ? ' aria-current="page"' : '' ?>>Daftar</a>
          </li>
        </ul>
      </nav>
    </div>
  </header>
