
<?php

require_once __DIR__ . '/../../config/database.php';

class FileController
{
    /**
     * Securely download an active file owned by the current user.
     */
    public function download(): void
    {
        $fileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $userId = (int) Session::get('user_id');

        if (!$fileId || $fileId < 1) {
            http_response_code(404);
            exit('File not found.');
        }

        $db = getDatabaseConnection();

        $stmt = $db->prepare(
            "SELECT id, original_name, file_path, mime_type
             FROM files
             WHERE id = :id
               AND user_id = :user_id
               AND is_deleted = 0
             LIMIT 1"
        );

        $stmt->execute([
            ':id' => $fileId,
            ':user_id' => $userId
        ]);

        $file = $stmt->fetch();

        if (!$file) {
            http_response_code(404);
            exit('File not found.');
        }

        $userStorageDirectory = realpath(
            rtrim(STORAGE_PATH, '/\\') . DIRECTORY_SEPARATOR . $userId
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

        $downloadName = basename(
            str_replace(["\r", "\n", "\0"], '', $file['original_name'])
        );

        $mimeType = preg_match(
            '/^[a-zA-Z0-9][a-zA-Z0-9!#$&^_.+-]*\/[a-zA-Z0-9][a-zA-Z0-9!#$&^_.+-]*$/',
            (string) $file['mime_type']
        ) ? $file['mime_type'] : 'application/octet-stream';

        // ثبت دانلود موفق پس از اعتبارسنجی فایل
        $this->logActivity(
            $db,
            $userId,
            'file_downloaded',
            'Downloaded file: ' . $file['original_name'] .
            ' (ID: ' . $fileId . ')'
        );

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' .
            str_replace(['"', '\\'], '', $downloadName) . '"; filename*=UTF-8\'\'' .
            rawurlencode($downloadName));
        header('Content-Length: ' . filesize($realFilePath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');

        readfile($realFilePath);
        exit;
    }

    /**
     * Move an active file to trash.
     */
    public function delete(): void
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

        if (!$fileId || $fileId < 1) {
            http_response_code(400);
            exit('Invalid file ID.');
        }

        $db = getDatabaseConnection();

        try {
            $db->beginTransaction();

            $stmt = $db->prepare(
                "SELECT id, file_size, original_name
                 FROM files
                 WHERE id = :id
                   AND user_id = :user_id
                   AND is_deleted = 0
                 FOR UPDATE"
            );

            $stmt->execute([
                ':id' => $fileId,
                ':user_id' => $userId
            ]);

            $file = $stmt->fetch();

            if (!$file) {
                $db->rollBack();
                http_response_code(404);
                exit('File not found.');
            }

            $updateFile = $db->prepare(
                "UPDATE files
                 SET is_deleted = 1
                 WHERE id = :id AND user_id = :user_id"
            );

            $updateFile->execute([
                ':id' => $fileId,
                ':user_id' => $userId
            ]);

            $updateUser = $db->prepare(
                "UPDATE users
                 SET storage_used = GREATEST(storage_used - :file_size, 0)
                 WHERE id = :user_id"
            );

            $updateUser->execute([
                ':file_size' => (int) $file['file_size'],
                ':user_id' => $userId
            ]);

            // ثبت انتقال فایل به سطل زباله
            $this->logActivity(
                $db,
                $userId,
                'file_deleted',
                'Moved file to trash: ' . $file['original_name'] .
                ' (ID: ' . $fileId . ')'
            );

            $db->commit();

            Session::set('upload_success', true);
            Session::set('upload_message', 'File moved to trash successfully.');

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Delete File Error: ' . $e->getMessage());

            Session::set('upload_success', false);
            Session::set('upload_message', 'Could not delete the file.');
        }

        $returnFolderId = $this->getOptionalFolderId(
            $_POST['return_folder_id'] ?? ''
        );

        $this->redirectToDashboard($returnFolderId);
    }

    /**
     * Move an active file to another folder or to root.
     */
    public function move(): void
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

        $fileId = filter_var(
            $_POST['file_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$fileId || $fileId < 1) {
            http_response_code(400);
            exit('Invalid file ID.');
        }

        $destinationFolderId = $this->getOptionalFolderId(
            $_POST['destination_folder_id'] ?? ''
        );

        $returnFolderId = $this->getOptionalFolderId(
            $_POST['return_folder_id'] ?? ''
        );

        $db = getDatabaseConnection();

        try {
            $db->beginTransaction();

            $fileStmt = $db->prepare(
                "SELECT id, original_name, folder_id
                 FROM files
                 WHERE id = :file_id
                   AND user_id = :user_id
                   AND is_deleted = 0
                 FOR UPDATE"
            );

            $fileStmt->execute([
                ':file_id' => $fileId,
                ':user_id' => $userId
            ]);

            $file = $fileStmt->fetch();

            if (!$file) {
                throw new RuntimeException('File not found.');
            }

            if ($destinationFolderId !== null) {
                $destinationStmt = $db->prepare(
                    "SELECT id
                     FROM folders
                     WHERE id = :folder_id
                       AND user_id = :user_id
                     LIMIT 1"
                );

                $destinationStmt->execute([
                    ':folder_id' => $destinationFolderId,
                    ':user_id' => $userId
                ]);

                if (!$destinationStmt->fetch()) {
                    throw new RuntimeException('Destination folder not found.');
                }
            }

            $currentFolderId = $file['folder_id'] !== null
                ? (int) $file['folder_id']
                : null;

            if ($currentFolderId === $destinationFolderId) {
                throw new RuntimeException('The file is already in this folder.');
            }

            if ($destinationFolderId === null) {
                $duplicateStmt = $db->prepare(
                    "SELECT id
                     FROM files
                     WHERE user_id = :user_id
                       AND folder_id IS NULL
                       AND original_name = :original_name
                       AND is_deleted = 0
                     LIMIT 1"
                );

                $duplicateStmt->execute([
                    ':user_id' => $userId,
                    ':original_name' => $file['original_name']
                ]);
            } else {
                $duplicateStmt = $db->prepare(
                    "SELECT id
                     FROM files
                     WHERE user_id = :user_id
                       AND folder_id = :folder_id
                       AND original_name = :original_name
                       AND is_deleted = 0
                     LIMIT 1"
                );

                $duplicateStmt->execute([
                    ':user_id' => $userId,
                    ':folder_id' => $destinationFolderId,
                    ':original_name' => $file['original_name']
                ]);
            }

            if ($duplicateStmt->fetch()) {
                throw new RuntimeException(
                    'A file with the same name already exists in the destination.'
                );
            }

            $updateStmt = $db->prepare(
                "UPDATE files
                 SET folder_id = :folder_id
                 WHERE id = :file_id
                   AND user_id = :user_id
                   AND is_deleted = 0"
            );

            $updateStmt->execute([
                ':folder_id' => $destinationFolderId,
                ':file_id' => $fileId,
                ':user_id' => $userId
            ]);

            // ثبت انتقال موفق فایل
            $destinationDescription = $destinationFolderId === null
                ? 'Root folder'
                : 'Folder ID ' . $destinationFolderId;

            $this->logActivity(
                $db,
                $userId,
                'file_moved',
                'Moved file: ' . $file['original_name'] .
                ' (ID: ' . $fileId . ') to ' . $destinationDescription
            );

            $db->commit();

            Session::set('upload_success', true);
            Session::set('upload_message', 'File moved successfully.');

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Move File Error: ' . $e->getMessage());

            Session::set('upload_success', false);
            Session::set('upload_message', $e->getMessage());
        }

        $this->redirectToDashboard($returnFolderId);
    }

    /**
     * Display deleted files.
     */
    public function trash(): void
    {
        $userId = (int) Session::get('user_id');
        $db = getDatabaseConnection();

        $stmt = $db->prepare(
            "SELECT id, original_name, mime_type, file_size, created_at
             FROM files
             WHERE user_id = :user_id
               AND is_deleted = 1
             ORDER BY created_at DESC"
        );

        $stmt->execute([':user_id' => $userId]);

        $files = $stmt->fetchAll();

        $trashMessage = Session::get('trash_message');
        $trashSuccess = Session::get('trash_success');

        Session::remove('trash_message');
        Session::remove('trash_success');

        require __DIR__ . '/../../views/trash.php';
    }

    /**
     * Restore a deleted file.
     */
    public function restore(): void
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

        if (!$fileId || $fileId < 1) {
            http_response_code(400);
            exit('Invalid file ID.');
        }

        $db = getDatabaseConnection();

        try {
            $db->beginTransaction();

            $fileStmt = $db->prepare(
                "SELECT id, file_size, original_name
                 FROM files
                 WHERE id = :id
                   AND user_id = :user_id
                   AND is_deleted = 1
                 FOR UPDATE"
            );

            $fileStmt->execute([
                ':id' => $fileId,
                ':user_id' => $userId
            ]);

            $file = $fileStmt->fetch();

            if (!$file) {
                throw new RuntimeException('Deleted file not found.');
            }

            $userStmt = $db->prepare(
                "SELECT storage_used, storage_limit
                 FROM users
                 WHERE id = :user_id
                 FOR UPDATE"
            );

            $userStmt->execute([':user_id' => $userId]);

            $user = $userStmt->fetch();

            if (!$user) {
                throw new RuntimeException('User not found.');
            }

            $newStorageUsed = (int) $user['storage_used'] +
                (int) $file['file_size'];

            if ($newStorageUsed > (int) $user['storage_limit']) {
                throw new RuntimeException(
                    'Not enough storage space to restore this file.'
                );
            }

            $restoreStmt = $db->prepare(
                "UPDATE files
                 SET is_deleted = 0
                 WHERE id = :id AND user_id = :user_id"
            );

            $restoreStmt->execute([
                ':id' => $fileId,
                ':user_id' => $userId
            ]);

            $storageStmt = $db->prepare(
                "UPDATE users
                 SET storage_used = :storage_used
                 WHERE id = :user_id"
            );

            $storageStmt->execute([
                ':storage_used' => $newStorageUsed,
                ':user_id' => $userId
            ]);

            // ثبت بازیابی موفق فایل
            $this->logActivity(
                $db,
                $userId,
                'file_restored',
                'Restored file: ' . $file['original_name'] .
                ' (ID: ' . $fileId . ')'
            );

            $db->commit();

            Session::set('trash_success', true);
            Session::set('trash_message', 'File restored successfully.');

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Restore File Error: ' . $e->getMessage());

            Session::set('trash_success', false);
            Session::set('trash_message', $e->getMessage());
        }

        $this->redirectToTrash();
    }

