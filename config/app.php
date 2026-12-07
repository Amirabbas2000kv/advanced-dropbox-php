<?php

/**
 * Central application configuration.
 * تنظیمات مرکزی برنامه
 */

$localConfig = __DIR__ . '/app.local.php';

$localSettings = [];

if (is_file($localConfig)) {
    $loadedSettings = require $localConfig;

    if (is_array($loadedSettings)) {
        $localSettings = $loadedSettings;
    }
}

define('APP_NAME', 'Advanced Dropbox');

define(
    'APP_ENV',
    $localSettings['APP_ENV'] ?? 'production'
);

define(
    'APP_DEBUG',
    $localSettings['APP_DEBUG'] ?? false
);

define(
    'APP_BASE_PATH',
    rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\')
);

date_default_timezone_set('Asia/Tehran');

define('SESSION_NAME', 'ADVANCED_DROPBOX_SESSION');
define('SESSION_LIFETIME', 0);

define(
    'STORAGE_PATH',
    $localSettings['STORAGE_PATH'] ?? '/var/www/advanced-dropbox-storage'
);
