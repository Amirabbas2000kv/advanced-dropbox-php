<?php
$errors = $errors ?? [];
$old = $old ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Advanced Dropbox</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(APP_BASE_PATH . '/assets/css/style.css', ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="auth-page">

    <main class="auth-card">
        <a class="auth-brand" href="<?= htmlspecialchars(APP_BASE_PATH . '/', ENT_QUOTES, 'UTF-8') ?>">
            <span class="auth-brand-icon">☁</span>
            <span>Advanced Dropbox</span>
        </a>

        <h1>Welcome Back</h1>
        <p class="auth-subtitle">Sign in to access your personal cloud storage.</p>

        <?php foreach ($errors as $error): ?>
            <div class="auth-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endforeach; ?>

        <form action="<?= htmlspecialchars(APP_BASE_PATH . '/login', ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <?= Csrf::field() ?>

            <div class="auth-field">
                <label for="email">Email Address</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="you@example.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button class="auth-submit" type="submit">Sign In</button>
        </form>

        <p class="auth-footer">
            Don't have an account?
            <a href="<?= htmlspecialchars(APP_BASE_PATH . '/register', ENT_QUOTES, 'UTF-8') ?>">Create Account</a>
        </p>
    </main>

</body>
</html>
