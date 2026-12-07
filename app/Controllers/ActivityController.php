<?php

require_once __DIR__ . '/../../config/database.php';

class ActivityController
{
    public function index(): void
    {
        // شناسه کاربر واردشده
        $userId = (int) Session::get('user_id');

        $db = getDatabaseConnection();

        // دریافت آخرین 100 فعالیت کاربر
        $stmt = $db->prepare(
            "SELECT
                id,
                action,
                description,
                ip_address,
                created_at
             FROM activity_logs
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT 100"
        );

        $stmt->execute([
            ':user_id' => $userId
        ]);

        $activities = $stmt->fetchAll();

        // نمایش صفحه تاریخچه فعالیت‌ها
        require __DIR__ . '/../../views/activity.php';
    }
}