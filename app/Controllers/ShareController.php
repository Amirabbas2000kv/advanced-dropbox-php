<?php

require_once __DIR__ . '/../../config/database.php';

class ShareController
{
    public function index(): void
    {
        $userId = (int) Session::get('user_id');
        $db = getDatabaseConnection();

        // دریافت لینک‌های اشتراک‌گذاری متعلق به کاربر
        $stmt = $db->prepare(
            "SELECT
                s.id,
                s.file_id,
                s.permission,
                s.expires_at,
                s.is_active,
                s.created_at,
                f.original_name,
                f.is_deleted
             FROM file_shares s
             INNER JOIN files f ON f.id = s.file_id
             WHERE s.user_id = :user_id
             ORDER BY s.created_at DESC"
        );

        $stmt->execute([':user_id' => $userId]);
        $shares = $stmt->fetchAll();

        // دریافت فایل‌های فعال برای فرم ساخت لینک جدید
        $filesStmt = $db->prepare(
            "SELECT id, original_name
             FROM files
             WHERE user_id = :user_id
               AND is_deleted = 0
             ORDER BY original_name ASC"
        );

        $filesStmt->execute([':user_id' => $userId]);
        $files = $filesStmt->fetchAll();

        // دریافت پیام‌ها و لینک ساخته‌شده از Session
        $shareCreatedUrl = Session::get('share_created_url');
        $shareMessage = Session::get('share_message');

        Session::remove('share_created_url');
        Session::remove('share_message');

        require __DIR__ . '/../../views/shares.php';
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        $userId = (int) Session::get('user_id');
        $fileId = filter_var($_POST['file_id'] ?? null, FILTER_VALIDATE_INT);

        $permission = $_POST['permission'] ?? 'download';
        $expiresIn = $_POST['expires_in'] ?? '7';

        if (!$fileId || $fileId < 1) {
            http_response_code(400);
            exit('Invalid file ID.');
        }

        if (!in_array($permission, ['view', 'download'], true)) {
            http_response_code(400);
            exit('Invalid sharing permission.');
        }

        if (!in_array((string) $expiresIn, ['0', '1', '7', '30'], true)) {
            http_response_code(400);
            exit('Invalid expiration period.');
        }

        $db = getDatabaseConnection();

        // بررسی مالکیت فایل و اطمینان از حذف‌نشدن آن
        $fileStmt = $db->prepare(
            "SELECT id
             FROM files
             WHERE id = :file_id
               AND user_id = :user_id
               AND is_deleted = 0
             LIMIT 1"
        );

        $fileStmt->execute([
            ':file_id' => $fileId,
            ':user_id' => $userId
        ]);

        if (!$fileStmt->fetch()) {
            http_response_code(404);
            exit('File not found.');
        }

        // تولید توکن تصادفی و ذخیره فقط هش آن در دیتابیس
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $expiresAt = null;

        if ((int) $expiresIn > 0) {
            $expirationDate = new DateTimeImmutable('now');
            $expirationDate = $expirationDate->modify(
                '+' . (int) $expiresIn . ' days'
            );

            $expiresAt = $expirationDate->format('Y-m-d H:i:s');
        }

        try {
            $db->beginTransaction();

            $insertStmt = $db->prepare(
                "INSERT INTO file_shares
                    (file_id, user_id, token_hash, permission, expires_at)
                 VALUES
                    (:file_id, :user_id, :token_hash, :permission, :expires_at)"
            );

            $insertStmt->execute([
                ':file_id' => $fileId,
                ':user_id' => $userId,
                ':token_hash' => $tokenHash,
                ':permission' => $permission,
                ':expires_at' => $expiresAt
            ]);

            $this->logActivity(
                $db,
                $userId,
                'share_created',
                'Created a sharing link for file ID ' . $fileId
            );

            $db->commit();

            // توکن خام فقط یک بار به کاربر نمایش داده می‌شود
            $shareUrl = APP_BASE_PATH . '/share?token=' . urlencode($token);

            Session::set('share_created_url', $shareUrl);
            Session::set('share_message', 'Sharing link created successfully.');

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Create Share Error: ' . $e->getMessage());

            Session::set('share_message', 'Could not create the sharing link.');
        }

        header('Location: ' . APP_BASE_PATH . '/shares');
        exit;
    }

