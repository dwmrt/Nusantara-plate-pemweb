<?php
declare(strict_types=1);

$activeUserNav = $activeUserNav ?? 'dashboard';
$userNavItems = [
    'dashboard' => ['href' => 'dashboard.php', 'label' => 'Ringkasan'],
    'resep' => ['href' => 'resep.php', 'label' => 'Resep Saya'],
    'galeri' => ['href' => 'galeri.php', 'label' => 'Galeri Saya'],
    'favorit' => ['href' => 'favorit.php', 'label' => 'Resep Favorit'],
    'profil' => ['href' => 'profil.php', 'label' => 'Edit Profil'],
];
?>
<nav class="panel-subnav" aria-label="Menu anggota">
  <ul class="panel-subnav-list">
    <?php foreach ($userNavItems as $key => $item): ?>
      <li>
        <a
          href="<?= e($item['href']) ?>"
          class="panel-subnav-link<?= $activeUserNav === $key ? ' is-active' : '' ?>"
          <?= $activeUserNav === $key ? 'aria-current="page"' : '' ?>
        >
          <?= e($item['label']) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</nav>
