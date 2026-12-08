<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

const KATEGORI_MAKANAN = [
    'Makanan Utama',
    'Lauk dan Sayur',
    'Jajanan dan Kue',
    'Minuman Tradisional',
    'Sambal dan Bumbu',
];

const DAFTAR_DAERAH = [
    'Jawa Timur',
    'Jawa Tengah',
    'DI Yogyakarta',
    'Jawa Barat',
    'Sumatera Barat',
    'Sumatera Selatan',
    'Sulawesi Selatan',
    'Bali',
    'Maluku dan Papua',
    'Lainnya',
];

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon_location(): string
{
    return '<svg class="meta-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.25"/></svg>';
}

function icon_views(): string
{
    return '<svg class="meta-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/></svg>';
}

function user_initials(string $name): string
{
    $initials = '';
    foreach (preg_split('/\s+/', trim($name)) ?: [] as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }

    return $initials !== '' ? $initials : 'NP';
}

/**
 * Menyusun URL dengan query string yang mengabaikan parameter kosong.
 *
 * @param array<string, string|int|null> $params
 */
function build_query_url(string $path, array $params): string
{
    $filtered = [];
    foreach ($params as $key => $value) {
        if ($value === null) {
            continue;
        }
        $str = trim((string) $value);
        if ($str !== '') {
            $filtered[$key] = $str;
        }
    }

    if (empty($filtered)) {
        return $path;
    }

    return $path . '?' . http_build_query($filtered);
}

function format_tanggal_id(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $hari = date('j', $timestamp);
    $namaBulan = $bulan[(int) date('n', $timestamp)] ?? '';
    $tahun = date('Y', $timestamp);

    return sprintf('%s %s %s', $hari, $namaBulan, $tahun);
}

function format_durasi(int $menit): string
{
    if ($menit < 60) {
        return $menit . ' menit';
    }

    $jam = intdiv($menit, 60);
    $sisa = $menit % 60;

    return $sisa > 0 ? sprintf('%d jam %d menit', $jam, $sisa) : sprintf('%d jam', $jam);
}

function label_kesulitan(string $kesulitan): string
{
    return match ($kesulitan) {
        'mudah' => 'Mudah',
        'sulit' => 'Sulit',
        default => 'Sedang',
    };
}

/**
 * Memecah teks bahan atau langkah (satu item per baris) menjadi array bersih.
 *
 * @return list<string>
 */
function parse_baris(string $text): array
{
    $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
    $result = [];

    foreach ($lines as $line) {
        $clean = trim($line);
        if ($clean !== '') {
            $result[] = $clean;
        }
    }

    return $result;
}

/**
 * Mengembalikan URL relatif gambar yang sudah ada di folder uploads, atau null jika belum tersedia.
 */
function resolve_upload_image(?string $filename, string $subdir): ?string
{
    if (empty($filename)) {
        return null;
    }

    $safeName = basename($filename);
    $relativePath = 'uploads/' . trim($subdir, '/') . '/' . $safeName;
    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if (is_file($absolutePath)) {
        return $relativePath;
    }

    return null;
}

/**
 * Validasi dan simpan file foto JPG/PNG maksimal 2 MB dengan pemeriksaan MIME asli.
 *
 * @return array{ok: bool, filename?: string, error?: string}
 */
function handle_image_upload(array $file, string $subdir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File foto gagal diunggah.'];
    }

    $maxBytes = 2 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format foto harus JPG atau PNG asli.'];
    }

    $targetDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . trim($subdir, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Folder penyimpanan foto tidak dapat dibuat.'];
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $targetDir . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'filename' => $newName];
}

/**
 * Menghapus file foto lama di folder uploads/{subdir} secara aman.
 */
