# System Architecture

## 1. High-Level Overview

The Business Management System follows a modular **Laravel 13** MVC + Service-Layer architecture backed by **MariaDB 10.11.19** and rendered via **Server-Side Blade + Tailwind CSS v4 + Alpine.js**.

```
HTTP Request (Apache 2.4.71 :8088 -> public/index.php)
  │
  ▼
bootstrap/app.php (Modular Route Groups + Middleware Aliases)
  ├─ web middleware + auth + active (EnsureUserIsActive) + permission:<slug> (EnsurePermission)
  │
  ▼
Controllers & FormRequests (app/Http/Controllers/*, app/Http/Requests/*)
  ├─ Server-side branch/warehouse access scoping
  ├─ Policy / Gate authorization (app/Policies/*, AppServiceProvider)
  │
  ▼
Domain Services (app/Services/*)
  ├─ GST\GstCalculatorService     (bcmath Indian GST engine)
  ├─ Inventory\StockService       (DB::transaction + lockForUpdate + WAC)
  ├─ Sales\SalesInvoiceService    (Sequential numbering + stock deduction)
  ├─ Sales\SalesReturnService     (Stock restoration + credit note creation)
  ├─ Purchase\PurchaseInvoiceService (Stock addition + WAC update)
  ├─ Accounting\AccrualProfitLossService
  ├─ Reports\ReportService
  └─ Exports\ExportService        (OpenSpout XLSX/CSV + DomPDF)
  │
  ▼
Eloquent Models & MariaDB (app/Models/*, app/Enums/*)
```

## 2. Modular Route Loading (`bootstrap/app.php`)

Rather than crowding `routes/web.php`, routes are split by domain and auto-loaded inside `Application::configure()->withRouting(then: ...)`:

- `routes/auth_org.php` — Authentication, branch switcher, dashboard, branches, warehouses, users, business settings
- `routes/masters.php` — Products, categories, units, HSN codes, GST rates, customers, suppliers
- `routes/inventory.php` — Stocks, low/out-of-stock, valuation, movements ledger, adjustments, transfers
- `routes/sales.php` — Sales invoices (including print & PDF), sales returns, sales credit notes
- `routes/purchases_expenses.php` — Purchase invoices, purchase returns, expense categories, expenses (with private document download)
- `routes/reports.php` — 16 operational & GST reports + XLSX/CSV/PDF exports

## 3. Core Design Principles

1. **Decimal Precision:** All monetary values use `DECIMAL(15,2)`, unit costs/quantities use `DECIMAL(15,4)`, and tax/discount percentages use `DECIMAL(5,2)`. Service calculations use PHP `bcmath` at scale `8` before half-up rounding.
2. **Concurrency Safety:** Stock mutations, invoice confirmations, and sequential document numbering run inside `DB::transaction()` with `lockForUpdate()` row locks.
3. **Immutable Auditability:** `stock_movements` is an append-only ledger; every inbound/outbound/transfer/adjustment writes a movement row rather than mutating history.
4. **Strict Domain Boundary:** No payment, settlement, refund, or outstanding balance tables, columns, routes, or UI elements exist anywhere in the system.
