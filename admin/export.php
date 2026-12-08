<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin('../login.php', '../');

$type = (string) ($_GET['type'] ?? 'users');
$format = (string) ($_GET['format'] ?? 'excel');

if (!in_array($type, ['users', 'articles'], true)) {
    $type = 'users';
}
if (!in_array($format, ['excel', 'pdf'], true)) {
    $format = 'excel';
}

$dbError = null;
$pdo = get_db_connection($dbError);

if ($pdo === null) {
    http_response_code(503);
    echo 'Koneksi database tidak aktif. Export belum dapat diproses.';
    exit;
}

$title = '';
$headers = [];
$rows = [];
$generatedAt = format_tanggal_id(date('Y-m-d H:i:s')) . ', ' . date('H:i') . ' WIB';

try {
    if ($type === 'users') {
        $title = 'Laporan Data Pengguna Nusantara Plate';
        $headers = ['No', 'Nama Lengkap', 'Username', 'Email', 'Telepon', 'Kota / Domisili', 'Role', 'Status', 'Total Resep', 'Total Galeri', 'Terdaftar'];
        $data = $pdo->query(
            'SELECT
                u.nama, u.username, u.email, u.telp, u.alamat, u.role, u.status, u.created_at,
                (SELECT COUNT(*) FROM articles a WHERE a.user_id = u.id) AS total_resep,
                (SELECT COUNT(*) FROM gallery g WHERE g.user_id = u.id) AS total_galeri
             FROM users u
             ORDER BY u.created_at DESC, u.id DESC'
        )->fetchAll();

        foreach ($data as $idx => $u) {
            $rows[] = [
                (string) ($idx + 1),
                (string) $u['nama'],
                '@' . (string) $u['username'],
                (string) $u['email'],
                (string) $u['telp'],
                (string) $u['alamat'],
                ucfirst((string) $u['role']),
                ucfirst((string) $u['status']),
                (string) ((int) $u['total_resep']),
                (string) ((int) $u['total_galeri']),
                format_tanggal_id($u['created_at']),
            ];
        }
    } else {
        $title = 'Laporan Data Artikel Resep Nusantara Plate';
        $headers = ['No', 'Judul Resep', 'Daerah Asal', 'Jenis Makanan', 'Penulis', 'Narasumber', 'Porsi', 'Waktu Masak', 'Kesulitan', 'Status', 'Dibaca', 'Tanggal'];
        $data = $pdo->query(
            'SELECT a.judul, a.daerah, a.kategori, a.narasumber, a.porsi, a.waktu_masak, a.kesulitan, a.status, a.views, a.created_at, u.nama AS penulis
             FROM articles a
             INNER JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC'
        )->fetchAll();

        foreach ($data as $idx => $a) {
            $rows[] = [
                (string) ($idx + 1),
                (string) $a['judul'],
                (string) $a['daerah'],
                (string) $a['kategori'],
                (string) $a['penulis'],
                (string) $a['narasumber'],
                ((int) $a['porsi']) . ' porsi',
                format_durasi((int) $a['waktu_masak']),
                label_kesulitan((string) $a['kesulitan']),
                ucfirst((string) $a['status']),
                (string) ((int) $a['views']),
                format_tanggal_id($a['created_at']),
            ];
        }
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Gagal membaca data export dari database.';
    exit;
}

if ($format === 'excel') {
    $filename = 'nusantara-plate-' . $type . '-' . date('Ymd-His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo "\xEF\xBB\xBF";
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= e($title) ?></title>
  <style>
    table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }
    th, td { border: 1px solid #C8C2B8; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background-color: #1C2536; color: #FFFFFF; font-weight: bold; }
    .text-cell { mso-number-format: '\@'; }
  </style>
</head>
<body>
  <h2><?= e($title) ?></h2>
  <p>Dicetak pada: <?= e($generatedAt) ?> | Total data: <?= count($rows) ?></p>
  <table>
    <thead>
      <tr>
        <?php foreach ($headers as $h): ?>
          <th><?= e($h) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <?php foreach ($r as $cell): ?>
            <td class="text-cell"><?= e($cell) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
    <?php
    exit;
}

$backHref = $type === 'users' ? 'users.php' : 'articles.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | PDF</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
  <style>
    :root { --ink: #1C2536; --muted: #5C6470; --sogan: #9A492B; --border: #E4E0D8; --bg: #F9F8F6; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink); background: var(--bg); padding: 1.5rem; }
    .report-sheet { max-width: 1080px; margin: 0 auto; background: #FFFFFF; border: 1px solid var(--border); border-radius: 8px; padding: 1.75rem; }
    .report-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border); }
    .report-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn { display: inline-flex; align-items: center; min-height: 40px; padding: 0.45rem 1rem; border-radius: 6px; font-weight: 600; font-size: 0.9rem; text-decoration: none; cursor: pointer; border: 1px solid var(--ink); background: #FFFFFF; color: var(--ink); }
    .btn-primary { background: var(--sogan); border-color: var(--sogan); color: #FFFFFF; }
    .report-title { font-family: 'Fraunces', Georgia, serif; font-size: 1.6rem; margin: 0 0 0.25rem; }
    .report-meta { margin: 0 0 1.25rem; font-size: 0.875rem; color: var(--muted); }
    .report-table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    th, td { border: 1px solid var(--border); padding: 0.55rem 0.65rem; text-align: left; vertical-align: top; }
    th { background: var(--ink); color: #FFFFFF; font-weight: 600; white-space: nowrap; }
    tbody tr:nth-child(even) { background: #FAF9F6; }
    @media print {
      @page { size: A4 landscape; margin: 12mm; }
      body { background: #FFFFFF; padding: 0; }
      .report-sheet { border: none; border-radius: 0; padding: 0; max-width: none; }
      .report-toolbar { display: none; }
      th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
  </style>
</head>
<body>
  <div class="report-sheet">
    <div class="report-toolbar">
      <strong>Pratinjau Laporan PDF</strong>
      <div class="report-actions">
        <button type="button" class="btn btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
        <a href="export.php?type=<?= e($type) ?>&format=excel" class="btn">Unduh Excel (.xls)</a>
        <a href="<?= e($backHref) ?>" class="btn">Kembali</a>
      </div>
    </div>

    <h1 class="report-title"><?= e($title) ?></h1>
    <p class="report-meta">
      Portal Nusantara Plate &middot; Dicetak pada <?= e($generatedAt) ?> &middot; Total <?= count($rows) ?> data
    </p>

    <div class="report-table-wrap">
      <table>
        <thead>
          <tr>
            <?php foreach ($headers as $h): ?>
              <th><?= e($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr>
              <td colspan="<?= count($headers) ?>">Belum ada data untuk diekspor.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <?php foreach ($r as $cell): ?>
                  <td><?= e($cell) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
