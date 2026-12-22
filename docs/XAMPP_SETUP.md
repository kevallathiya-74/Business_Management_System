# XAMPP & Local Development Setup (Windows)

**Project:** Business Management System (BMS)  
**Target URL:** `http://localhost:8088`  
**Workspace:** `C:\xampp\htdocs\Business_Management_System`  

---

## 1. Verified Stack Summary

- **PHP:** `8.5.13` (CLI, ZTS Visual C++ 2022 x64) at `C:\xampp\php\php.exe`
- **Laravel:** `13.48.0`
- **MariaDB:** `10.11.19-MariaDB` (Win64 AMD64) on `127.0.0.1:3306`
- **Apache:** `2.4.71` (Win64, Apache Lounge VS18) listening on port `8088`
- **Node.js / npm:** `v22.23.5` / `10.9.9`
- **Vite / Rollup:** `vite@7.3.8` with `rollup` overridden to `npm:@rollup/wasm-node@^4.71.0` (`4.71.1` installed)

---

## 2. Apache VirtualHost Configuration (Port 8088)

Verified in `C:\xampp\apache\conf\httpd.conf`:

- `Listen 80`
- `Listen 8088`
- `LoadModule rewrite_module modules/mod_rewrite.so`
- `Include conf/extra/httpd-vhosts.conf`

Verified in `C:\xampp\apache\conf\extra\httpd-vhosts.conf` (lines 47–56):

```apache
# BMS Laravel 13 VirtualHost (added with backup httpd-vhosts.conf.bak_bms)
<VirtualHost *:8088>
    ServerName localhost
    DocumentRoot "C:/xampp/htdocs/Business_Management_System/public"
    <Directory "C:/xampp/htdocs/Business_Management_System/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog "logs/bms-error.log"
</VirtualHost>
```

### Starting Apache

Start Apache from the **XAMPP Control Panel** (or `C:\xampp\apache\bin\httpd.exe`) and verify it is listening on port `8088`:

```powershell
Test-NetConnection -ComputerName 127.0.0.1 -Port 8088
```

*(Note: During the initial tooling audit, MariaDB was running on `127.0.0.1:3306`, while port `8088` was not yet listening until Apache is started.)*

---

## 3. MariaDB Database Configuration

Verified `.env` database settings (credentials omitted; stored in `.env`):

```dotenv
APP_URL=http://localhost:8088

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=business_management_system
DB_USERNAME=bms_app
DB_PASSWORD=<configured-in-env>
```

### Verifying MariaDB Connectivity

```powershell
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u bms_app -p -D business_management_system -e "SELECT DATABASE(), CURRENT_USER(), VERSION();"
```

### Running Migrations

```powershell
C:\xampp\php\php.exe artisan migrate:fresh --force
```

---

## 4. PHP Extensions Required

Verified active in `C:\xampp\php\php.exe -m`:

- `bcmath`
- `curl`
- `fileinfo`
- `gd`
- `intl`
- `mbstring`
- `mysqli`
- `openssl`
- `pdo_mysql`
- `Zend OPcache`
- `zip`

---

## 5. Frontend Assets (Vite 7.3.8 + Tailwind CSS v4 + `@rollup/wasm-node`)

`package.json` configures a Rollup override (`"rollup": "npm:@rollup/wasm-node@^4.71.0"`) so Vite builds reliably on Windows without native Rollup binary errors.

`vite.config.js` compiles `resources/css/app.css` and `resources/js/app.js` using `laravel-vite-plugin` and `@tailwindcss/vite`.

```powershell
# Production build
npm run build

# Development HMR server
npm run dev
```
