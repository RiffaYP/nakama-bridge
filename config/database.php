<?php
// Koneksi PDO MySQL. Ubah sesuai server InfinityFree (lihat panel > MySQL Databases).
declare(strict_types=1);

// --- Kredensial: ganti saat deploy ke InfinityFree ---
// Host biasanya sqlXXX.infinityfree.com (BUKAN localhost).
const DB_HOST = 'localhost';
const DB_NAME = 'nakama_bridge';
const DB_USER = 'root';
const DB_PASS = '';
const DB_PORT = '3306';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database gagal. Periksa config/database.php.');
    }
    return $pdo;
}
