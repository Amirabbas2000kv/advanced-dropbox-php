<?php

define('APP_NAME', 'Advanced Dropbox');
define('APP_ENV', 'development');
define('APP_DEBUG', true);

define('APP_BASE_PATH', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));

date_default_timezone_set('Asia/Tehran');

define('SESSION_NAME', 'ADVANCED_DROPBOX_SESSION');
define('SESSION_LIFETIME', 0);

// مسیر اصلی ذخیره‌سازی فایل‌های کاربران خارج از پوشه عمومی وب
define('STORAGE_PATH', 'C:/xampp/storage/advanced-dropbox');