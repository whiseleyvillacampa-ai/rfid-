# RFID Portal

A PHP/MySQL web application for RFID-based attendance and related student, teacher, and canteen workflows.

## Setup

1. Install PHP with PDO MySQL and MySQL/MariaDB.
2. Create the application database and load the schema used by your local deployment.
3. Set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, and `DB_PORT` in the PHP process environment.
4. Serve this directory through a PHP-capable web server.

Private student/account CSVs, user uploads, logs, database credentials, bundled phpMyAdmin files, and Git history are intentionally not included. Create and manage real user accounts only in your own local database; do not use demo credentials in production.