# Advanced Dropbox

A PHP and MySQL-based cloud file management application.

## Features

- User registration, login, and logout
- Secure file uploads and downloads
- Folder creation and file organization
- File moving and management
- Trash, restore, and permanent deletion
- Secure file-sharing links
- Share permissions and expiration
- User activity logs
- Session and CSRF protection
- Private file storage

## Technology Stack

- PHP 8+
- MySQL / MariaDB
- PDO
- HTML, CSS, JavaScript
- Apache

## Local Installation

1. Install XAMPP.
2. Create a database named `advanced_dropbox`.
3. Import the SQL schema from the `database` directory.
4. Create `config/database.local.php` using the example configuration.
5. Configure the private storage directory.
6. Start Apache and MySQL.
7. Open `http://localhost/advanced-dropbox/`.

## Database Configuration

Create `config/database.local.php`:

    <?php
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'advanced_dropbox');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_CHARSET', 'utf8mb4');

Never commit local database credentials.

## Production Deployment

Before deployment:

- Set `APP_ENV` to `production`.
- Disable `APP_DEBUG`.
- Use a dedicated database user with a strong password.
- Configure private storage outside the public web root.
- Enable HTTPS.
- Configure the production database and storage paths.
- Review Apache rewrite rules and file permissions.

## Security

This project includes application-level security measures such as prepared database statements, CSRF protection, session handling, ownership checks, and private file storage.

It has not been independently certified or subjected to a complete professional penetration test.

## License

All rights reserved unless otherwise specified.
