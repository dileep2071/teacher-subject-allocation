# AllocEdu Installation Guide

## 1. Requirements

- PHP **8.1 or newer** (PHP 8.4 tested)
- MySQL 8+ or MariaDB 10.4+ (MariaDB 11.8 tested)
- PHP extensions: `pdo`, `pdo_mysql`, `session`, `fileinfo`
- Apache with `mod_rewrite` recommended, or PHP's built-in local server
- A modern browser; no internet connection is needed after installation

XAMPP is the simplest Windows option because it supplies Apache, PHP, MySQL/MariaDB, and phpMyAdmin together.

## 2. Windows / XAMPP installation

1. Install and open **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.
3. Copy the entire `teacher-subject-allocation` folder to:

   ```text
   C:\xampp\htdocs\teacher-subject-allocation
   ```

4. Open **http://localhost/phpmyadmin**, select the SQL tab, and import/run `database/schema.sql`. The script creates the `teacher_allocation` database and demo records.

   Alternative Command Prompt method from the project folder:

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```

   If your MySQL root account has a password, add `-p` and enter it when prompted.

5. Open `config/database.php`. The default XAMPP values are usually:

   ```php
   host = 127.0.0.1
   port = 3306
   name = teacher_allocation
   user = root
   pass = ''
   ```

   Change them if your local MySQL uses a different port or password. You can instead set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` environment variables.

6. Visit:

   ```text
   http://localhost/teacher-subject-allocation/public/
   ```

   The convenience URL `http://localhost/teacher-subject-allocation/` also redirects to the public entry point.

7. Sign in with `admin@allocedu.local` / `Admin@123` or `teacher@example.com` / `Teacher@123`.

### Recommended Apache production layout

For a real deployment, make **`public/` the virtual-host document root**, not the project root. This prevents direct web requests to configuration, SQL, documentation, and storage files.

Example Apache virtual host (adjust paths):

```apache
<VirtualHost *:80>
    ServerName allocedu.local
    DocumentRoot "/var/www/teacher-subject-allocation/public"
    <Directory "/var/www/teacher-subject-allocation/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Use HTTPS outside a trusted local demonstration machine.

## 3. Linux / macOS installation

1. Install PHP 8.1+, MySQL/MariaDB, and the PHP MySQL/fileinfo extensions using your system package manager.
2. Place the project in your web directory and import the schema:

   ```bash
   mysql -u root -p < database/schema.sql
   ```

3. Configure `config/database.php` or the `DB_*` environment variables.
4. Make local runtime storage writable by the web-server user. Example for a dedicated development machine:

   ```bash
   chmod -R 775 storage
   # If required, replace www-data with your web-server account:
   sudo chown -R www-data:www-data storage
   ```

5. Serve `public/` through Apache/Nginx, or use the built-in server below.

## 4. PHP built-in local server

From the project folder, with MySQL running:

```bash
php -S localhost:8000 -t public
```

Open **http://localhost:8000/**. Helper scripts are also included:

- Windows: double-click `scripts\start_local.bat`, or run it from Command Prompt.
- Linux/macOS: `sh scripts/start_local.sh`.

The built-in server is intended for local development and demonstration, not production.

## 5. Requirement check

Run from the project folder:

```bash
php scripts/check_requirements.php
```

Or use `scripts\check_requirements.bat` on Windows and `sh scripts/check_requirements.sh` on Linux/macOS.

The checker verifies PHP version, required extensions, writable storage, database connectivity, and required AllocEdu tables.

## 6. Initial academic setup

The schema includes demonstration departments, users, subjects, classes, allocations, and academic years. It marks **2026-2027** as the current demo year. After signing in as administrator:

1. Open **Manage → Academic years** and select the appropriate current year.
2. Review **Teachers**, **Subjects**, **Classes**, and **Departments**.
3. Set each teacher's maximum weekly periods.
4. Change all demo passwords and institution/support settings.
5. Review the sample pending request before approving or rejecting it.

Teacher self-registration always creates a **pending** account. An administrator must activate it before login.

## 7. Database environment variables

Instead of editing the configuration file, these variables are supported:

```text
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=teacher_allocation
DB_USER=allocedu_app
DB_PASS=your-local-password
APP_DEBUG=false
```

For a production database, import as an administrator and then give the application a least-privilege user with only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `teacher_allocation.*`. Do not use the MySQL root account for a public deployment.

## 8. Backup and reset

- Back up the `teacher_allocation` database before upgrades or demonstration resets.
- Back up `storage/uploads/avatars` if profile photos matter.
- `database/schema.sql` **drops and recreates all application tables**. Reimporting erases registered users, allocations, messages, logs, notifications, and settings changes.
- Runtime sessions and logs are not part of the clean source ZIP.

## Troubleshooting

### “Database connection failed”

- Confirm MySQL is running and the port is correct (XAMPP commonly uses `3306`).
- Import `database/schema.sql` and verify the database name is `teacher_allocation`.
- Check username/password in `config/database.php` or the `DB_*` variables.
- Run the requirement checker for a direct connection result.

### Page loads without CSS or JavaScript

- Open the `/public/` URL so relative `assets/...` paths resolve correctly.
- Confirm `public/assets/css/app.css`, `public/assets/js/app.js`, and `public/assets/img/logo.svg` exist.
- If using a virtual host, confirm its document root is the project's `public` directory.

### HTTP 419 / “session expired”

Refresh the page and retry. Confirm browser cookies are enabled and `storage/sessions` is writable. CSRF tokens are intentionally required on every state-changing POST.

### Pending or blocked sign-in message

This is expected account protection. Ask an administrator to review the teacher under **Admin → Teachers**. Pending and blocked users cannot sign in.

### Allocation validation error

Read the exact message. Common causes are cross-department choices, duplicate work, insufficient teacher capacity, full subject coverage, an inactive record, or a completed academic year. Approval runs the checks again.

### Blank page or HTTP 500

Inspect `storage/logs/php-error.log` and web-server logs. Run native lint and requirements:

```bash
php -l public/index.php
php scripts/check_requirements.php
```

`APP_DEBUG` is false by default. It may be enabled temporarily on a trusted local development machine, but should remain false in production.

### Profile photo will not upload

Use a genuine JPG, PNG, or WebP image below 2 MB. Renaming a text file to `.png` is not sufficient; the server checks MIME content. Confirm `storage/uploads/avatars` is writable.

### Mobile table columns are off-screen

Wide registers intentionally scroll **inside their card**. Swipe the table horizontally; the page itself should not expand or overlap other content.
