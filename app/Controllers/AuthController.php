
<?php

class AuthController
{
    // نمایش فرم ثبت‌نام
    public function showRegister(): void
    {
        $errors = [];
        $old = [];

        require __DIR__ . '/../../views/auth/register.php';
    }

    // نمایش فرم ورود
    public function showLogin(): void
    {
        $errors = [];
        $old = [];

        require __DIR__ . '/../../views/auth/login.php';
    }

    // پردازش اطلاعات ثبت‌نام
    public function register(): void
    {
        $errors = [];

        // بررسی توکن امنیتی فرم
        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            $errors[] = 'Invalid security token. Please try again.';
        }

        // دریافت و پاک‌سازی اطلاعات فرم
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';

        $old = [
            'name' => $name,
            'email' => $email
        ];

        // اعتبارسنجی نام
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Please enter a valid name.';
        }

        // اعتبارسنجی ایمیل
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // بررسی طول رمز عبور
        if (strlen($password) < 8) {
            $errors[] = 'Password must contain at least 8 characters.';
        }

        // بررسی تکرار رمز عبور
        if ($password !== $confirmation) {
            $errors[] = 'Password confirmation does not match.';
        }

        // بررسی تکراری نبودن ایمیل
        if (empty($errors) && User::findByEmail($email)) {
            $errors[] = 'An account with this email already exists.';
        }

        // در صورت وجود خطا، فرم دوباره نمایش داده می‌شود
        if (!empty($errors)) {
            require __DIR__ . '/../../views/auth/register.php';
            return;
        }

        try {
            // ایجاد حساب کاربری در دیتابیس
            $userId = User::create($name, $email, $password);

            // ایجاد نشست امن برای کاربر تازه ثبت‌نام‌شده
            session_regenerate_id(true);

            Session::set('user_id', $userId);
            Session::set('user_name', $name);

            // بازگشت به صفحه اصلی
            $this->redirect('/dashboard');

        } catch (Throwable $e) {
            error_log($e->getMessage());

            $errors[] = 'Registration failed. Please try again.';

            require __DIR__ . '/../../views/auth/register.php';
        }
    }

    // پردازش اطلاعات ورود
    public function login(): void
    {
        $errors = [];

        // بررسی توکن امنیتی فرم
        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            $errors[] = 'Invalid security token. Please try again.';
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $old = ['email' => $email];

        // بررسی اعتبار ایمیل
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email or password.';
        }

        if ($password === '') {
            $errors[] = 'Invalid email or password.';
        }

        if (empty($errors)) {
            $user = User::findByEmail($email);

            // بررسی وجود کاربر، رمز عبور و فعال بودن حساب
            if (
                !$user ||
                !password_verify($password, $user['password']) ||
                $user['status'] !== 'active'
            ) {
                $errors[] = 'Invalid email or password.';
            }
        }

        // اگر ورود ناموفق بود، فرم دوباره نمایش داده می‌شود
        if (!empty($errors)) {
            require __DIR__ . '/../../views/auth/login.php';
            return;
        }

        // ایجاد شناسه نشست جدید پس از ورود موفق
        session_regenerate_id(true);

        Session::set('user_id', (int) $user['id']);
        Session::set('user_name', $user['name']);

        $this->redirect('/dashboard');
    }

    // خروج کاربر از حساب
    public function logout(): void
    {
        // خروج فقط با درخواست POST و توکن معتبر مجاز است
        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        Session::destroy();

        $this->redirect('/login');
    }

    // انتقال کاربر به مسیر موردنظر
    private function redirect(string $path): void
    {
        header('Location: ' . APP_BASE_PATH . $path);
        exit;
    }
}