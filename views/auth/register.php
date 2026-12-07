<?php
$errors = $errors ?? [];
$old = $old ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1120">
    <title>Create Account - Advanced Dropbox</title>

    <style>
        /* تنظیمات پایه صفحه */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            background:
                radial-gradient(circle at 15% 20%, rgba(59,130,246,.20), transparent 35%),
                radial-gradient(circle at 85% 80%, rgba(139,92,246,.18), transparent 35%),
                #0b1120;
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 18px;
        }

        /* قاب اصلی فرم ثبت‌نام */
        .auth-container {
            width: 100%;
            max-width: 460px;
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            font-size: 28px;
            font-weight: bold;
            box-shadow: 0 10px 35px rgba(59,130,246,.25);
        }

        .brand h1 {
            font-size: 27px;
            letter-spacing: -.7px;
        }

        .brand p {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 8px;
        }

        /* کارت اصلی */
        .auth-card {
            background: rgba(17, 27, 46, .92);
            border: 1px solid rgba(148,163,184,.16);
            border-radius: 22px;
            padding: 36px;
            box-shadow: 0 25px 70px rgba(0,0,0,.35);
            backdrop-filter: blur(16px);
        }

        .card-heading {
            margin-bottom: 27px;
        }

        .card-heading h2 {
            font-size: 25px;
            margin-bottom: 9px;
        }

        .card-heading p {
            color: #94a3b8;
            font-size: 14px;
            line-height: 1.6;
        }

        /* نمایش خطاهای ثبت‌نام */
        .error-box {
            background: rgba(239,68,68,.10);
            border: 1px solid rgba(239,68,68,.35);
            color: #fca5a5;
            border-radius: 10px;
            padding: 13px 15px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.7;
        }

        .error-box p + p {
            margin-top: 5px;
        }

        /* فیلدهای فرم */
        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-size: 13px;
            font-weight: 600;
            color: #cbd5e1;
        }

        .form-group input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid #334155;
            outline: none;
            background: #0f172a;
            color: #f8fafc;
            font-size: 14px;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-group input::placeholder {
            color: #64748b;
        }

        .form-group input:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(59,130,246,.15);
        }

        /* دکمه ثبت‌نام */
        .submit-button {
            width: 100%;
            height: 50px;
            margin-top: 8px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: transform .2s, box-shadow .2s;
        }

        .submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(59,130,246,.25);
        }

        .submit-button:active {
            transform: translateY(0);
        }

        /* لینک ورود */
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #94a3b8;
            font-size: 13px;
        }

        .login-link a {
            color: #60a5fa;
            text-decoration: none;
            font-weight: bold;
            margin-left: 4px;
        }

        .login-link a:hover {
            color: #93c5fd;
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            margin-top: 22px;
            color: #64748b;
            font-size: 11px;
        }

        /* سازگاری با نمایشگرهای کوچک */
        @media (max-width: 480px) {
            .auth-card {
                padding: 27px 21px;
            }

            .brand h1 {
                font-size: 24px;
            }

            .card-heading h2 {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>

    <main class="auth-container">

        <header class="brand">
            <div class="brand-icon">D</div>
            <h1>Advanced Dropbox</h1>
            <p>Your files. Your space. Your control.</p>
        </header>

        <section class="auth-card">

            <div class="card-heading">
                <h2>Create Account</h2>
                <p>Join Advanced Dropbox and manage your files securely.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="error-box" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form
                action="<?= htmlspecialchars(APP_BASE_PATH . '/register', ENT_QUOTES, 'UTF-8') ?>"
                method="POST"
            >

                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="100"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        placeholder="At least 8 characters"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        minlength="8"
                        placeholder="Repeat your password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="submit-button">
                    Create Account
                </button>

            </form>

            <div class="login-link">
                Already have an account?
                <a href="<?= htmlspecialchars(APP_BASE_PATH . '/login', ENT_QUOTES, 'UTF-8') ?>">
                    Login
                </a>
            </div>

        </section>

        <footer class="footer">
            Advanced Dropbox &copy; <?= date('Y') ?>. All rights reserved.
        </footer>

    </main>

</body>
</html>