    /**
     * Permanently delete a file from trash.
     */
    public function permanentDelete(): void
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

        if (!$fileId || $fileId < 1) {
            http_response_code(400);
            exit('Invalid file ID.');
        }

        $db = getDatabaseConnection();
        $quarantinePath = null;
        $originalPath = null;

        try {
            $db->beginTransaction();

            $stmt = $db->prepare(
                "SELECT id, file_path, original_name
                 FROM files
                 WHERE id = :id
                   AND user_id = :user_id
                   AND is_deleted = 1
                 FOR UPDATE"
            );

            $stmt->execute([
                ':id' => $fileId,
                ':user_id' => $userId
            ]);

            $file = $stmt->fetch();

            if (!$file) {
                throw new RuntimeException('Deleted file not found.');
            }

            $userStorageDirectory = realpath(
                rtrim(STORAGE_PATH, '/\\') . DIRECTORY_SEPARATOR . $userId
            );

            $originalPath = realpath($file['file_path']);

            if (
                $userStorageDirectory === false ||
                $originalPath === false ||
                !is_file($originalPath) ||
                strpos(
                    $originalPath,
                    $userStorageDirectory . DIRECTORY_SEPARATOR
                ) !== 0
            ) {
                throw new RuntimeException('Stored file could not be verified.');
            }

            $quarantinePath = $originalPath . '.deleting-' .
                bin2hex(random_bytes(8));

            if (!rename($originalPath, $quarantinePath)) {
                throw new RuntimeException(
                    'Could not prepare the file for deletion.'
                );
            }

            $deleteStmt = $db->prepare(
                "DELETE FROM files
                 WHERE id = :id
                   AND user_id = :user_id
                   AND is_deleted = 1"
            );

            $deleteStmt->execute([
                ':id' => $fileId,
                ':user_id' => $userId
            ]);

            // ثبت حذف دائمی پیش از نهایی‌شدن تراکنش
            $this->logActivity(
                $db,
                $userId,
                'file_permanently_deleted',
                'Permanently deleted file: ' . $file['original_name'] .
                ' (ID: ' . $fileId . ')'
            );

            $db->commit();

            if (is_file($quarantinePath) && !unlink($quarantinePath)) {
                error_log(
                    'Could not remove quarantined file: ' . $quarantinePath
                );
            }

            Session::set('trash_success', true);
            Session::set('trash_message', 'File permanently deleted.');

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (
                $quarantinePath !== null &&
                $originalPath !== null &&
                is_file($quarantinePath) &&
                !file_exists($originalPath)
            ) {
                @rename($quarantinePath, $originalPath);
            }

            error_log('Permanent Delete Error: ' . $e->getMessage());

            Session::set('trash_success', false);
            Session::set('trash_message', 'Could not permanently delete the file.');
        }

        $this->redirectToTrash();
    }

    /**
     * Record an activity for the current user.
     */
    private function logActivity(
        PDO $db,
        int $userId,
        string $action,
        string $description
    ): void {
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
            // خطای ثبت تاریخچه نباید عملیات اصلی فایل را متوقف کند
            error_log('Activity Log Error: ' . $e->getMessage());
        }
    }

    /**
     * Convert an optional folder ID into an integer or null.
     */
    private function getOptionalFolderId($rawValue): ?int
    {
        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (
            !is_scalar($rawValue) ||
            !ctype_digit((string) $rawValue) ||
            (int) $rawValue < 1
        ) {
            http_response_code(400);
            exit('Invalid folder ID.');
        }

        return (int) $rawValue;
    }

    /**
     * Redirect to the trash page.
     */
    private function redirectToTrash(): void
    {
        header('Location: ' . APP_BASE_PATH . '/trash');
        exit;
    }

    /**
     * Redirect to the dashboard and preserve the current folder.
     */
    private function redirectToDashboard(?int $folderId = null): void
    {
        $url = APP_BASE_PATH . '/dashboard';

        if ($folderId !== null) {
            $url .= '?folder_id=' . $folderId;
        }

        header('Location: ' . $url);
        exit;
    }
}