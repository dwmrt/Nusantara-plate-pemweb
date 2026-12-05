<?php
declare(strict_types=1);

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
