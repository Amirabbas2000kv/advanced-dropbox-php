
<?php

class AuthMiddleware
{
    // بررسی ورود کاربر قبل از دسترسی به صفحات خصوصی
    public static function handle(): void
    {
        // آیا شناسه کاربر در Session وجود دارد؟
        if (!Session::has('user_id')) {

            // اگر وارد نشده، هدایت به صفحه ورود
            header('Location: ' . APP_BASE_PATH . '/login');
            exit;
        }
    }
}