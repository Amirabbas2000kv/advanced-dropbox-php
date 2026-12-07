
<?php

/**
 * Convert internal activity action codes into readable labels.
 */
function activityLabel(string $action): string
{
    $labels = [
        'share_created' => 'Sharing Link Created',
        'share_revoked' => 'Sharing Link Revoked',

        'file_uploaded' => 'File Uploaded',
        'file_downloaded' => 'File Downloaded',
        'file_deleted' => 'File Moved to Trash',
        'file_restored' => 'File Restored',
        'file_permanently_deleted' => 'File Permanently Deleted',
        'file_moved' => 'File Moved',

        'folder_created' => 'Folder Created',
        'folder_renamed' => 'Folder Renamed',
        'folder_deleted' => 'Folder Deleted'
    ];

    return $labels[$action] ?? ucwords(str_replace('_', ' ', $action));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity History - Advanced Dropbox</title>
    <link rel="stylesheet" href="<?= APP_BASE_PATH ?>/assets/css/style.css">
</head>
<body>

<div class="container">

    <header>
        <h1>Activity History</h1>
        <a href="<?= APP_BASE_PATH ?>/dashboard">Back to Dashboard</a>
    </header>

    <section class="card">
        <h2>Recent Activities</h2>

        <p>Showing your latest 100 account activities.</p>

        <?php if (empty($activities)): ?>

            <p>No activities have been recorded yet.</p>

        <?php else: ?>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars(
                                        activityLabel($activity['action']),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $activity['description'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $activity['ip_address'] ?? 'Unknown',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $activity['created_at'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

</div>

</body>
</html>