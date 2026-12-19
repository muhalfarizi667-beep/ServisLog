<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database PDO untuk ServisLog (GarasiKu).
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $port = getenv('DB_PORT') ?: '3306';
    $db   = getenv('DB_NAME') ?: 'servislog_db';
    $user = getenv('DB_USER') ?: 'garasiku_user';
    $pass = getenv('DB_PASS') ?: 'garasiku_pass_2026';

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        die(
            '<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #ef4444;border-radius:12px;background:#fef2f2;color:#991b1b;">' .
            '<h2 style="margin-top:0;">Koneksi Database Gagal</h2>' .
            '<p>Tidak dapat terhubung ke server database MySQL. Pastikan container database sudah berjalan dan sehat.</p>' .
            '<small>Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small>' .
            '</div>'
        );
    }
}
