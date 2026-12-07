
<?php

// Calculate user's storage usage.
$storageUsed = (int) $user['storage_used'];
$storageLimit = (int) $user['storage_limit'];

$usedGB = round($storageUsed / 1073741824, 2);
$limitGB = round($storageLimit / 1073741824, 2);

// Calculate storage percentage.
$storagePercentage = $storageLimit > 0
    ? min(100, round(($storageUsed / $storageLimit) * 100, 1))
    : 0;

// Format file sizes for display.
function formatFileSize(int $bytes): string
{
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    }

    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    }

    return $bytes . ' Bytes';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Advanced Dropbox</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .storage-bar {
            width: 100%;
            height: 14px;
            background: #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 15px;
        }

        .storage-progress {
            height: 100%;
            background: #2563eb;
            width: <?= $storagePercentage ?>%;
        }

        button {
            background: #dc2626;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            opacity: 0.9;
        }

        .upload-button {
            background: #2563eb;
        }

        .muted {
            color: #6b7280;
        }

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .file-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            min-width: 750px;
        }

        .file-table th,
        .file-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .file-table th {
            background: #f9fafb;
        }

        input[type="file"] {
            margin: 15px 0;
            display: block;
        }

        input[type="text"],
        select {
            padding: 9px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            margin: 5px 0;
        }

        .download-link {
            display: inline-block;
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
        }

        .download-link:hover {
            background: #1d4ed8;
        }

        .delete-button {
            background: #dc2626;
            padding: 8px 12px;
            font-size: 13px;
            margin: 3px;
        }

        .folder-link {
            color: #2563eb;
            text-decoration: none;
        }

        .folder-link:hover {
            text-decoration: underline;
        }

        .action-form {
            display: inline-block;
            margin: 3px;
        }

        .move-select {
            max-width: 180px;
        }

        .quick-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-left: auto;
            margin-right: 18px;
        }

        .quick-nav a {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 8px;
            background: #eaf1ff;
            color: #1d4ed8;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .quick-nav a:hover {
            background: #2563eb;
            color: white;
        }

        @media (max-width: 600px) {
            .quick-nav {
                margin: 0;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .header {
                align-items: flex-start;
                gap: 15px;
            }

            .card {
                padding: 16px;
            }

            .file-table {
                font-size: 12px;
            }

            .file-table th,
            .file-table td {
                padding: 8px 5px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- Dashboard header -->
    <div class="header">
        <div>
            <h1>Advanced Dropbox</h1>
            <p class="muted">Your Personal Cloud Storage</p>
        </div>

        <nav class="quick-nav">
            <a href="<?= htmlspecialchars(APP_BASE_PATH . '/dashboard', ENT_QUOTES, 'UTF-8') ?>">My Files</a>
            <a href="<?= htmlspecialchars(APP_BASE_PATH . '/shares', ENT_QUOTES, 'UTF-8') ?>">Shares</a>
            <a href="<?= htmlspecialchars(APP_BASE_PATH . '/activity', ENT_QUOTES, 'UTF-8') ?>">Activity</a>
            <a href="<?= htmlspecialchars(APP_BASE_PATH . '/trash', ENT_QUOTES, 'UTF-8') ?>">Trash</a>
        </nav>

        <form
            action="<?= htmlspecialchars(APP_BASE_PATH . '/logout', ENT_QUOTES, 'UTF-8') ?>"
            method="POST"
        >
            <?= Csrf::field() ?>
            <button type="submit">Logout</button>
        </form>
    </div>

    <!-- User account information -->
    <div class="card">
        <h2>
            Welcome, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>!
        </h2>

        <p>
            Email:
            <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <!-- Storage overview -->
    <div class="card">
        <h2>Storage Overview</h2>

        <h3>
            <?= $usedGB ?> GB
            <span class="muted">used of <?= $limitGB ?> GB</span>
        </h3>

        <div class="storage-bar">
            <div class="storage-progress"></div>
        </div>

        <p class="muted">
            <?= $storagePercentage ?>% of your storage is currently used.
        </p>
    </div>

    <!-- Upload feedback -->
    <?php if (!empty($uploadMessage)): ?>
        <div class="message <?= !empty($uploadSuccess) ? 'success' : 'error' ?>">
            <?= htmlspecialchars($uploadMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Folder feedback -->
    <?php if (!empty($folderMessage)): ?>
        <div class="message <?= !empty($folderSuccess) ? 'success' : 'error' ?>">
            <?= htmlspecialchars($folderMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Create folder -->
    <div class="card">
        <h2>Create Folder</h2>

        <form
            action="<?= htmlspecialchars(APP_BASE_PATH . '/create-folder', ENT_QUOTES, 'UTF-8') ?>"
            method="POST"
        >
            <?= Csrf::field() ?>

            <input
                type="hidden"
                name="folder_id"
                value="<?= $currentFolderId !== null ? (int) $currentFolderId : '' ?>"
            >

            <label for="folder_name">Folder name:</label>

            <input
                type="text"
                id="folder_name"
                name="folder_name"
                maxlength="255"
                required
            >

            <button type="submit" class="upload-button">
                Create Folder
            </button>
        </form>
    </div>

    <!-- Folder breadcrumb navigation -->
    <div class="card">
        <nav aria-label="Folder navigation">
            <a
                href="<?= htmlspecialchars(APP_BASE_PATH . '/dashboard', ENT_QUOTES, 'UTF-8') ?>"
                class="folder-link"
            >
                My Files
            </a>

            <?php foreach ($breadcrumbs as $crumb): ?>
                &nbsp; / &nbsp;

                <?php if ((int) $crumb['id'] === (int) $currentFolderId): ?>
                    <strong>
                        <?= htmlspecialchars($crumb['name'], ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                <?php else: ?>
                    <a
                        class="folder-link"
                        href="<?= htmlspecialchars(
                            APP_BASE_PATH . '/dashboard?folder_id=' . (int) $crumb['id'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >
                        <?= htmlspecialchars($crumb['name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- User folders list -->
    <div class="card">
        <h2>My Folders</h2>

        <?php if (empty($folders)): ?>
            <p class="muted">No folders created yet.</p>
        <?php else: ?>
            <table class="file-table">
                <thead>
                    <tr>
                        <th>Folder Name</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($folders as $folder): ?>
                        <tr>
                            <td>
                                <a
                                    class="folder-link"
                                    href="<?= htmlspecialchars(
                                        APP_BASE_PATH . '/dashboard?folder_id=' . (int) $folder['id'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >
                                    <strong>
                                        &#128193;
                                        <?= htmlspecialchars($folder['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </a>
                            </td>

                            <td>
                                <?= htmlspecialchars($folder['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <!-- Rename folder -->
                                <form
                                    action="<?= htmlspecialchars(APP_BASE_PATH . '/rename-folder', ENT_QUOTES, 'UTF-8') ?>"
                                    method="POST"
                                    class="action-form"
                                >
                                    <?= Csrf::field() ?>

                                    <input
                                        type="hidden"
                                        name="target_folder_id"
                                        value="<?= (int) $folder['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_folder_id"
                                        value="<?= $currentFolderId !== null ? (int) $currentFolderId : '' ?>"
                                    >

                                    <input
                                        type="text"
                                        name="new_name"
                                        maxlength="255"
                                        placeholder="New name"
                                        required
                                        style="width:110px;"
                                    >

                                    <button type="submit" class="upload-button">
                                        Rename
                                    </button>
                                </form>

                                <!-- Delete empty folder -->
                                <form
                                    action="<?= htmlspecialchars(APP_BASE_PATH . '/delete-folder', ENT_QUOTES, 'UTF-8') ?>"
                                    method="POST"
                                    class="action-form"
                                    onsubmit="return confirm('Delete this empty folder?');"
                                >
                                    <?= Csrf::field() ?>

                                    <input
                                        type="hidden"
                                        name="target_folder_id"
                                        value="<?= (int) $folder['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_folder_id"
                                        value="<?= $currentFolderId !== null ? (int) $currentFolderId : '' ?>"
                                    >

                                    <button type="submit" class="delete-button">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Upload file -->
    <div class="card">
        <h2>Upload File</h2>

        <form
            action="<?= htmlspecialchars(APP_BASE_PATH . '/upload', ENT_QUOTES, 'UTF-8') ?>"
            method="POST"
            enctype="multipart/form-data"
        >
            <?= Csrf::field() ?>

            <input
                type="hidden"
                name="folder_id"
                value="<?= $currentFolderId !== null ? (int) $currentFolderId : '' ?>"
            >

            <label for="file">Select a file:</label>

            <input
                type="file"
                id="file"
                name="file"
                required
            >

            <button type="submit" class="upload-button">
                Upload
            </button>
        </form>
    </div>

    <!-- Active files list -->
    <div class="card">
        <h2>My Files</h2>

        <?php if (empty($files)): ?>
            <p class="muted">No files in this folder.</p>
        <?php else: ?>
            <table class="file-table">
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($files as $file): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($file['original_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    formatFileSize((int) $file['file_size']),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($file['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <!-- Download file -->
                                <a
                                    class="download-link"
                                    href="<?= htmlspecialchars(
                                        APP_BASE_PATH . '/download?id=' . (int) $file['id'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >
                                    Download
                                </a>

                                <!-- Move file -->
                                <form
                                    action="<?= htmlspecialchars(APP_BASE_PATH . '/move-file', ENT_QUOTES, 'UTF-8') ?>"
                                    method="POST"
                                    class="action-form"
                                >
                                    <?= Csrf::field() ?>

                                    <input
                                        type="hidden"
                                        name="file_id"
                                        value="<?= (int) $file['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_folder_id"
                                        value="<?= $currentFolderId !== null ? (int) $currentFolderId : '' ?>"
                                    >

                                    <select
                                        name="destination_folder_id"
                                        class="move-select"
                                        required
                                    >
                                        <option value="">Root</option>

                                        <?php foreach (($allFolders ?? []) as $destinationFolder): ?>
                                            <option
                                                value="<?= (int) $destinationFolder['id'] ?>"
                                                <?= $currentFolderId !== null &&
                                                    (int) $destinationFolder['id'] === (int) $currentFolderId
                                                    ? 'disabled'
                                                    : '' ?>
                                            >
                                                <?= htmlspecialchars(
                                                    $destinationFolder['name'] . ' (#' . $destinationFolder['id'] . ')',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit" class="upload-button">
                                        Move
                                    </button>
                                </form>

                                <!-- Move file to trash -->
                                <form
                                    action="<?= htmlspecialchars(APP_BASE_PATH . '/delete', ENT_QUOTES, 'UTF-8') ?>"
                                    method="POST"
                                    class="action-form"
                                    onsubmit="return confirm('Move this file to trash?');"
                                >
                                    <?= Csrf::field() ?>

                                    <input
                                        type="hidden"
                                        name="file_id"
                                        value="<?= (int) $file['id'] ?>"
                                    >

                                    <button type="submit" class="delete-button">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>


</div>

</body>
</html>


