<?php

require_once __DIR__ . '/config/app.php';

// نمایش خطا فقط در حالت توسعه فعال باشد
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// مدیریت خطاهای پیش‌بینی‌نشده
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);

    if (APP_DEBUG) {
        echo '<pre>';
        echo htmlspecialchars(
            $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine(),
            ENT_QUOTES,
            'UTF-8'
        );
        echo '</pre>';
    } else {
        echo 'An unexpected error occurred. Please try again later.';
    }
});

// بارگذاری کلاس‌ها
require_once __DIR__ . '/app/Core/Autoloader.php';

// راه‌اندازی نشست
Session::start();

// راه‌اندازی مسیریاب
$router = new Router();

// ثبت مسیرها
require_once __DIR__ . '/routes/web.php';

// اجرای برنامه
$router->dispatch(APP_BASE_PATH);