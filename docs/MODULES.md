# Application Modules

## 1. Authentication, Organization & Dashboard (`routes/auth_org.php`)

- **Login / Logout / Branch Switcher:** `Auth\LoginController` with rate-limited login (`5/min` per email+IP), active-account check, session regeneration, and branch context switching (`active-branch.switch`).
- **Dashboard:** `DashboardController` executes real MariaDB queries filtered by period, branch, and warehouse (confirmed sales/purchases, recorded expenses, entity counts, current stock, low/out-of-stock alerts, trends, branch/warehouse comparisons, top products/categories). Zero payment/cashflow widgets.
- **Organization CRUD:** `BranchController`, `WarehouseController`, `UserController` (with `user_branch_access` + default branch), `SettingController`.

## 2. Master Data (`routes/masters.php`)

- **Catalog & Tax:** `ProductController` (SKU uniqueness per `business_id`, pricing, reorder level, `track_inventory`), `CategoryController`, `UnitController`, `HsnCodeController`, `GstRateController`.
- **Parties:** `CustomerController`, `SupplierController` with Indian GSTIN regex validation (`^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$`), billing/shipping addresses, and chronological Customer Sales Ledger / Supplier Purchase Ledger (strictly no payment/outstanding columns).

## 3. Inventory & Warehousing (`routes/inventory.php`)

- **Stock Views:** `StockController` (current stock, low-stock, out-of-stock, valuation, immutable movements ledger).
- **Adjustments & Transfers:** `StockAdjustmentController` (create/store/show/confirm) and `StockTransferController` (create/store/show/dispatch/receive/cancel).

## 4. Sales (`routes/sales.php`)

- **Sales Invoices:** `SalesInvoiceController` + `SalesInvoiceService` (Alpine.js dynamic line items, atomic stock deduction on confirm, sequential `INV-<BRANCH>-<FY>-0001` numbering, print view, DomPDF download).
- **Returns & Credit Notes:** `SalesReturnController` + `SalesReturnService` (restores stock atomically on confirm and generates `SalesCreditNote` with print/PDF support).

## 5. Purchases & Expenses (`routes/purchases_expenses.php`)

- **Purchase Invoices & Returns:** `PurchaseInvoiceController` + `PurchaseInvoiceService` (adds stock & recalculates WAC on confirm, reverses on cancel, print view) and `PurchaseReturnController` (deducts stock with negative-stock prevention).
- **Expenses:** `ExpenseCategoryController` and `ExpenseController` (branch-scoped CRUD, optional GST treatment, private document upload in `storage/app/private/expenses/` with authorized download route).

## 6. Reports & Exports (`routes/reports.php`)

- **16 Accrual & Operational Reports + GST Reports:** `ReportController`, `GstReportController`, `ReportService`, `AccrualProfitLossService`, `ExportService` (`.xlsx` via OpenSpout, `.csv` with formula-injection neutralization, `.pdf` via DomPDF).
