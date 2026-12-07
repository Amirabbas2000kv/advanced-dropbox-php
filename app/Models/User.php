
<?php

// اتصال به تنظیمات دیتابیس
require_once __DIR__ . '/../../config/database.php';

class User
{
    // ساخت حساب کاربری جدید
    public static function create(
        string $name,
        string $email,
        string $password
    ): int {

        $db = getDatabaseConnection();

        // یکسان‌سازی نام و ایمیل
        $name = trim($name);
        $email = strtolower(trim($email));

        // تبدیل رمز خام به هش امن
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // ذخیره اطلاعات کاربر با Prepared Statement
        $sql = "INSERT INTO users (name, email, password)
                VALUES (:name, :email, :password)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hashedPassword
        ]);

        // برگرداندن شناسه کاربر ساخته‌شده
        return (int) $db->lastInsertId();
    }

    // پیدا کردن کاربر با ایمیل
    public static function findByEmail(string $email): ?array
    {
        $db = getDatabaseConnection();

        $email = strtolower(trim($email));

        // رمز هش‌شده را هم می‌گیریم تا هنگام ورود بررسی شود
        $sql = "SELECT id, name, email, password,
                       storage_limit, storage_used, status
                FROM users
                WHERE email = :email
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':email' => $email]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    // پیدا کردن کاربر با شناسه
    public static function findById(int $id): ?array
    {
        $db = getDatabaseConnection();

        // اطلاعات عمومی کاربر را دریافت می‌کنیم
        $sql = "SELECT id, name, email,
                       storage_limit, storage_used, status
                FROM users
                WHERE id = :id
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $user = $stmt->fetch();

        return $user ?: null;
    }
}