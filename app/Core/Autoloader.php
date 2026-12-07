
<?php

// بارگذاری خودکار کلاس‌های پروژه
spl_autoload_register(function(string $className): void {

    // مسیر پوشه‌هایی که کلاس‌ها در آن‌ها قرار دارند
    $directories = [
        __DIR__ . '/../Core/',
        __DIR__ . '/../Controllers/',
        __DIR__ . '/../Models/',
        __DIR__ . '/../Services/',
        __DIR__ . '/../Middleware/'
    ];

    // جست‌وجوی فایل کلاس در پوشه‌ها
    foreach ($directories as $directory) {

        // ساخت مسیر فایل بر اساس نام کلاس
        $file = $directory . $className . '.php';

        // اگر فایل وجود داشت، آن را بارگذاری کن
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});