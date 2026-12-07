<?php
$csrfToken = Csrf::token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared Links - Advanced Dropbox</title>
    <link rel="stylesheet" href="<?= APP_BASE_PATH ?>/assets/css/style.css">
</head>
<body>

<div class="container">
    <header>
        <h1>Shared Links</h1>
        <a href="<?= APP_BASE_PATH ?>/dashboard">Back to Dashboard</a>
    </header>

    <?php if (!empty($shareMessage)): ?>
        <div class="alert">
            <?= htmlspecialchars($shareMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($shareCreatedUrl)): ?>
        <section class="card">
            <h2>Your New Sharing Link</h2>
            <p>Copy this link. It will not be displayed again.</p>

            <input
                type="text"
                value="<?= htmlspecialchars($shareCreatedUrl, ENT_QUOTES, 'UTF-8') ?>"
                readonly
                id="createdShareLink"
            >

            <button
                type="button"
                onclick="copyShareLink()"
            >
                Copy Link
            </button>
        </section>
    <?php endif; ?>

    <section class="card">
        <h2>Create a Sharing Link</h2>

        <?php if (empty($files)): ?>
            <p>You don't have any active files to share.</p>
        <?php else: ?>
            <form method="POST" action="<?= APP_BASE_PATH ?>/shares/create">

                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="file_id">Select File</label>
                <select name="file_id" id="file_id" required>
                    <?php foreach ($files as $file): ?>
                        <option value="<?= (int) $file['id'] ?>">
                            <?= htmlspecialchars($file['original_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="permission">Permission</label>
                <select name="permission" id="permission">
                    <option value="download">View and Download</option>
                    <option value="view">View Only</option>
                </select>

                <label for="expires_in">Link Expiration</label>
                <select name="expires_in" id="expires_in">
                    <option value="1">1 Day</option>
                    <option value="7" selected>7 Days</option>
                    <option value="30">30 Days</option>
                    <option value="0">Never Expires</option>
                </select>

                <button type="submit">Create Sharing Link</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Your Sharing Links</h2>

        <?php if (empty($shares)): ?>
            <p>You haven't created any sharing links yet.</p>
        <?php else: ?>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Permission</th>
                            <th>Expires At</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($shares as $share): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($share['original_name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(ucfirst($share['permission']), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= $share['expires_at']
                                        ? htmlspecialchars($share['expires_at'], ENT_QUOTES, 'UTF-8')
                                        : 'Never' ?>
                                </td>

                                <td>
                                    <?php if (!(int) $share['is_active']): ?>
                                        Revoked
                                    <?php elseif (!empty($share['is_deleted'])): ?>
                                        File in Trash
                                    <?php elseif (
                                        !empty($share['expires_at']) &&
                                        strtotime($share['expires_at']) <= time()
                                    ): ?>
                                        Expired
                                    <?php else: ?>
                                        Active
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($share['created_at'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?php if (
                                        (int) $share['is_active'] &&
                                        empty($share['is_deleted']) &&
                                        (
                                            empty($share['expires_at']) ||
                                            strtotime($share['expires_at']) > time()
                                        )
                                    ): ?>
                                        <form
                                            method="POST"
                                            action="<?= APP_BASE_PATH ?>/shares/revoke"
                                            onsubmit="return confirm('Revoke this sharing link?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="_csrf_token"
                                                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="share_id"
                                                value="<?= (int) $share['id'] ?>"
                                            >

                                            <button type="submit">
                                                Revoke
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </section>
</div>

<script>
function copyShareLink() {
    const input = document.getElementById('createdShareLink');

    input.select();
    input.setSelectionRange(0, 99999);

    navigator.clipboard.writeText(input.value)
        .then(() => alert('Sharing link copied successfully.'))
        .catch(() => alert('Could not copy the link. Please copy it manually.'));
}
</script>

</body>
</html>