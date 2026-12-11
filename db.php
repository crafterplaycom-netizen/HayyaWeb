<?php
function hayya_env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : trim((string) $value);
}

// Hayya Database Connection
define('DB_HOST', hayya_env('DB_HOST', 'localhost'));
define('DB_NAME', hayya_env('DB_NAME', 'hayya'));
define('DB_USER', hayya_env('DB_USER', 'root'));
define('DB_PASS', hayya_env('DB_PASS', ''));

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $e) {
    // For a dashboard, we might want to see the error, but in production we'd log it
    // die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
    $db_connection_error = $e->getMessage();
}

