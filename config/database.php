<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localSettingsFile = __DIR__ . '/database.local.php';
    $localSettings = is_file($localSettingsFile) ? require $localSettingsFile : [];
    if (!is_array($localSettings)) {
        $localSettings = [];
    }

    $host = (string) ($localSettings['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1'));
    $database = (string) ($localSettings['database'] ?? (getenv('DB_NAME') ?: 'f1_hub'));
    $username = (string) ($localSettings['username'] ?? (getenv('DB_USER') ?: 'root'));
    $password = (string) ($localSettings['password'] ?? (getenv('DB_PASSWORD') ?: ''));
    $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
