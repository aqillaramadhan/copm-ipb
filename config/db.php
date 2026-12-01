<?php
$host   = getenv('DB_HOST') ?: 'localhost';
$port   = getenv('DB_PORT') ?: '5432';
$dbname = getenv('DB_NAME') ?: 'copm_ipb';
$user   = getenv('DB_USER') ?: 'postgres';
$pass   = getenv('DB_PASS') ?: 'postgres';
$ssl    = getenv('DB_SSLMODE') ? ";sslmode=" . getenv('DB_SSLMODE') : "";

$dsn = "pgsql:host=$host;port=$port;dbname=$dbname$ssl";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("Koneksi ke database gagal: " . $e->getMessage());
}

if (!defined('BASE_URL')) {
    $script_name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $doc_root    = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (preg_match('#^(/[^/]+)/#', $script_name, $m) && $doc_root !== '' && is_dir($doc_root . $m[1] . '/config')) {
        define('BASE_URL', $m[1]);
    } else {
        define('BASE_URL', '');
    }
}