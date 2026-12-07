
<?php
$errors = $errors ?? [];
$old = $old ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Advanced Dropbox</title>
</head>
<body>

    <h1>Advanced Dropbox</h1>
    <h2>Create Your Account</h2>

    <?php foreach ($errors as $error): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endforeach; ?>

    <form action="<?= htmlspecialchars(APP_BASE_PATH . '/register', ENT_QUOTES, 'UTF-8') ?>" method="POST">

        <?= Csrf::field() ?>

        <div>
            <label>Full Name</label>
            <input
                type="text"
                name="name"
                maxlength="100"
                value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </div>

        <div>
            <label>Email Address</label>
            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </div>

        <div>
            <label>Password</label>
            <input
                type="password"
                name="password"
                minlength="8"
                required
            >
        </div>

        <div>
            <label>Confirm Password</label>
            <input
                type="password"
                name="password_confirmation"
                minlength="8"
                required
            >
        </div>

        <button type="submit">Create Account</button>

    </form>

    <p>
        Already have an account?
        <a href="<?= htmlspecialchars(APP_BASE_PATH . '/login', ENT_QUOTES, 'UTF-8') ?>">
            Login
        </a>
    </p>

</body>
</html>