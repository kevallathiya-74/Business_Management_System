# Installation Guide (Windows XAMPP)

## 1. Prerequisites

- **XAMPP** with **Apache 2.4.71**, **MariaDB 10.11.19**, and **PHP 8.5.13** (`C:\xampp\php\php.exe`)
- **Composer** (PHP dependency manager)
- **Node.js `v22.23.5`+** and **npm `10.9.9`+**

Required PHP extensions (verified via `C:\xampp\php\php.exe -m`):
`bcmath`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `mysqli`, `openssl`, `pdo_mysql`, `Zend OPcache`, `zip`.

## 2. Project Setup

```powershell
cd C:\xampp\htdocs\Business_Management_System

# 1. Install PHP dependencies
composer install

# 2. Install Node dependencies (uses @rollup/wasm-node override for Windows)
npm install

# 3. Configure environment
Copy-Item .env.example .env
C:\xampp\php\php.exe artisan key:generate
```

## 3. Environment Configuration (`.env`)

Configure database and app URL for the local MariaDB instance and Apache port `8088` VirtualHost:

```dotenv
APP_NAME="Business Management System"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8088

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=business_management_system
DB_USERNAME=bms_app
DB_PASSWORD=<configured-password>
```

## 4. Database Migration & Seeding

Ensure MariaDB is running in XAMPP, then run:

```powershell
C:\xampp\php\php.exe artisan migrate:fresh --seed --force
```

This creates all 36 domain tables (plus Laravel system tables `users`, `cache`, `jobs`) and seeds:

- 4 roles (`Admin`, `Manager`, `Staff`, `Accountant`) and 64 permissions
- 1 business (`Apex Wholesale & Distribution`), 2 branches (`GJ-HQ`, `MH-BR`), 3 warehouses
- 4 role users (`admin@bms.local`, `manager@bms.local`, `staff@bms.local`, `accountant@bms.local` — password `Password@123`)
- Categories, units, HSN codes, GST rates (`0%`, `5%`, `12%`, `18%`, `28%`), sample products, customers, suppliers, and expense categories

## 5. Build Frontend Assets

```powershell
npm run build
```

For Apache VirtualHost setup on port `8088`, see [XAMPP Setup](file:///C:/xampp/htdocs/Business_Management_System/docs/XAMPP_SETUP.md).
