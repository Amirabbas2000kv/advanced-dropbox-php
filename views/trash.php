
<?php

// Convert file size into a readable format
function formatTrashFileSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }

    if ($bytes < 1048576) {
        return round($bytes / 1024, 2) . ' KB';
    }

    if ($bytes < 1073741824) {
        return round($bytes / 1048576, 2) . ' MB';
    }

    return round($bytes / 1073741824, 2) . ' GB';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trash | Advanced Dropbox</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 40px 20px;
            background: #f5f7fb;
            color: #1f2937;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .subtitle {
            color: #6b7280;
            margin: 0;
        }

        .back-link {
            display: inline-block;
            padding: 10px 16px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .file-list {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
        }

        .file-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 90px 190px 180px;
            gap: 15px;
            align-items: center;
            padding: 18px 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .file-row:last-child {
            border-bottom: none;
        }

        .file-name {
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .file-meta {
            color: #6b7280;
            font-size: 13px;
            margin-top: 6px;
        }

        .file-size,
        .file-date {
            color: #6b7280;
            font-size: 13px;
        }

        .file-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .file-actions form {
            margin: 0;
        }

        .restore-button,
        .permanent-delete-button {
            width: 100%;
            border: none;
            color: white;
            padding: 9px 12px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .restore-button {
            background: #16a34a;
        }

        .restore-button:hover {
            background: #15803d;
        }

        .permanent-delete-button {
            background: #dc2626;
        }

        .permanent-delete-button:hover {
            background: #b91c1c;
        }

        .notice {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .notice.success {
            background: #dcfce7;
            color: #166534;
        }

        .notice.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty-state {
            text-align: center;
            padding: 65px 20px;
            color: #6b7280;
        }

        .empty-state h2 {
            color: #374151;
            margin-bottom: 8px;
        }

        @media (max-width: 750px) {
            body {
                padding: 25px 12px;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .file-row {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .file-actions {
                max-width: 220px;
            }
        }
    </style>
</head>

<body>
    <main class="container">

        <header class="header">
            <div>
                <h1>Trash</h1>
                <p class="subtitle">
                    Deleted files are stored here until permanently removed.
                </p>
            </div>

            <a class="back-link"
               href="<?= htmlspecialchars(APP_BASE_PATH, ENT_QUOTES, 'UTF-8') ?>/dashboard">
                Back to Dashboard
            </a>
        </header>

        <?php if (!empty($trashMessage)): ?>
            <div class="notice <?= !empty($trashSuccess) ? 'success' : 'error' ?>">
                <?= htmlspecialchars($trashMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="file-list">

            <?php if (empty($files)): ?>

                <div class="empty-state">
                    <h2>Your trash is empty</h2>
                    <p>Deleted files will appear here.</p>
                </div>

            <?php else: ?>

                <?php foreach ($files as $file): ?>

                    <article class="file-row">

                        <div>
                            <div class="file-name">
                                <?= htmlspecialchars(
                                    $file['original_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </div>

                            <div class="file-meta">
                                <?= htmlspecialchars(
                                    $file['mime_type'] ?? 'Unknown type',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </div>
                        </div>

                        <div class="file-size">
                            <?= formatTrashFileSize((int) $file['file_size']) ?>
                        </div>

                        <div class="file-actions">

                            <!-- Restore file form -->
                            <form method="POST"
                                  action="<?= htmlspecialchars(APP_BASE_PATH, ENT_QUOTES, 'UTF-8') ?>/restore"
                                  onsubmit="return confirm('Restore this file?');">

                                <?= Csrf::field() ?>

                                <input type="hidden"
                                       name="file_id"
                                       value="<?= (int) $file['id'] ?>">

                                <button type="submit" class="restore-button">
                                    Restore
                                </button>
                            </form>

                            <!-- Permanently delete file form -->
                            <form method="POST"
                                  action="<?= htmlspecialchars(APP_BASE_PATH, ENT_QUOTES, 'UTF-8') ?>/permanent-delete"
                                  onsubmit="return confirm('WARNING: This file will be permanently deleted and cannot be recovered. Continue?');">

                                <?= Csrf::field() ?>

                                <input type="hidden"
                                       name="file_id"
                                       value="<?= (int) $file['id'] ?>">

                                <button type="submit" class="permanent-delete-button">
                                    Delete Permanently
                                </button>
                            </form>

                        </div>

                        <div class="file-date">
                            Deleted:
                            <?= htmlspecialchars(
                                $file['updated_at'] ?? $file['created_at'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </main>
</body>
</html>