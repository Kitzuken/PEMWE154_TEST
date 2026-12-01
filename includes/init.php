<?php
/**
 * Bootstrap: dimuat di awal setiap halaman.
 * Menyiapkan session, koneksi database (PDO), helper, dan fungsi autentikasi.
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('lembar_session');
session_start();

require_once __DIR__ . '/../config/database.php';

// ---- Base URL (agar aplikasi bisa jalan di subfolder, mis. htdocs/lembar)
if (APP_BASE_URL !== '') {
    define('BASE_URL', rtrim(APP_BASE_URL, '/'));
} else {
    $appRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';
    define('BASE_URL', rtrim($base, '/'));
}

/** Koneksi PDO tunggal (singleton). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h1>Gagal terhubung ke database</h1><p>Periksa config/database.php dan pastikan database <b>'
                . htmlspecialchars(DB_NAME) . '</b> sudah diimpor dari database/lembar.sql.</p>');
        }
    }
    return $pdo;
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/partials.php';