    public function revoke(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        $userId = (int) Session::get('user_id');
        $shareId = filter_var($_POST['share_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$shareId || $shareId < 1) {
            http_response_code(400);
            exit('Invalid share ID.');
        }

        $db = getDatabaseConnection();

        try {
            $db->beginTransaction();

            // غیرفعال‌کردن لینک فقط در صورت تعلق به کاربر جاری
            $stmt = $db->prepare(
                "UPDATE file_shares
                 SET is_active = 0
                 WHERE id = :share_id
                   AND user_id = :user_id
                   AND is_active = 1"
            );

            $stmt->execute([
                ':share_id' => $shareId,
                ':user_id' => $userId
            ]);

            if ($stmt->rowCount() > 0) {
                $this->logActivity(
                    $db,
                    $userId,
                    'share_revoked',
                    'Revoked sharing link ID ' . $shareId
                );
            }

            $db->commit();

            Session::set('share_message', 'Sharing link updated successfully.');

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Revoke Share Error: ' . $e->getMessage());

            Session::set('share_message', 'Could not revoke the sharing link.');
        }

        header('Location: ' . APP_BASE_PATH . '/shares');
        exit;
    }

    public function open(): void
    {
        $token = $_GET['token'] ?? '';

        if (
            !is_string($token) ||
            !preg_match('/^[a-f0-9]{64}$/', $token)
        ) {
            http_response_code(404);
            exit('Sharing link not found or expired.');
        }

        $tokenHash = hash('sha256', $token);
        $db = getDatabaseConnection();

        // بررسی اعتبار توکن، وضعیت لینک و وضعیت فایل
        $stmt = $db->prepare(
            "SELECT
                f.id,
                f.user_id,
                f.original_name,
                f.file_path,
                f.mime_type,
                s.permission
             FROM file_shares s
             INNER JOIN files f ON f.id = s.file_id
             WHERE s.token_hash = :token_hash
               AND s.is_active = 1
               AND f.is_deleted = 0
               AND (s.expires_at IS NULL OR s.expires_at > NOW())
             LIMIT 1"
        );

        $stmt->execute([':token_hash' => $tokenHash]);
        $file = $stmt->fetch();

        if (!$file) {
            http_response_code(404);
            exit('Sharing link not found or expired.');
        }

        // محدودکردن دسترسی فایل به پوشه اختصاصی مالک
        $userStorageDirectory = realpath(
            rtrim(STORAGE_PATH, '/\\') .
            DIRECTORY_SEPARATOR .
            (int) $file['user_id']
        );

        $realFilePath = realpath($file['file_path']);

        if (
            $userStorageDirectory === false ||
            $realFilePath === false ||
            !is_file($realFilePath) ||
            strpos(
                $realFilePath,
                $userStorageDirectory . DIRECTORY_SEPARATOR
            ) !== 0
        ) {
            http_response_code(404);
            exit('File not found.');
        }

        // پاک‌سازی نام فایل و نوع MIME برای ساخت هدر امن
        $downloadName = basename(
            str_replace(["\r", "\n", "\0"], '', $file['original_name'])
        );

        $mimeType = preg_match(
            '/^[a-zA-Z0-9][a-zA-Z0-9!#$&^_.+-]*\/[a-zA-Z0-9][a-zA-Z0-9!#$&^_.+-]*$/',
            (string) $file['mime_type']
        ) ? $file['mime_type'] : 'application/octet-stream';

        // فقط انواع امن و مشخص‌شده اجازه نمایش مستقیم دارند
        $inlineTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'text/plain'
        ];

        $disposition = (
            $file['permission'] === 'view' &&
            in_array($mimeType, $inlineTypes, true)
        ) ? 'inline' : 'attachment';

        header('Content-Description: Shared File');
        header('Content-Type: ' . $mimeType);
        header(
            'Content-Disposition: ' . $disposition .
            '; filename="' . str_replace(['"', '\\'], '', $downloadName) .
            '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        header('Content-Length: ' . filesize($realFilePath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');

        readfile($realFilePath);
        exit;
    }

    private function logActivity(
        PDO $db,
        int $userId,
        string $action,
        string $description
    ): void {
        // ثبت رویدادهای مربوط به لینک‌های اشتراک‌گذاری
        try {
            $stmt = $db->prepare(
                "INSERT INTO activity_logs
                    (user_id, action, description, ip_address)
                 VALUES
                    (:user_id, :action, :description, :ip_address)"
            );

            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':description' => $description,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);

        } catch (Throwable $e) {
            error_log('Activity Log Error: ' . $e->getMessage());
        }
    }
}