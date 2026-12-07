<?php

/**
 * Database Configuration
 * بارگذاری تنظیمات اتصال به دیتابیس
 */

$localConfig = __DIR__ . '/database.local.php';

if (is_file($localConfig)) {
    require_once $localConfig;
}

$requiredConstants = [
    'DB_HOST',
    'DB_NAME',
    'DB_USER',
    'DB_PASS',
    'DB_CHARSET'
];

foreach ($requiredConstants as $constant) {
    if (!defined($constant)) {
        throw new RuntimeException('Database configuration is incomplete.');
    }
}

function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection !== null) {
        return $connection;
    }

    $dsn = "mysql:host=" . DB_HOST .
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
