
<?php

/**
 * FileService
 *
 * Handles file validation, secure storage and database registration.
 */

require_once __DIR__ . '/../../config/database.php';

class FileService
{
    // Maximum allowed file size: 100 MB.
    private const MAX_FILE_SIZE = 104857600;

    /**
     * Validate an uploaded file.
     */
    public static function validateUpload(array $file): array
    {
        if (
            !isset($file['tmp_name'], $file['error'], $file['size'], $file['name'])
        ) {
            return ['success' => false, 'message' => 'Invalid upload data.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'File upload failed.'];
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'Invalid uploaded file.'];
        }

        if ($file['size'] <= 0 || $file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'File size is not allowed.'];
        }

        $originalName = trim($file['name']);

        if ($originalName === '' || strlen($originalName) > 255) {
            return ['success' => false, 'message' => 'Invalid file name.'];
        }

        return ['success' => true, 'message' => 'File is valid.'];
    }

    /**
     * Create a private storage directory for a user.
     */
    public static function createUserDirectory(int $userId): string
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        $directory = STORAGE_PATH . '/' . $userId;

        if (!is_dir($directory)) {
            if (!mkdir($directory, 0750, true) && !is_dir($directory)) {
                throw new RuntimeException('Could not create storage directory.');
            }
        }

        return $directory;
    }

    /**
     * Generate a random and safe stored filename.
     */
    public static function generateStoredName(?string $extension): string
    {
        $extension = strtolower((string) $extension);

        if (
            $extension !== '' &&
            !preg_match('/^[a-z0-9]{1,30}$/', $extension)
        ) {
            throw new InvalidArgumentException('Invalid file extension.');
        }

        $randomName = bin2hex(random_bytes(24));

        return $extension !== ''
            ? $randomName . '.' . $extension
            : $randomName;
    }

    /**
     * Detect the actual MIME type of a file.
     */
    public static function detectMimeType(string $temporaryPath): string
    {
        if (!is_file($temporaryPath)) {
            throw new InvalidArgumentException('File does not exist.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($temporaryPath);

        if ($mimeType === false) {
            throw new RuntimeException('Could not detect file MIME type.');
        }

        return $mimeType;
    }

    /**
     * Store an uploaded file and register it in the database.
     *
     * The optional folder ID determines the destination folder.
     */
    public static function upload(
        int $userId,
        array $file,
        ?int $folderId = null
    ): array {
        // Validate the uploaded file first.
        $validation = self::validateUpload($file);

        if (!$validation['success']) {
            return $validation;
        }

        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Invalid user ID.'];
        }

        if ($folderId !== null && $folderId <= 0) {
            return ['success' => false, 'message' => 'Invalid folder ID.'];
        }

        // Get database connection and file information.
        $db = getDatabaseConnection();
        $fileSize = (int) $file['size'];

        $originalName = basename($file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $mimeType = self::detectMimeType($file['tmp_name']);
        $storedName = self::generateStoredName($extension);

        // Create the user's private storage directory.
        $directory = self::createUserDirectory($userId);
        $destination = $directory . '/' . $storedName;

        try {
            // Begin transaction to keep database changes consistent.
            $db->beginTransaction();

            // Lock the user record while checking storage quota.
            $stmt = $db->prepare(
                "SELECT storage_limit, storage_used
                 FROM users
                 WHERE id = :id AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch();

            if (!$user) {
                throw new RuntimeException('User not found.');
            }

            // Verify that the selected folder belongs to this user.
            if ($folderId !== null) {
                $folderCheck = $db->prepare(
                    "SELECT id
                     FROM folders
                     WHERE id = :folder_id
                       AND user_id = :user_id
                     LIMIT 1
                     FOR UPDATE"
                );

                $folderCheck->execute([
                    ':folder_id' => $folderId,
                    ':user_id' => $userId
                ]);

                if (!$folderCheck->fetch()) {
                    throw new RuntimeException('Destination folder not found.');
                }
            }

            // Check whether the user has enough available storage.
            if (
                $fileSize >
                ((int) $user['storage_limit'] - (int) $user['storage_used'])
            ) {
                throw new RuntimeException('Storage limit exceeded.');
            }

            // Move the uploaded file into private server storage.
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                throw new RuntimeException('Could not store uploaded file.');
            }

            // Calculate SHA-256 checksum for file integrity.
            $checksum = hash_file('sha256', $destination);

            if ($checksum === false) {
                throw new RuntimeException('Could not calculate file checksum.');
            }

            // Register the file, including its destination folder.
            $sql = "INSERT INTO files
                    (user_id, folder_id, original_name, stored_name, file_path,
                     mime_type, extension, file_size, checksum_sha256)
                    VALUES
                    (:user_id, :folder_id, :original_name, :stored_name, :file_path,
                     :mime_type, :extension, :file_size, :checksum)";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':user_id' => $userId,
                ':folder_id' => $folderId,
                ':original_name' => $originalName,
                ':stored_name' => $storedName,
                ':file_path' => $destination,
                ':mime_type' => $mimeType,
                ':extension' => $extension ?: null,
                ':file_size' => $fileSize,
                ':checksum' => $checksum
            ]);

            // Update the user's used storage amount.
            $stmt = $db->prepare(
                "UPDATE users
                 SET storage_used = storage_used + :size
                 WHERE id = :id"
            );

            $stmt->execute([
                ':size' => $fileSize,
                ':id' => $userId
            ]);

            // Commit all database changes.
            $db->commit();

            return [
                'success' => true,
                'message' => 'File uploaded successfully.',
                'file_id' => (int) $db->lastInsertId()
            ];

        } catch (Throwable $e) {
            // Roll back database changes if anything fails.
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            // Remove the physical file if it was already moved.
            if (is_file($destination)) {
                unlink($destination);
            }

            error_log('File Upload Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'File upload failed.'
            ];
        }
    }
}
