# Aarambh Billing

An enterprise-grade wholesale inventory, Indian GST billing, purchasing, expense tracking, and accrual reporting platform built with **Laravel 13.48.0**, **PHP 8.5.13**, **MariaDB 10.11.19**, **Tailwind CSS v4**, and **Alpine.js** on Windows XAMPP.

## Scope & Domain Boundaries

- **Included:** Multi-branch & multi-warehouse organization management, RBAC (4 roles, 64 granular permissions), master catalog & party management (with Indian GSTIN validation), atomic warehouse inventory with Weighted Average Cost (WAC), Indian GST calculation (CGST+SGST intra-state vs IGST inter-state), Sales Invoices / Returns / Credit Notes (with DomPDF export), Purchase Invoices / Returns, branch-scoped Expenses (with private document uploads), and 16 accrual-based operational & GST reports (XLSX, CSV, PDF).
- **Explicitly Excluded:** Payment collection, payment status tracking, settlements, refunds, and customer/supplier outstanding balances. All financial reporting is strictly **accrual-based**.

## Key Stack

| Layer      | Technology                                                                                 |
| ---------- | ------------------------------------------------------------------------------------------ |
| Backend    | Laravel `13.48.0` on PHP `8.5.13`                                                          |
| Database   | MariaDB `10.11.19` (`utf8mb4_unicode_ci`)                                                  |
| Web Server | Apache `2.4.71` (XAMPP VirtualHost on port `8088`)                                         |
| Frontend   | Blade, Tailwind CSS `4.3.5`, Alpine.js `3.17.6`, `mallardduck/blade-lucide-icons` `2.0.67` |
| Bundler    | Vite `7.3.8` + `@rollup/wasm-node` (`4.71.1` override)                                     |
| Exports    | `barryvdh/laravel-dompdf` (`v3.1.2`), `openspout/openspout` (`v5.16.0`)                    |

## Quick Start (Windows XAMPP)

```powershell
C:\xampp\php\php.exe artisan migrate:fresh --seed --force
npm run build
```

Start Apache and MariaDB in XAMPP Control Panel and open `http://localhost:8088`.

Default local seeded accounts (password: `Password@123`):

- `admin@bms.local` (Admin)
- `manager@bms.local` (Manager)
- `staff@bms.local` (Staff)
- `accountant@bms.local` (Accountant)

## Documentation Index

- [Installation Guide](file:///C:/xampp/htdocs/Business_Management_System/docs/INSTALLATION.md)
- [XAMPP & Local Setup](file:///C:/xampp/htdocs/Business_Management_System/docs/XAMPP_SETUP.md)
- [System Architecture](file:///C:/xampp/htdocs/Business_Management_System/docs/ARCHITECTURE.md)
- [Database Schema](file:///C:/xampp/htdocs/Business_Management_System/docs/DATABASE_SCHEMA.md)
- [Modules Overview](file:///C:/xampp/htdocs/Business_Management_System/docs/MODULES.md)
- [Indian GST Calculations](file:///C:/xampp/htdocs/Business_Management_System/docs/GST_CALCULATIONS.md)
- [Inventory & Costing Rules](file:///C:/xampp/htdocs/Business_Management_System/docs/INVENTORY_RULES.md)
- [Report Definitions](file:///C:/xampp/htdocs/Business_Management_System/docs/REPORT_DEFINITIONS.md)
- [Security & Access Control](file:///C:/xampp/htdocs/Business_Management_System/docs/SECURITY.md)
- [Testing & Verification](file:///C:/xampp/htdocs/Business_Management_System/docs/TESTING.md)
- [Tooling Audit](file:///C:/xampp/htdocs/Business_Management_System/docs/TOOLING_AUDIT.md)
- [Context7 Research Log](file:///C:/xampp/htdocs/Business_Management_System/docs/CONTEXT7_RESEARCH_LOG.md)
