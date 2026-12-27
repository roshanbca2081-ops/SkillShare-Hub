<?php
define('DB_HOST', getenv('SKILLSHARE_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('SKILLSHARE_DB_NAME') ?: 'skillshare_hub');
define('DB_USER', getenv('SKILLSHARE_DB_USER') ?: 'root');
define('DB_PASS', getenv('SKILLSHARE_DB_PASS') !== false ? getenv('SKILLSHARE_DB_PASS') : '');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('A database error occurred. Please try again later.');
}
?>