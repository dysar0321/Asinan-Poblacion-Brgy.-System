# Asinan Poblacion Barangay System

Offline records system for Barangay Asinan Poblacion: residents, households,
certificates, reports, backups and user accounts. Plain PHP 8 + MySQL/MariaDB,
no internet or CDN needed.

## Setup (XAMPP)

1. Copy the `barangay-system` folder into `htdocs`.
2. In phpMyAdmin, create the database `barangay_db` and import `sql/schema.sql`.
3. Open `http://localhost/barangay-system/`.

Database settings can be overridden in `config/local.php` (not committed).
The portable Windows package writes this file for you.

## First login

Username `admin`, password `admin123`. You must choose a new password on the
first login. Admins can add staff accounts under **Users**.

## Upgrading from the old version

Just replace the files. On first load the app upgrades the database by itself
(new columns, certificate numbers per year, activity log). Existing residents,
households, certificates and old `.sql` backups keep working.

## Backups

- **Backup** page downloads a `.zip` with the database and uploaded images.
- A daily automatic backup is kept in `storage/backups` (last 14), and can be
  copied to a second folder such as a USB drive (set in Backup page).
- Restore accepts the new `.zip` or an old `.sql`. A safety backup is taken
  first, and if anything fails nothing is changed.

## Tests

```
composer install
vendor/bin/phpunit
```

Tests use a separate `barangay_test` database.
