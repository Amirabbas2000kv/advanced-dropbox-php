
<?php

class DashboardController
{
    /**
     * Display the dashboard and the contents of the selected folder.
     */
    public function index(): void
    {
        $userId = (int) Session::get('user_id');
        $user = User::findById($userId);

        // Validate the logged-in account.
        if (!$user || $user['status'] !== 'active') {
            Session::destroy();
            header('Location: ' . APP_BASE_PATH . '/login');
            exit;
        }

        // Read and clear flash messages.
        $uploadMessage = Session::get('upload_message');
        $uploadSuccess = Session::get('upload_success');
        $folderMessage = Session::get('folder_message');
        $folderSuccess = Session::get('folder_success');

        Session::remove('upload_message');
        Session::remove('upload_success');
        Session::remove('folder_message');
        Session::remove('folder_success');

        $db = getDatabaseConnection();

        // Read the requested folder ID.
        $currentFolderId = null;

        if (isset($_GET['folder_id']) && $_GET['folder_id'] !== '') {
            $rawFolderId = (string) $_GET['folder_id'];

            if (!ctype_digit($rawFolderId) || (int) $rawFolderId < 1) {
                http_response_code(404);
                exit('Folder not found.');
            }

            $currentFolderId = (int) $rawFolderId;
        }

        $currentFolder = null;
        $breadcrumbs = [];

        // Verify that the selected folder belongs to this user.
        if ($currentFolderId !== null) {
            $folderCheck = $db->prepare(
                "SELECT id, name, parent_id, created_at
                 FROM folders
                 WHERE id = :folder_id
                   AND user_id = :user_id
                 LIMIT 1"
            );

            $folderCheck->execute([
                ':folder_id' => $currentFolderId,
                ':user_id' => $userId
            ]);

            $currentFolder = $folderCheck->fetch();

            if (!$currentFolder) {
                http_response_code(404);
                exit('Folder not found.');
            }

            // Build the breadcrumb path from the current folder to root.
            $visitedFolderIds = [];
            $folderCursor = $currentFolder;

            while ($folderCursor) {
                $cursorId = (int) $folderCursor['id'];

                // Prevent an accidental infinite loop in corrupted hierarchies.
                if (isset($visitedFolderIds[$cursorId])) {
                    http_response_code(500);
                    exit('Invalid folder hierarchy.');
                }

                $visitedFolderIds[$cursorId] = true;

                array_unshift($breadcrumbs, [
                    'id' => $cursorId,
                    'name' => $folderCursor['name']
                ]);

                if ($folderCursor['parent_id'] === null) {
                    break;
                }

                $parentStmt = $db->prepare(
                    "SELECT id, name, parent_id
                     FROM folders
                     WHERE id = :parent_id
                       AND user_id = :user_id
                     LIMIT 1"
                );

                $parentStmt->execute([
                    ':parent_id' => (int) $folderCursor['parent_id'],
                    ':user_id' => $userId
                ]);

                $folderCursor = $parentStmt->fetch();

                if (!$folderCursor) {
                    http_response_code(500);
                    exit('Invalid folder hierarchy.');
                }
            }
        }

        // Load only the direct subfolders of the current folder.
        if ($currentFolderId === null) {
            $folderStmt = $db->prepare(
                "SELECT id, name, created_at
                 FROM folders
                 WHERE user_id = :user_id
                   AND parent_id IS NULL
                 ORDER BY name ASC"
            );

            $folderStmt->execute([':user_id' => $userId]);
        } else {
            $folderStmt = $db->prepare(
                "SELECT id, name, created_at
                 FROM folders
                 WHERE user_id = :user_id
                   AND parent_id = :parent_id
                 ORDER BY name ASC"
            );

            $folderStmt->execute([
                ':user_id' => $userId,
                ':parent_id' => $currentFolderId
            ]);
        }

        $folders = $folderStmt->fetchAll();

        // Load every folder owned by this user for the Move File selector.
        $allFoldersStmt = $db->prepare(
            "SELECT id, name, parent_id
             FROM folders
             WHERE user_id = :user_id
             ORDER BY name ASC"
        );

        $allFoldersStmt->execute([
            ':user_id' => $userId
        ]);

        $allFolders = $allFoldersStmt->fetchAll();

        // Load only the active files in the current folder.
        if ($currentFolderId === null) {
            $fileStmt = $db->prepare(
                "SELECT id, original_name, mime_type, extension,
                        file_size, created_at
                 FROM files
                 WHERE user_id = :user_id
                   AND folder_id IS NULL
                   AND is_deleted = 0
                 ORDER BY created_at DESC"
            );

            $fileStmt->execute([':user_id' => $userId]);
        } else {
            $fileStmt = $db->prepare(
                "SELECT id, original_name, mime_type, extension,
                        file_size, created_at
                 FROM files
                 WHERE user_id = :user_id
                   AND folder_id = :folder_id
                   AND is_deleted = 0
                 ORDER BY created_at DESC"
            );

            $fileStmt->execute([
                ':user_id' => $userId,
                ':folder_id' => $currentFolderId
            ]);
        }

        $files = $fileStmt->fetchAll();

        // Calculate storage usage.
        $storageUsed = (int) $user['storage_used'];
        $usedGB = round($storageUsed / 1073741824, 2);

        require __DIR__ . '/../../views/dashboard.php';
    }

