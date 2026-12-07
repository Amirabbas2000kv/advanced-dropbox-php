
<?php
$basePath = rtrim(APP_BASE_PATH, '/');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Advanced Dropbox | Cloud Storage</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f8faff;
            color: #172554;
            line-height: 1.6;
        }

        a {
            text-decoration: none;
        }

        .navbar {
            width: 100%;
            padding: 22px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            border-bottom: 1px solid #e8edf5;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 21px;
            font-weight: 800;
            color: #172554;
        }

        .brand-icon {
            width: 39px;
            height: 39px;
            border-radius: 12px;
            background: #2563eb;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .nav-links a {
            color: #475569;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: #2563eb;
        }

        .nav-button {
            background: #2563eb;
            color: white !important;
            padding: 11px 19px;
            border-radius: 9px;
        }

        .hero {
            max-width: 1200px;
            margin: 0 auto;
            padding: 95px 30px 85px;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            align-items: center;
            gap: 55px;
        }

        .hero-label {
            display: inline-block;
            background: #dbeafe;
            color: #1d4ed8;
            padding: 7px 13px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 22px;
        }

        .hero h1 {
            font-size: clamp(38px, 5vw, 59px);
            line-height: 1.13;
            letter-spacing: -2px;
            margin-bottom: 22px;
            color: #172554;
        }

        .hero h1 span {
            color: #2563eb;
        }

        .hero-description {
            color: #64748b;
            font-size: 17px;
            max-width: 540px;
            margin-bottom: 30px;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 13px;
        }

        .primary-button,
        .secondary-button {
            display: inline-block;
            padding: 14px 23px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 14px;
            transition: 0.2s;
        }

        .primary-button {
            background: #2563eb;
            color: white;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.18);
        }

        .primary-button:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .secondary-button {
            background: white;
            color: #1e40af;
            border: 1px solid #dbe4f0;
        }

        .secondary-button:hover {
            background: #eff6ff;
        }

        .hero-visual {
            min-height: 360px;
            border-radius: 25px;
            background: linear-gradient(145deg, #dbeafe, #eff6ff);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px;
            position: relative;
        }

        .cloud-card {
            width: 100%;
            max-width: 390px;
            background: white;
            padding: 27px;
            border-radius: 18px;
            box-shadow: 0 22px 55px rgba(30, 64, 175, 0.12);
        }

        .cloud-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }

        .cloud-card-header strong {
            font-size: 17px;
        }

        .cloud-status {
            color: #16a34a;
            font-size: 12px;
            font-weight: 700;
        }

        .storage-icon {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            background: #eff6ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 17px;
        }

        .cloud-card h3 {
            font-size: 19px;
            margin-bottom: 7px;
        }

        .cloud-card p {
            font-size: 13px;
            color: #64748b;
        }

        .file-preview {
            margin-top: 23px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #f8fafc;
            border-radius: 10px;
        }

        .file-symbol {
            width: 39px;
            height: 39px;
            border-radius: 9px;
            background: #dbeafe;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .file-preview strong {
            display: block;
            font-size: 12px;
        }

        .file-preview small {
            color: #94a3b8;
            font-size: 11px;
        }

        .features {
            background: white;
            padding: 80px 7%;
            text-align: center;
        }

        .section-label {
            color: #2563eb;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .features h2 {
            font-size: 34px;
            margin-bottom: 12px;
            color: #172554;
        }

        .section-description {
            color: #64748b;
            max-width: 570px;
            margin: 0 auto;
        }

        .feature-grid {
            max-width: 1100px;
            margin: 48px auto 0;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            text-align: left;
        }

        .feature-card {
            padding: 28px;
            border: 1px solid #e8edf5;
            border-radius: 15px;
            background: white;
            transition: 0.2s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.06);
        }

        .feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            background: #eff6ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 17px;
            margin-bottom: 9px;
        }

        .feature-card p {
            color: #64748b;
            font-size: 14px;
        }

        .cta {
            max-width: 1100px;
            margin: 75px auto;
            padding: 55px 25px;
            border-radius: 20px;
            background: #1e40af;
            color: white;
            text-align: center;
        }

        .cta h2 {
            font-size: 31px;
            margin-bottom: 12px;
        }

        .cta p {
            color: #dbeafe;
            margin-bottom: 25px;
        }

        .cta a {
            display: inline-block;
            background: white;
            color: #1d4ed8;
            padding: 13px 23px;
            border-radius: 9px;
            font-weight: 700;
        }

        footer {
            padding: 27px 7%;
            text-align: center;
            color: #94a3b8;
            border-top: 1px solid #e8edf5;
            font-size: 13px;
        }

        @media (max-width: 850px) {
            .hero {
                grid-template-columns: 1fr;
                padding-top: 65px;
            }

            .hero-visual {
                min-height: 320px;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 550px) {
            .navbar {
                padding: 17px 5%;
            }

            .brand {
                font-size: 17px;
            }

            .nav-links {
                gap: 12px;
            }

            .nav-links a {
                font-size: 12px;
            }

            .nav-button {
                padding: 9px 12px;
            }

            .hero {
                padding: 55px 20px;
            }

            .hero h1 {
                font-size: 39px;
            }

            .hero-description {
                font-size: 15px;
            }

            .hero-visual {
                padding: 17px;
                min-height: 290px;
            }

            .features {
                padding: 60px 20px;
            }

            .features h2,
            .cta h2 {
                font-size: 27px;
            }

            .cta {
                margin: 45px 15px;
                padding: 40px 20px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">

        <a href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>"
           class="brand">
            <span class="brand-icon">☁</span>
            Advanced Dropbox
        </a>

        <div class="nav-links">
            <a href="#features">Features</a>

            <a href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/login">
                Login
            </a>

            <a class="nav-button"
               href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/register">
                Get Started
            </a>
        </div>

    </nav>

    <main>

        <section class="hero">

            <div class="hero-content">

                <span class="hero-label">
                    YOUR PERSONAL CLOUD STORAGE
                </span>

                <h1>
                    Your files.<br>
                    Your space.<br>
                    <span>Under control.</span>
                </h1>

                <p class="hero-description">
                    Store, organize and access your files through a
                    simple and secure cloud storage platform.
                    Keep your digital workspace organized and accessible.
                </p>

                <div class="hero-actions">

                    <a class="primary-button"
                       href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/register">
                        Create Free Account
                    </a>

                    <a class="secondary-button"
                       href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/login">
                        Sign In
                    </a>

                </div>

            </div>

            <div class="hero-visual">

                <div class="cloud-card">

                    <div class="cloud-card-header">
                        <strong>My Cloud Storage</strong>
                        <span class="cloud-status">● Available</span>
                    </div>

                    <div class="storage-icon">☁</div>

                    <h3>Your digital workspace</h3>

                    <p>
                        Keep your files organized in one place.
                    </p>

                    <div class="file-preview">
                        <div class="file-symbol">📄</div>
                        <div>
                            <strong>My Documents</strong>
                            <small>Private file storage</small>
                        </div>
                    </div>

                    <div class="file-preview">
                        <div class="file-symbol">📁</div>
                        <div>
                            <strong>My Projects</strong>
                            <small>Organized workspace</small>
                        </div>
                    </div>

                </div>

            </div>

        </section>

        <section class="features" id="features">

            <div class="section-label">PLATFORM FEATURES</div>

            <h2>Everything in one place</h2>

            <p class="section-description">
                Manage your digital files with practical tools
                designed to make file storage easier.
            </p>

            <div class="feature-grid">

                <article class="feature-card">
                    <div class="feature-icon">⬆</div>
                    <h3>Easy File Upload</h3>
                    <p>
                        Upload your files and keep them available
                        in your personal storage space.
                    </p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3>Private File Access</h3>
                    <p>
                        Access your own files through authenticated
                        accounts and ownership checks.
                    </p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon">♻</div>
                    <h3>Trash and Restore</h3>
                    <p>
                        Restore deleted files or permanently remove
                        files you no longer need.
                    </p>
                </article>

            </div>

        </section>

        <section class="cta">

            <h2>Ready to organize your files?</h2>

            <p>
                Create your account and start using Advanced Dropbox.
            </p>

            <a href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/register">
                Get Started Now
            </a>

        </section>

    </main>

    <footer>
        © <?= date('Y') ?> Advanced Dropbox. All rights reserved.
    </footer>

</body>
</html>
