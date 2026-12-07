<?php

/**
 * Database Configuration
 * پشتیبانی از تنظیمات محلی XAMPP و متغیرهای محیطی Gerdoo
 */

$localConfig = __DIR__ . '/database.local.php';

if (is_file($localConfig)) {
    require_once $localConfig;
}

// خواندن متغیر محیطی؛ در صورت نبودن، مقدار پیش‌فرض استفاده می‌شود.
function databaseEnv(string $key, $default = null)
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

// تنظیمات محلی اولویت دارند؛ در سرور مقادیر از Gerdoo دریافت می‌شوند.
if (!defined('DB_HOST')) {
    define('DB_HOST', databaseEnv('MYSQL_HOST'));
}

if (!defined('DB_PORT')) {
    define('DB_PORT', databaseEnv('MYSQL_PORT', '3306'));
}

if (!defined('DB_NAME')) {
    define('DB_NAME', databaseEnv('MYSQL_DATABASE'));
}

if (!defined('DB_USER')) {
    define('DB_USER', databaseEnv('MYSQL_USER'));
}

if (!defined('DB_PASS')) {
    define('DB_PASS', databaseEnv('MYSQL_PASSWORD'));
}

if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

// بررسی کامل بودن تنظیمات اتصال
$requiredConstants = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_CHARSET'];

foreach ($requiredConstants as $constant) {
    if (!defined($constant) || constant($constant) === null) {
        throw new RuntimeException('Database configuration is incomplete.');
    }
}

// ایجاد اتصال امن PDO به پایگاه داده
function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection !== null) {
        return $connection;
    }

    $dsn = "mysql:host=" . DB_HOST .
           ";port=" . DB_PORT .
           ";dbname=" . DB_NAME .
           ";charset=" . DB_CHARSET;

    try {
        $connection = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);

        return $connection;

    } catch (PDOException $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        throw new RuntimeException("Database connection failed.");
    }
}