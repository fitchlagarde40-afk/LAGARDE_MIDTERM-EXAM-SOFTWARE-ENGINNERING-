# PastryTrack — PHP/MySQL school project

A ready-to-run example of **one pastry (parent) to many ingredients (children)**, using PDO. Includes user registration, login/logout, protected dashboard, CRUD for both entities, exact system timestamps and creator/last editor fields in tabular views, plus an audit log for deletions.

## Requirements
- XAMPP or similar: PHP **8.1+**, MySQL **8.0.13+** / compatible MariaDB (supports expression defaults), Apache
- PHP extensions PDO MySQL and mbstring

## Set up in XAMPP
1. Extract `school_project` to `C:\\xampp\\htdocs\\school_project` (Windows), or into your Apache `htdocs` folder.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/phpmyadmin/` -> **Import** -> select `schema.sql` -> **Go**. The script creates the `pastry_inventory` database and four tables. If phpMyAdmin does not allow `CREATE DATABASE`, create a database called `pastry_inventory`, select it, then import the script.
4. Review `config.php`: default XAMPP values are host `127.0.0.1`, user `root`, blank password. Edit these if yours differ.
5. Open `http://localhost/school_project/register.php`. Register your first account, log in, and add pastries and ingredients.
6. Create a *second account* and edit a record to demonstrate different values in **Added by** vs **Last updated by**.
7. Check `http://localhost/school_project/index.php` while logged out: you will be redirected to `login.php`.

## Table columns
`pastries` (parent) and `ingredients` (child) both have `created_at`, `added_by`, `updated_at`, `updated_by`. The UI displays them as **Exact time added**, **Added by**, **Exact time last updated**, and **Last updated by**. `created_at` and `updated_at` are recorded in UTC by MySQL at microsecond precision; the UI converts to `Asia/Manila` and displays all six fractional digits, where supported by the server. Creation initially also counts as last update, so both times are equal until a subsequent edit.

For deletes, `audit_logs` records the operation, record ID, name, user and timestamp *before* deletion (inside the same transaction). Deleting a pastry cascades its ingredients and writes an explicit log for each deleted ingredient. Logs are shown under **Activity Log**.

## Screenshot checklist (per assignment)
Capture full-desktop screenshots **from your own running system**. Screenshots cannot be truthfully bundled before the project is deployed:

- User registration: 3 screenshots (form, filled form, registered/login confirmation)
- User login: 3 screenshots (login form, input details, dashboard)
- Parent insert: 3 (form, filled form, table with user and exact added time)
- Parent update: 3 (before, edit form, table with last editor and updated time)
- Parent delete: 2 (before, after or activity log)
- Child insert: 3 (form, filled form, table)
- Child update: 3 (before, edit, updated table)
- Child delete: 2 (before, after or activity log)
- Logout: 2 (dashboard before, login page after)
- SQL schema: screenshot of `schema.sql` in an editor/phpMyAdmin
- Upload the folder to your own GitHub repository and paste the real repository URL in the assignment. This package cannot generate a genuine GitHub URL.

## Suggested steps for assignment item #1
1. Created `users` table with personal information and a password hash, and linked parent/child `added_by` and `updated_by` fields to user IDs via foreign keys.
2. Implemented secure PDO user registration/login, session-based access control, logout, and automatic audit metadata on record creation and editing.
3. Built parent and child table views that join user names and show timestamps, and an immutable operation log for inserts, edits and deletions.

## Notes and security
- Uses prepared statements, password hashing, session regeneration after login, CSRF tokens on POST forms, output escaping, and transactions for changes.
- This is a classroom demo, not a production multi-tenant system: any registered user can edit or delete any pastry/ingredient. For production, add roles, rate limiting, HTTPS, richer error handling, backups and deployment hardening.
- Database does not rely on a browser-supplied time. Server time and system timezone should be set correctly.
