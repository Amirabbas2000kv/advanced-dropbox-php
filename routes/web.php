<?php

// بارگذاری کنترلرهای برنامه
require_once __DIR__ . '/../app/Controllers/ShareController.php';
require_once __DIR__ . '/../app/Controllers/ActivityController.php';

// ساخت نمونه کنترلرها
$homeController = new HomeController();
$authController = new AuthController();
$dashboardController = new DashboardController();
$fileController = new FileController();
$shareController = new ShareController();
$activityController = new ActivityController();

// صفحه اصلی
$router->get('/', [$homeController, 'index']);

// ثبت‌نام
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);

// ورود
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);

// خروج
$router->post('/logout', [$authController, 'logout']);

// داشبورد
$router->get('/dashboard', function () use ($dashboardController) {
    AuthMiddleware::handle();
    $dashboardController->index();
});

// ساخت پوشه
$router->post('/create-folder', function () use ($dashboardController) {
    AuthMiddleware::handle();
    $dashboardController->createFolder();
});

// آپلود فایل
$router->post('/upload', function () use ($dashboardController) {
    AuthMiddleware::handle();
    $dashboardController->upload();
});

// دانلود امن فایل
$router->get('/download', function () use ($fileController) {
    AuthMiddleware::handle();
    $fileController->download();
});

// انتقال فایل
$router->post('/move-file', function () use ($fileController) {
    AuthMiddleware::handle();
    $fileController->move();
});

// انتقال فایل به سطل زباله
$router->post('/delete', function () use ($fileController) {
    AuthMiddleware::handle();
    $fileController->delete();
});

// نمایش سطل زباله
$router->get('/trash', function () use ($fileController) {
    AuthMiddleware::handle();
    $fileController->trash();
});

// بازیابی فایل
$router->post('/restore', function () use ($fileController) {
    AuthMiddleware::handle();
    $fileController->restore();
});

// حذف دائمی فایل
$router->post('/permanent-delete', function () use ($fileController) {
    AuthMiddleware::handle();
    $fileController->permanentDelete();
});

// تغییر نام پوشه
$router->post('/rename-folder', function () use ($dashboardController) {
    AuthMiddleware::handle();
    $dashboardController->renameFolder();
});

// حذف پوشه خالی
$router->post('/delete-folder', function () use ($dashboardController) {
    AuthMiddleware::handle();
    $dashboardController->deleteFolder();
});

// مدیریت لینک‌های اشتراک‌گذاری
$router->get('/shares', function () use ($shareController) {
    AuthMiddleware::handle();
    $shareController->index();
});

// ساخت لینک اشتراک‌گذاری
$router->post('/shares/create', function () use ($shareController) {
    AuthMiddleware::handle();
    $shareController->create();
});

// لغو لینک اشتراک‌گذاری
$router->post('/shares/revoke', function () use ($shareController) {
    AuthMiddleware::handle();
    $shareController->revoke();
});

// دسترسی عمومی به لینک اشتراک‌گذاری
$router->get('/share', [$shareController, 'open']);

// تاریخچه فعالیت‌های کاربر
$router->get('/activity', function () use ($activityController) {
    AuthMiddleware::handle();
    $activityController->index();
});