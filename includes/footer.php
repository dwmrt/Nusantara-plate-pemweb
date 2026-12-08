  <footer class="site-footer">
    <svg class="motif-corner motif-corner--footer" viewBox="0 0 260 150" fill="none" aria-hidden="true">
      <g stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <g transform="translate(14 48) rotate(5 50 32)">
          <path d="M14 28 C16 50, 34 58, 54 58 C74 58, 88 48, 90 28 Z"/>
          <line x1="10" y1="28" x2="94" y2="28"/>
          <path d="M92 28 L114 20"/>
          <path d="M8 24 C3 24, 3 32, 10 32"/>
          <path d="M40 16 C39 10, 42 7, 41 2" stroke-width="1.2"/>
          <path d="M54 15 C53 9, 56 6, 55 1" stroke-width="1.2"/>
          <path d="M68 17 C67 11, 70 8, 69 3" stroke-width="1.2"/>
        </g>
        <g transform="translate(154 22)">
          <ellipse cx="22" cy="24" rx="11" ry="16" transform="rotate(-30 22 24)"/>
          <line x1="31" y1="36" x2="64" y2="78"/>
          <path d="M58 10 L74 23 L64 36 L48 23 Z"/>
          <line x1="56" y1="30" x2="22" y2="76"/>
        </g>
        <g transform="translate(210 66) rotate(22 22 28)">
          <path d="M22 6 C24 2, 30 2, 32 6"/>
          <path d="M18 12 C12 26, 14 44, 28 56 C32 59, 36 57, 37 52 C32 43, 31 29, 34 15 C33 10, 22 9, 18 12 Z"/>
        </g>
      </g>
    </svg>

    <div class="page-container">
      <div class="footer-intro">
        <p class="footer-brand">Nusantara Plate</p>
        <p class="footer-text">
          Portal dokumentasi kuliner tradisional Nusantara untuk mencatat resep warisan keluarga, cerita asal-usul hidangan, dan foto makanan khas dari berbagai daerah di Indonesia.
        </p>
      </div>

      <div class="footer-bottom">
        <span>Nusantara Plate &copy; <?= date('Y') ?></span>
        <?php
        $footerBasePath = $basePath ?? '';
        $backTopHref = (($activeNav ?? 'beranda') === 'beranda') ? ($footerBasePath . 'index.php#beranda') : '#konten-utama';
        ?>
        <a class="footer-back-top" href="<?= e($backTopHref) ?>">Kembali ke atas <span aria-hidden="true">&uarr;</span></a>
      </div>
    </div>
  </footer>

  <div
    id="detailModalBackdrop"
    class="np-modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="detailModalTitle"
    hidden
  >
    <div class="np-modal-dialog" data-lenis-prevent>
      <div class="np-modal-header">
        <h2 id="detailModalTitle" class="np-modal-title">Detail</h2>
        <button type="button" id="detailModalClose" class="np-modal-close" aria-label="Tutup jendela detail">
          Tutup
        </button>
      </div>
      <div id="detailModalBody" class="np-modal-body"></div>
    </div>
  </div>

  <?php if (!empty($loadSweetAlert) || !empty($loggedIn)): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js" defer></script>
  <?php endif; ?>
  <?php if (!empty($loadChartJs)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
  <?php endif; ?>
  <?php if (!empty($loadDataTables)): ?>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js" defer></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js" defer></script>
  <?php endif; ?>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" defer></script>
  <?php
  $mainJsVer = @filemtime(dirname(__DIR__) . '/assets/js/main.js') ?: '1';
  $animJsVer = @filemtime(dirname(__DIR__) . '/assets/js/animations.js') ?: '1';
  ?>
  <script src="<?= e($footerBasePath) ?>assets/js/main.js?v=<?= e((string) $mainJsVer) ?>" defer></script>
  <?php if (!empty($loadAdminJs)): ?>
    <?php $adminJsVer = @filemtime(dirname(__DIR__) . '/assets/js/admin.js') ?: '1'; ?>
    <script src="<?= e($footerBasePath) ?>assets/js/admin.js?v=<?= e((string) $adminJsVer) ?>" defer></script>
  <?php endif; ?>
  <script type="module" src="<?= e($footerBasePath) ?>assets/js/animations.js?v=<?= e((string) $animJsVer) ?>"></script>
</body>
</html>
