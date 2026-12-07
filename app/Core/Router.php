<?php

/**
 * Router Core
 * مدیریت مرکزی مسیرهای نرم افزار
 */

class Router
{
    private array $routes = [];

    // ثبت مسیر جدید در سیستم
    public function get(string $uri, callable $action): void
    {
        $this->routes['GET'][$uri] = $action;
    }

    public function post(string $uri, callable $action): void
    {
        $this->routes['POST'][$uri] = $action;
    }

    // بررسی درخواست و اجرای Controller مربوطه
    public function dispatch(string $basePath = ''): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = rtrim($uri, '/') ?: '/';

        // حذف آدرس پوشه اصلی پروژه از مسیر درخواست
        if ($basePath !== '' && strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
            $uri = rtrim($uri, '/') ?: '/';
        }

        // بررسی وجود مسیر و نوع درخواست
        if (isset($this->routes[$method][$uri])) {
            call_user_func($this->routes[$method][$uri]);
            return;
        }

        // پاسخ برای مسیرهای تعریف نشده
        http_response_code(404);
        echo "404 - Page Not Found";
    }
}
