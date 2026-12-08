# Portable installer (copy and run)

This folder builds **BarangaySystem-portable.zip**: one folder that holds the app,
PHP 8.3, MariaDB 11.4 LTS and a small launcher. Copy it to any 64-bit Windows 10/11
PC and double-click `START.bat`. No XAMPP, no MAMP, no setup wizard.

## Getting the zip

**Easiest: download it from GitHub.** Every change to the app or installer pushed to `main`
builds and tests the package on a clean Windows machine. To build one on demand, open
**Actions → Portable package → Run workflow**. Downloads stay available for 90 days.

1. Open the repository's **Actions** tab, then the latest **Portable package** run.
2. Under **Artifacts**, download **BarangaySystem-portable**, and unzip it once (GitHub wraps
   it in an extra zip).

To publish a permanent download link, push a tag such as `v1.0`; the zip is attached to
that GitHub Release.

**Or build it yourself** on any Windows PC with internet:

```powershell
powershell -ExecutionPolicy Bypass -File installer\build-portable.ps1
```

The result is in `dist\BarangaySystem\` and `dist\BarangaySystem-portable.zip`.

## Installing on the barangay PC

1. Unzip to a short path, for example `C:\BarangaySystem`.
2. Double-click `START.bat`. The first start creates the database (about a minute).
   If Windows asks to install Microsoft Visual C++, allow it.
3. The browser opens `http://localhost:8080/`. Log in with `admin` / `admin123` and change the
   password immediately.

`READ-ME-FIRST.txt` inside the package has the same steps for office staff, plus backups and moving
to a new PC.

## Moving data from an old XAMPP/MAMP install

1. On the old install: **Backup → Download backup** in the app (or phpMyAdmin export of `barangay_db`).
2. On the new PC: run `START.bat` once, then drag the `.sql` file onto `IMPORT-BACKUP.bat`.
   A safety copy of the current data goes to `data\backups\` first.
3. Copy the old `barangay-system\assets\uploads\*` into `app\assets\uploads\`.

## What is in the package

```
BarangaySystem\
  START.bat  STOP.bat  IMPORT-BACKUP.bat  settings.ini  READ-ME-FIRST.txt
  app\        the barangay-system code (without tests and dev files)
  system\     php\, mariadb\, launcher.ps1, router.php, php.ini.template, vc_redist.x64.exe
  data\       created on first start: database, sessions, logs, backups
```

How it works:

- MariaDB runs from `system\mariadb` on port 3307, listening on this PC only, with its
  data in `data\mysql`. Passwords are generated on first start and kept in `data\secrets.ini`;
  the app connects as a dedicated `barangay_app` user through a generated `app\config\local.php`.
- PHP's built-in web server serves `app\` on port 8080. `router.php` only lets the browser reach
  `index.php` and files under `assets\` (no `.php` files there), so `sql\`, `config\` and the
  views cannot be downloaded directly.
- Everything uses paths relative to the folder, so the folder can be moved or copied to another
  PC (stop it first with `STOP.bat`).
- `settings.ini` changes ports and can open the system to other PCs on the network (`ALLOW_LAN=yes`).
  PHP's built-in server handles one request at a time, which is fine for one office PC and a few
  users; for heavier network use, run it under Apache instead.

## Updating to a newer version of the app

Run `STOP.bat`, then replace the `app\` folder with the new one **but keep** `app\assets\uploads\`.
Leave `data\` alone. If the update changes the database tables, apply the change with a SQL file
through `IMPORT-BACKUP.bat` only if it is written to be run on existing data.
