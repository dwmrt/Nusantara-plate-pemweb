<?php
declare(strict_types=1);

$activeAdminNav = $activeAdminNav ?? 'dashboard';
$adminNavItems = [
    'dashboard' => ['href' => 'dashboard.php', 'label' => 'Ringkasan'],
    'users' => ['href' => 'users.php', 'label' => 'Kelola User'],
    'articles' => ['href' => 'articles.php', 'label' => 'Kelola Artikel'],
    'gallery' => ['href' => 'gallery.php', 'label' => 'Kelola Galeri'],
    'messages' => ['href' => 'messages.php', 'label' => 'Pesan Masuk'],
];
?>
<nav class="panel-subnav" aria-label="Menu admin">
  <ul class="panel-subnav-list">
    <?php foreach ($adminNavItems as $key => $item): ?>
      <li>
        <a
          href="<?= e($item['href']) ?>"
          class="panel-subnav-link<?= $activeAdminNav === $key ? ' is-active' : '' ?>"
          <?= $activeAdminNav === $key ? 'aria-current="page"' : '' ?>
        >
          <?= e($item['label']) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</nav>
