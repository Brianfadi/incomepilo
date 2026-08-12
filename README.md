# IncomePilo.one

A PHP-powered reward/earnings platform (Paid-To-Click, shortlinks, offerwalls, tasks, daily check-in, spin wheel, and referral bonuses) with a full admin dashboard.

## Features

- **User accounts** – registration, login, email verification, password reset
- **Earning methods** – Paid-To-Click (PTC) ads, shortlinks, offerwalls, tasks, daily check-in, spin wheel
- **Wallet system** – main balance, pending balance, referral balance, bonus balance
- **Referral program** – invite links, referral bonuses, active-referral tracking
- **Transactions** – earnings history and withdrawals
- **Notifications** – in-app announcements and per-user notifications
- **Admin dashboard** – manage users, PTC ads, shortlinks, offerwalls, tasks, banners, spin rewards, announcements, withdrawals, reports, and site settings
- **Security** – CSRF protection, prepared statements, session management, `.htaccess` hardening (blocks direct access to `core/`, `config/`, `includes/`, raw SQL/log files, and PHP inside `uploads/`)

## Requirements

- PHP 7.4+ (recommended PHP 8.x)
- MySQL 5.7+ / MariaDB 10+
- Apache with `mod_rewrite` (XAMPP/LAMP/WAMP works)

## Installation

1. Copy the project folder into your web root (e.g. `htdocs/IncomePilo`).
2. Create a MySQL database (e.g. `incomepilo`) and import `install/database.sql`.
3. Configure your database and site settings in `config/database.php`.
4. Open the site in your browser. If the installer has not been run yet, use `install/index.php` to complete setup.
5. Ensure `logs/` is writable by the web server.

## Project structure

```
IncomePilo/
├── admin/            # Admin dashboard pages
├── api/              # JSON API endpoints
├── assets/           # CSS, JS, images
├── config/           # Database & site configuration
├── core/             # Core classes (Auth, Database, Wallet, Session, CSRF, ...)
├── install/          # Installer & database schema
├── logs/             # Application logs
├── pages/            # Front-end pages
├── uploads/          # User-uploaded files (e.g. withdrawal proofs)
└── index.php         # Front controller / entry point
```

## Default credentials

Default admin credentials (if created via the installer) are stored in the database. **Change them immediately after installation.**

## License

Proprietary. All rights reserved.
