<?php
declare(strict_types=1);

// Salin file ini menjadi config/database.php lalu sesuaikan kredensial MySQL lokal.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'nusantara_plate');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Mengembalikan koneksi PDO singleton atau null jika database belum siap.
 */
function get_db_connection(?string &$errorMessage = null): ?PDO
{
    static $pdo = null;
    static $attempted = false;
    static $cachedError = null;

    if ($attempted) {
        $errorMessage = $cachedError;
        return $pdo;
    }

    $attempted = true;
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        $cachedError = 'Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database.sql sudah di-import.';
        $errorMessage = $cachedError;
        $pdo = null;
    }

    return $pdo;
}