function delete_upload_file(?string $filename, string $subdir): void
{
    if (empty($filename)) {
        return;
    }

    $safeName = basename($filename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return;
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . trim($subdir, '/') . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

/**
 * Menormalkan $_FILES['field'] (tunggal maupun multiple) menjadi daftar file yang benar-benar dipilih.
 *
 * @return list<array{name: string, type: string, tmp_name: string, error: int, size: int}>
 */
function normalize_uploaded_files(?array $fileInput): array
{
    if ($fileInput === null || !isset($fileInput['error'])) {
        return [];
    }

    if (!is_array($fileInput['error'])) {
        if ((int) $fileInput['error'] === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        return [[
            'name' => (string) ($fileInput['name'] ?? ''),
            'type' => (string) ($fileInput['type'] ?? ''),
            'tmp_name' => (string) ($fileInput['tmp_name'] ?? ''),
            'error' => (int) $fileInput['error'],
            'size' => (int) ($fileInput['size'] ?? 0),
        ]];
    }

    $normalized = [];
    $count = count($fileInput['error']);
    for ($i = 0; $i < $count; $i++) {
        $err = (int) ($fileInput['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $normalized[] = [
            'name' => (string) ($fileInput['name'][$i] ?? ''),
            'type' => (string) ($fileInput['type'][$i] ?? ''),
            'tmp_name' => (string) ($fileInput['tmp_name'][$i] ?? ''),
            'error' => $err,
            'size' => (int) ($fileInput['size'][$i] ?? 0),
        ];
    }

    return $normalized;
}

/**
 * Validasi dan simpan beberapa foto JPG/PNG (maksimal $maxCount file, masing-masing maks 2 MB).
 * Jika ada satu file yang tidak valid, seluruh unggahan dibatalkan agar tidak menyisakan file yatim.
 *
 * @param list<array{name: string, type: string, tmp_name: string, error: int, size: int}> $files
 * @return array{ok: bool, filenames?: list<string>, error?: string}
 */
function handle_multi_image_upload(array $files, string $subdir, int $maxCount = 5): array
{
    if (empty($files)) {
        return ['ok' => true, 'filenames' => []];
    }

    if (count($files) > $maxCount) {
        return ['ok' => false, 'error' => 'Maksimal ' . $maxCount . ' foto dapat diunggah sekaligus.'];
    }

    $maxBytes = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $validated = [];

    foreach ($files as $idx => $file) {
        $label = $file['name'] !== '' ? '"' . $file['name'] . '"' : 'Foto #' . ($idx + 1);

        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File ' . $label . ' gagal diunggah.'];
        }

        if ((int) ($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'error' => 'Ukuran file ' . $label . ' melebihi batas maksimal 2 MB.'];
        }

        $mime = $finfo->file((string) $file['tmp_name']);
        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'error' => 'Format file ' . $label . ' harus JPG atau PNG asli.'];
        }

        $validated[] = [
            'tmp_name' => (string) $file['tmp_name'],
            'ext' => $allowed[$mime],
        ];
    }

    $targetDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . trim($subdir, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Folder penyimpanan foto tidak dapat dibuat.'];
    }

    $saved = [];
    foreach ($validated as $item) {
        $newName = bin2hex(random_bytes(16)) . '.' . $item['ext'];
        $destination = $targetDir . DIRECTORY_SEPARATOR . $newName;

        if (!move_uploaded_file($item['tmp_name'], $destination)) {
            foreach ($saved as $rollbackFile) {
                delete_upload_file($rollbackFile, $subdir);
            }
            return ['ok' => false, 'error' => 'Gagal menyimpan salah satu file foto ke server.'];
        }
        $saved[] = $newName;
    }

    return ['ok' => true, 'filenames' => $saved];
}

/**
 * Mengambil daftar foto tambahan artikel dari tabel article_photos (aman jika tabel belum dibuat).
 *
 * @return list<array{id: int, file_foto: string, urutan: int}>
 */
function fetch_article_extra_photos(PDO $pdo, int $articleId): array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT id, file_foto, urutan
             FROM article_photos
             WHERE article_id = :aid
             ORDER BY urutan ASC, id ASC'
        );
        $stmt->execute([':aid' => $articleId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Mengambil daftar foto tambahan untuk satu item galeri dari tabel gallery_photos.
 *
 * @return list<array{id: int, file_foto: string, urutan: int}>
 */
function fetch_gallery_extra_photos(PDO $pdo, int $galleryId): array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT id, file_foto, urutan
             FROM gallery_photos
             WHERE gallery_id = :gid
             ORDER BY urutan ASC, id ASC'
        );
        $stmt->execute([':gid' => $galleryId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Mengambil seluruh URL foto (sampul utama + tambahan) untuk satu item galeri.
 *
 * @return list<string>
 */
function resolve_gallery_all_images(?PDO $pdo, array $galleryRow): array
{
    $images = [];
    $primary = resolve_upload_image($galleryRow['file_foto'] ?? null, 'gallery');
    if ($primary !== null) {
        $images[] = $primary;
    }

    $gid = (int) ($galleryRow['id'] ?? 0);
    if ($pdo !== null && $gid > 0) {
        foreach (fetch_gallery_extra_photos($pdo, $gid) as $ep) {
            $url = resolve_upload_image($ep['file_foto'] ?? null, 'gallery');
            if ($url !== null && !in_array($url, $images, true)) {
                $images[] = $url;
            }
        }
    }

    return $images;
}
