<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin('../login.php', '../');

$dbError = null;
$pdo = get_db_connection($dbError);

$flashSuccess = get_flash('flash_success');
$flashError = get_flash('flash_error');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['form_action'] ?? '') === 'delete_message') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif ($pdo === null) {
        $_SESSION['flash_error'] = 'Pesan belum dapat dihapus karena koneksi database tidak aktif.';
    } else {
        $deleteId = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($deleteId) || $deleteId <= 0) {
            $_SESSION['flash_error'] = 'ID pesan tidak valid.';
        } else {
            try {
                $del = $pdo->prepare('DELETE FROM messages WHERE id = :id');
                $del->execute([':id' => $deleteId]);
                $_SESSION['flash_success'] = 'Pesan masuk berhasil dihapus.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal menghapus pesan dari database.';
            }
        }
    }
    header('Location: messages.php');
    exit;
}

$messagesList = [];
if ($pdo !== null) {
    try {
        $messagesList = $pdo->query(
            'SELECT id, nama, email, pesan, created_at
             FROM messages
             ORDER BY created_at DESC, id DESC'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Daftar pesan masuk belum dapat dimuat dari database.';
    }
}

$basePath = '../';
$pageTitle = 'Pesan Masuk | Dashboard Admin Nusantara Plate';
$pageDescription = 'Daftar pesan Contact Us yang dikirim oleh pengunjung portal Nusantara Plate.';
$activeNav = 'dashboard';
$activeAdminNav = 'messages';
$loadSweetAlert = true;
$loadDataTables = true;
$loadAdminJs = true;

require __DIR__ . '/../includes/header.php';
?>

<main id="konten-utama" class="dashboard-page">
  <section class="content-section">
    <div class="page-container">
      <div class="section-header">
        <div>
          <h1 class="auth-title" data-reveal-words="load">Pesan Masuk Contact Us</h1>
          <p class="section-subtitle">
            Saran, pertanyaan, dan masukan kuliner dari pengunjung melalui formulir Hubungi Kami di halaman Beranda.
          </p>
        </div>
        <div class="register-actions">
          <a href="../index.php#kontak" class="btn-outline-nila">Lihat Form Contact Us</a>
        </div>
      </div>

      <?php require __DIR__ . '/../includes/admin_nav.php'; ?>

      <?php if ($dbError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <?php if ($flashSuccess !== null): ?>
        <div class="alert-banner alert-banner--success" role="status">
          <strong>Berhasil.</strong> <?= e($flashSuccess) ?>
        </div>
      <?php endif; ?>

      <?php if ($flashError !== null): ?>
        <div class="alert-banner alert-banner--error" role="alert"><?= e($flashError) ?></div>
      <?php endif; ?>

      <section class="dash-card" aria-labelledby="heading-messages-table">
        <div class="crud-card-head">
          <h2 id="heading-messages-table" class="dash-card-title" style="margin:0;">
            Kotak Masuk (<?= count($messagesList) ?> pesan)
          </h2>
        </div>

        <div class="dash-table-wrap">
          <table class="dash-table js-admin-datatable" data-order-col="2" data-order-dir="desc">
            <thead>
              <tr>
                <th>Pengirim</th>
                <th>Isi Pesan</th>
                <th>Tanggal Masuk</th>
                <th data-orderable="false">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($messagesList as $msg): ?>
                <tr>
                  <td>
                    <strong><?= e($msg['nama']) ?></strong><br>
                    <a href="mailto:<?= e($msg['email']) ?>" class="table-item-link dash-muted">
                      <?= e($msg['email']) ?>
                    </a>
                  </td>
                  <td class="message-body-cell"><?= nl2br(e($msg['pesan'])) ?></td>
                  <td data-order="<?= e($msg['created_at']) ?>"><?= e(format_tanggal_id($msg['created_at'])) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="mailto:<?= e($msg['email']) ?>?subject=Balasan%20Nusantara%20Plate" class="btn-outline-nila btn-xs">Balas Email</a>
                      <form
                        method="post"
                        action="messages.php"
                        class="inline-delete-form"
                        data-confirm-delete="Hapus pesan dari '<?= e($msg['nama']) ?>'?"
                      >
                        <input type="hidden" name="form_action" value="delete_message">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="delete_id" value="<?= (int) $msg['id'] ?>">
                        <button type="submit" class="btn-danger-outline btn-xs">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
