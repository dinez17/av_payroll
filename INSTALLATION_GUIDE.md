# Payroll Management System - Installation Guide for New Windows IIS Server

This guide explains how to deploy the payroll project on a new Windows Server running IIS.

## 1) Prerequisites

Install the following on the new server:

1. IIS Web Server
2. IIS CGI feature (required for PHP FastCGI)
3. PHP 8.1 or 8.2 (Non-Thread-Safe build recommended for IIS)
4. MySQL Server 8.x (or compatible)
5. Composer (optional, but recommended)

PowerShell command (Run as Administrator) to install IIS features:

    Install-WindowsFeature Web-Server,Web-Common-Http,Web-Default-Doc,Web-Static-Content,Web-Http-Errors,Web-Http-Redirect,Web-Health,Web-Http-Logging,Web-Performance,Web-Stat-Compression,Web-Security,Web-Filtering,Web-App-Dev,Web-CGI,Web-Mgmt-Tools

Enable these PHP extensions in php.ini:

1. pdo_mysql
2. mysqli
3. mbstring
4. openssl
5. fileinfo
6. curl
7. gd (recommended)

## 2) Copy Project Files

Create deployment folder:

    New-Item -ItemType Directory -Path "C:\inetpub\payroll" -Force

Copy all project files to:

    C:\inetpub\payroll

## 3) Configure IIS Website

Important: This project uses absolute paths like /login.php and /dashboard.php.
Set IIS site root to the public folder only:

    C:\inetpub\payroll\public

Recommended setup:

1. Create a dedicated IIS site (example host: payroll.yourdomain.local), or
2. Use a dedicated test port (example: 8080)

## 4) Configure PHP with IIS FastCGI

In IIS Manager:

1. Open Handler Mappings.
2. Add Module Mapping:
   - Request path: *.php
   - Module: FastCgiModule
   - Executable: C:\php\php-cgi.exe (or your actual PHP path)
   - Name: PHP via FastCGI
3. Confirm FastCGI settings are visible for php-cgi.exe.
4. Ensure index.php is in Default Documents.

## 5) Set Folder Permissions

Grant Modify permission to your application pool identity for write locations:

1. public/uploads/company
2. logs

Example commands (replace PayrollAppPool if needed):

    icacls "C:\inetpub\payroll\public\uploads" /grant "IIS AppPool\PayrollAppPool:(OI)(CI)M" /T
    icacls "C:\inetpub\payroll\logs" /grant "IIS AppPool\PayrollAppPool:(OI)(CI)M" /T

## 6) Configure MySQL Database

Run in MySQL client:

    CREATE DATABASE payroll CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER 'payroll'@'localhost' IDENTIFIED BY 'StrongPasswordHere';
    GRANT ALL PRIVILEGES ON payroll.* TO 'payroll'@'localhost';
    FLUSH PRIVILEGES;

Update database credentials in:

1. src/config/database.php
2. setup.php

Ensure host, port, username, password, and database name match your server values.

## 7) Initialize Database Schema and Default User

From project root:

    cd C:\inetpub\payroll
    php .\setup.php

This creates required tables and default admin user (for fresh setup):

1. Username: admin
2. Password: admin123

It also creates and seeds company profile details (if not already present):

1. Company name: First idea infotech
2. Address: chinnalapatti dindigul
3. Phone: 9894477819
4. Email: dinesh.v@fiitech.in

Change this password immediately after first login.

## 8) Install Composer Dependencies (Optional)

If required:

    cd C:\inetpub\payroll
    composer install --no-dev --optimize-autoloader

## 9) Validate Deployment

1. Open site URL in browser.
2. Verify redirect to login page.
3. Login with admin credentials (fresh setup only).
4. Test core workflows:
   - Employee creation
   - Payroll processing
   - Company logo upload

If logo upload fails, re-check NTFS permissions on public/uploads/company.

## 10) Migrate Existing Data (If Moving from Old Server)

Export from old server:

    mysqldump -u olduser -p olddb > payroll_backup.sql

Import on new server:

    mysql -u payroll -p payroll < payroll_backup.sql

Copy uploaded files from old to new:

1. Old: public/uploads/company
2. New: C:\inetpub\payroll\public\uploads\company

## 11) Common IIS Issues and Fixes

1. PHP file downloads instead of executing:
   - Fix: Add/repair *.php handler mapping to FastCgiModule.

2. HTTP 500.19 or 500 errors:
   - Fix: Verify PHP path, FastCGI config, and PHP extensions.

3. Login/session issues or redirect loops:
   - Fix: Ensure IIS site root is C:\inetpub\payroll\public, not project root.

4. AJAX unauthorized errors after login:
   - Fix: Use a single host binding consistently and verify session handling.

## Security Recommendations

1. Use HTTPS in production.
2. Restrict MySQL user permissions if needed.
3. Change default admin password immediately.
4. Keep Windows, IIS, PHP, and MySQL patched.