    /**
     * Create a folder inside the current folder or at root.
     */
    public function createFolder(): void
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
        $folderName = trim((string) ($_POST['folder_name'] ?? ''));

        $parentId = null;
        $rawParentId = (string) ($_POST['folder_id'] ?? '');

        if ($rawParentId !== '') {
            if (!ctype_digit($rawParentId) || (int) $rawParentId < 1) {
                http_response_code(400);
                exit('Invalid folder ID.');
            }

            $parentId = (int) $rawParentId;
        }

        $this->setFolderMessage(false, 'Please enter a valid folder name.');

        if (
            $folderName === '' ||
            strlen($folderName) > 255 ||
            $folderName === '.' ||
            $folderName === '..' ||
            preg_match('/[\/\\\\\x00-\x1F\x7F]/', $folderName)
        ) {
            $this->redirectToDashboard($parentId);
        }

        try {
            $db = getDatabaseConnection();

            // Verify parent folder ownership when creating a nested folder.
            if ($parentId !== null) {
                $parentCheck = $db->prepare(
                    "SELECT id
                     FROM folders
                     WHERE id = :parent_id
                       AND user_id = :user_id
                     LIMIT 1"
                );

                $parentCheck->execute([
                    ':parent_id' => $parentId,
                    ':user_id' => $userId
                ]);

                if (!$parentCheck->fetch()) {
                    http_response_code(404);
                    exit('Parent folder not found.');
                }

                $duplicateCheck = $db->prepare(
                    "SELECT id
                     FROM folders
                     WHERE user_id = :user_id
                       AND parent_id = :parent_id
                       AND name = :name
                     LIMIT 1"
                );

                $duplicateCheck->execute([
                    ':user_id' => $userId,
                    ':parent_id' => $parentId,
                    ':name' => $folderName
                ]);
            } else {
                $duplicateCheck = $db->prepare(
                    "SELECT id
                     FROM folders
                     WHERE user_id = :user_id
                       AND parent_id IS NULL
                       AND name = :name
                     LIMIT 1"
                );

                $duplicateCheck->execute([
                    ':user_id' => $userId,
                    ':name' => $folderName
                ]);
            }

            if ($duplicateCheck->fetch()) {
                $this->setFolderMessage(
                    false,
                    'A folder with this name already exists.'
                );

                $this->redirectToDashboard($parentId);
            }

            $insert = $db->prepare(
                "INSERT INTO folders (user_id, parent_id, name)
                 VALUES (:user_id, :parent_id, :name)"
            );

            $insert->execute([
                ':user_id' => $userId,
                ':parent_id' => $parentId,
                ':name' => $folderName
            ]);

            // Record folder creation after successful database insertion.
            $newFolderId = (int) $db->lastInsertId();

            $this->logActivity(
                $userId,
                'folder_created',
                'Created folder: ' . $folderName .
                ' (ID: ' . $newFolderId . ')'
            );

            $this->setFolderMessage(true, 'Folder created successfully.');

        } catch (Throwable $e) {
            error_log('Create Folder Error: ' . $e->getMessage());

            $this->setFolderMessage(false, 'Could not create the folder.');
        }

