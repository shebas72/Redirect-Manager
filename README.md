# Redirect Manager

The application runs on Laravel with the existing SQLite database.

## Local setup

Requirements: PHP 8.3+ with PDO SQLite, Composer, and Apache with rewrite enabled (or PHP's built-in server).

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
```

If `.env` already exists, keep its existing `APP_KEY` instead of copying the example over it.

The web document root is `public/`. Laravel uses the existing `data/links.sqlite` file, so current redirect and admin records are reused. The initial migration detects the legacy tables and leaves their schema and data intact. The original custom PHP files are retained under `legacy/` for reference; they are no longer used by the app. The storage link exposes uploaded application icons from the public disk.

To create or restore an administrator, run:

```powershell
php artisan admin:create admin@example.com "Administrator"
```

The command prompts for a password. Admins are required to change it after signing in.

Deployments should point the web server at the repository's `public/` directory, keep `data/links.sqlite` writable by PHP, and set a private production `.env` with a unique `APP_KEY` and `APP_DEBUG=false`.
