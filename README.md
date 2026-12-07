# library-management-system

A web-based Library Management System built with PHP and MySQL.

## Requirements

- XAMPP or another PHP and MySQL environment
- PHP 7.4 or newer
- MySQL 5.7+ or MariaDB 10.2+
- The PHP `mysqli` extension

## Database setup

1. Start Apache and MySQL from the XAMPP control panel.
2. Open phpMyAdmin at `http://localhost/phpmyadmin`.
3. Import [database/schema.sql](database/schema.sql).

The SQL file creates the `library_db` database and all required tables:

- `admins`
- `admin_invites`
- `books`
- `students`
- `borrowings`
- `borrowed`

The first administrator created through [setup_admin.php](setup_admin.php) is a
Super Admin. Accounts registered from invitation codes are Regular Managers by
default.

## Administrator roles

Super Admins can generate administrator invitations and change administrator roles.
Regular Managers can use the library-management features but cannot access the
administrator-management page. At least one Super Admin must remain.

For an existing database, import:

```text
database/update_admin_roles.sql
```

This migration sets existing accounts to Regular Manager, then promotes the
`Mark Ian` account to Super Admin.

## Database connection

For local XAMPP development, [db.php](db.php) uses:

- Host: `localhost`
- Username: `root`
- Password: empty
- Database: `library_db`

To use different credentials, copy [db.example.php](db.example.php) to `db.php` and update the values.

## Running the project

Place the project inside XAMPP's web root, for example:

```text
C:\xampp\htdocs\library_system
```

Then open:

```text
http://localhost/library_system/login.php
```

## Administrator setup

A new installation has no administrator accounts. Open the login page and use the
**Create the first administrator** link shown when the administrator table is empty.

[setup_admin.php](setup_admin.php) creates only the first account and automatically
redirects back to login after an administrator exists. After logging in, use the
administrator management page to generate invitation codes for additional accounts.

## Login rate limiting

The login page records failed attempts in `login_attempts`. Five failures from the same
username or IP address trigger a 15-minute lockout.

For an existing database, import:

```text
database/update_login_attempts.sql
```

## Inventory constraints

The database schema prevents a book from having more available copies than total copies
and prevents borrowed quantities from being zero or negative.

For a database that was already created before these constraints were added, import:

```text
database/update_inventory_constraints.sql
```

If the migration reports existing invalid rows, correct those rows before running it
again. The application continues to manage inventory through transactions and conditional
stock updates.

## Overdue recalculation

Overdue records are updated by [cron/update_overdue.php](cron/update_overdue.php), not when a
web page is opened. Run it manually or schedule it once per day:

```powershell
& "C:\xampp\php\php.exe" "C:\xampp\htdocs\library_system\cron\update_overdue.php"
```

On Windows, this command can be scheduled with Task Scheduler. The script refuses browser
requests and can only be run from the command line.

## Automated checks

Run the dependency-free smoke tests from Windows PowerShell:

```powershell
& "C:\xampp\php\php.exe" "C:\xampp\htdocs\library_system\tests\run.php"
```

The script checks PHP syntax, required project files, core schema tables, inventory
constraints, and CSRF token behavior.