        $this->redirectToDashboard($parentId);
    }

    /**
     * Rename a folder owned by the current user.
     */
    public function renameFolder(): void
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
        $folderId = filter_var($_POST['target_folder_id'] ?? null, FILTER_VALIDATE_INT);
        $returnId = filter_var($_POST['return_folder_id'] ?? null, FILTER_VALIDATE_INT);
        $newName = trim((string) ($_POST['new_name'] ?? ''));

        $returnFolderId = ($returnId !== false && $returnId > 0) ? $returnId : null;

        if (
            !$folderId || $folderId < 1 ||
            $newName === '' ||
            strlen($newName) > 255 ||
            $newName === '.' ||
            $newName === '..' ||
            preg_match('/[\/\\\\\x00-\x1F\x7F]/', $newName)
        ) {
            $this->setFolderMessage(false, 'Invalid folder name.');
            $this->redirectToDashboard($returnFolderId);
        }

        try {
            $db = getDatabaseConnection();

            $stmt = $db->prepare(
                "SELECT id, parent_id, name
                 FROM folders
                 WHERE id = :id AND user_id = :user_id
                 LIMIT 1"
            );

            $stmt->execute([
                ':id' => $folderId,
                ':user_id' => $userId
            ]);

            $folder = $stmt->fetch();

            if (!$folder) {
                http_response_code(404);
                exit('Folder not found.');
            }

            // Keep the original name for the activity history.
            $oldName = $folder['name'];

            // Check for another folder with the same name in the same location.
            if ($folder['parent_id'] === null) {
                $duplicate = $db->prepare(
                    "SELECT id FROM folders
                     WHERE user_id = :user_id
                       AND parent_id IS NULL
                       AND name = :name
                       AND id != :id
                     LIMIT 1"
                );

                $duplicate->execute([
                    ':user_id' => $userId,
                    ':name' => $newName,
                    ':id' => $folderId
                ]);
            } else {
                $duplicate = $db->prepare(
                    "SELECT id FROM folders
                     WHERE user_id = :user_id
                       AND parent_id = :parent_id
                       AND name = :name
                       AND id != :id
                     LIMIT 1"
                );

                $duplicate->execute([
                    ':user_id' => $userId,
                    ':parent_id' => $folder['parent_id'],
                    ':name' => $newName,
                    ':id' => $folderId
                ]);
            }

            if ($duplicate->fetch()) {
                $this->setFolderMessage(false, 'A folder with this name already exists.');
                $this->redirectToDashboard($returnFolderId);
            }

            $update = $db->prepare(
                "UPDATE folders
                 SET name = :name
                 WHERE id = :id AND user_id = :user_id"
            );

            $update->execute([
                ':name' => $newName,
                ':id' => $folderId,
                ':user_id' => $userId
            ]);

            // Record the old and new folder names.
            if ($oldName !== $newName) {
                $this->logActivity(
                    $userId,
                    'folder_renamed',
                    'Renamed folder from "' . $oldName .
                    '" to "' . $newName .
                    '" (ID: ' . $folderId . ')'
                );
            }

            $this->setFolderMessage(true, 'Folder renamed successfully.');

        } catch (Throwable $e) {
            error_log('Rename Folder Error: ' . $e->getMessage());
            $this->setFolderMessage(false, 'Could not rename the folder.');
        }

        $this->redirectToDashboard($returnFolderId);
    }

    /**
     * Delete an empty folder owned by the current user.
     */
    public function deleteFolder(): void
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
        $folderId = filter_var($_POST['target_folder_id'] ?? null, FILTER_VALIDATE_INT);
        $returnId = filter_var($_POST['return_folder_id'] ?? null, FILTER_VALIDATE_INT);

        $returnFolderId = ($returnId !== false && $returnId > 0) ? $returnId : null;

        if (!$folderId || $folderId < 1) {
            $this->setFolderMessage(false, 'Invalid folder.');
            $this->redirectToDashboard($returnFolderId);
        }

        try {
            $db = getDatabaseConnection();

            // Verify folder ownership and retrieve its parent and name.
            $stmt = $db->prepare(
                "SELECT id, parent_id, name
                 FROM folders
                 WHERE id = :id AND user_id = :user_id
                 LIMIT 1"
            );

            $stmt->execute([
                ':id' => $folderId,
                ':user_id' => $userId
            ]);

            $folder = $stmt->fetch();

            if (!$folder) {
                http_response_code(404);
                exit('Folder not found.');
            }

            // A folder containing other folders cannot be deleted.
            $childCheck = $db->prepare(
                "SELECT COUNT(*) FROM folders
                 WHERE parent_id = :folder_id AND user_id = :user_id"
            );

            $childCheck->execute([
                ':folder_id' => $folderId,
                ':user_id' => $userId
            ]);

            // Check all files, including files currently in trash.
            $fileCheck = $db->prepare(
                "SELECT COUNT(*) FROM files
                 WHERE folder_id = :folder_id AND user_id = :user_id"
            );

            $fileCheck->execute([
                ':folder_id' => $folderId,
                ':user_id' => $userId
            ]);

            if (
                (int) $childCheck->fetchColumn() > 0 ||
                (int) $fileCheck->fetchColumn() > 0
            ) {
                $this->setFolderMessage(
                    false,
                    'Only empty folders can be deleted.'
                );

                $this->redirectToDashboard($returnFolderId);
            }

            $delete = $db->prepare(
                "DELETE FROM folders
                 WHERE id = :id AND user_id = :user_id"
            );

            $delete->execute([
                ':id' => $folderId,
                ':user_id' => $userId
            ]);

            // Record folder deletion after successful database deletion.
            $this->logActivity(
                $userId,
                'folder_deleted',
                'Deleted folder: ' . $folder['name'] .
                ' (ID: ' . $folderId . ')'
            );

            $this->setFolderMessage(true, 'Folder deleted successfully.');

        } catch (Throwable $e) {
            error_log('Delete Folder Error: ' . $e->getMessage());
            $this->setFolderMessage(false, 'Could not delete the folder.');
        }

        $this->redirectToDashboard($returnFolderId);
    }

    /**
     * Handle file upload.
     */
    public function upload(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        // Read and validate the destination folder ID.
        $folderId = null;
        $rawFolderId = (string) ($_POST['folder_id'] ?? '');

        if ($rawFolderId !== '') {
            if (!ctype_digit($rawFolderId) || (int) $rawFolderId < 1) {
                http_response_code(400);
                exit('Invalid folder ID.');
            }

            $folderId = (int) $rawFolderId;
        }

        if (!isset($_FILES['file'])) {
            Session::set('upload_success', false);
            Session::set('upload_message', 'Please select a file.');
            $this->redirectToDashboard($folderId);
        }

        $userId = (int) Session::get('user_id');

        // Pass the selected folder to the secure upload service.
        $result = FileService::upload(
            $userId,
            $_FILES['file'],
            $folderId
        );

        // Record the upload in activity history only after success.
        if (!empty($result['success'])) {
            $uploadedName = basename(
                str_replace(
                    ["\r", "\n", "\0"],
                    '',
                    (string) ($_FILES['file']['name'] ?? 'Unknown file')
                )
            );

            $this->logActivity(
                $userId,
                'file_uploaded',
                'Uploaded file: ' . $uploadedName
            );
        }

        Session::set('upload_success', $result['success']);
        Session::set(
            'upload_message',
            $result['success']
                ? 'File uploaded successfully.'
                : 'File upload failed. Please check the file and storage limit.'
        );

        $this->redirectToDashboard($folderId);
    }

    /**
     * Record an account activity without interrupting the main operation.
     */
    private function logActivity(
        int $userId,
        string $action,
        string $description
    ): void {
        try {
            $db = getDatabaseConnection();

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
            // A history failure must not undo the main operation.
            error_log('Activity Log Error: ' . $e->getMessage());
        }
    }

    /**
     * Store folder operation feedback.
     */
    private function setFolderMessage(bool $success, string $message): void
    {
        Session::set('folder_success', $success);
        Session::set('folder_message', $message);
    }

    /**
     * Redirect to the dashboard, optionally keeping the current folder.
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