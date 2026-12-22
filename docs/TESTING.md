# Testing & Verification Guide

## 1. PHP Syntax & Static Checks

Lint all application PHP files using XAMPP PHP `8.5.13`:

```powershell
Get-ChildItem -Recurse -Filter *.php app,database,routes | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

## 2. Database Migration & Seeder Verification

```powershell
C:\xampp\php\php.exe artisan migrate:fresh --seed --force
```

Verify seeded records and route registration:

```powershell
C:\xampp\php\php.exe artisan route:list --except-vendor
```

## 3. Frontend Build Verification

```powershell
npm run build
```

Confirms Vite `7.3.8` + `@rollup/wasm-node` + `@tailwindcss/vite` compile `resources/css/app.css` and `resources/js/app.js` into `public/build/manifest.json` cleanly.

## 4. Automated Test Suite (PHPUnit)

```powershell
C:\xampp\php\php.exe artisan test
```

## 5. Domain Boundary Verification

Confirm zero payment/settlement/refund/outstanding leakage in schema, models, controllers, routes, and views:

```powershell
Select-String -Path app\**\*.php, database\migrations\*.php, resources\views\**\*.blade.php, routes\*.php -Pattern "payment_status|paid_amount|outstanding_balance|settlement|refund"
```
