# Report Definitions & Export Standards

All reports query **MariaDB** directly with server-side branch access scoping, date-range/branch/warehouse/product/category/search/sort filters, and pagination.

> **Accounting Basis:** All financial metrics are strictly **accrual-based**. Customer/supplier outstanding balances, cash flow statements, and payment reports are excluded by design.

---

## 1. The 16 Standard Reports

1. **Daily Sales Report:** Day-by-day confirmed `sales_invoices` count, taxable value, GST breakdown, and total invoiced value.
2. **Monthly Sales Report:** Month-by-month aggregated confirmed sales.
3. **Yearly Sales Report:** Fiscal/calendar year aggregated confirmed sales.
4. **Purchase Report:** Confirmed `purchase_invoices` by date, supplier, branch, and warehouse.
5. **Stock Report:** Current on-hand, reserved, and available quantities per product and warehouse (including low-stock / out-of-stock indicators).
6. **Inventory Valuation Report:** Warehouse stock valued at Weighted Average Cost (`quantity * avg_cost`).
7. **GST Report:** Output GST (`sales_invoices` minus `sales_credit_notes`) and Input GST (`purchase_invoices` minus `purchase_returns`) with CGST, SGST, IGST, Cess, HSN summary, branch-wise, and date-wise views.
8. **Accrual Profit & Loss:**
    - **Net Sales Revenue:** Confirmed sales invoices net of confirmed sales returns / credit notes, **excluding GST collected**.
    - **COGS:** Cost of goods sold derived from outbound stock movements / Weighted Average Cost.
    - **Gross Profit:** `Net Sales Revenue - COGS`.
    - **Operating Expenses:** Recorded `expenses` (excluding recoverable tax where applicable).
    - **Net Accrual Profit:** `Gross Profit - Operating Expenses`.
9. **Expense Report:** Branch-scoped expenses grouped by `expense_categories` and date range.
10. **Product-Wise Sales Report:** Quantities sold, taxable value, and total sales per product.
11. **Category-Wise Sales Report:** Aggregated sales performance by product category.
12. **Branch-Wise Report:** Cross-branch comparison of sales, purchases, and expenses (scoped to authorized branches).
13. **Warehouse-Wise Report:** Stock quantity, valuation, and movement volume per warehouse.
14. **Business Growth Analytics:** Period-over-period revenue, purchase, and volume growth metrics.
15. **Customer Sales Ledger:** Chronological confirmed `sales_invoices`, `sales_returns`, and `sales_credit_notes` per customer (no payment/outstanding columns).
16. **Supplier Purchase Ledger:** Chronological confirmed `purchase_invoices` and `purchase_returns` per supplier (no payment/outstanding columns).

---

## 2. Export Formats (`ExportService`)

- **Excel (`.xlsx`):** Streamed via `OpenSpout\Writer\XLSX\Writer` with report title, filter summary, generation timestamp, and totals row.
- **CSV (`.csv`):** Streamed with strict **CSV formula-injection neutralization** — any cell starting with `=`, `+`, `-`, `@`, `\t`, or `\r` is prefixed with `'`.
- **PDF (`.pdf`):** Rendered via `Barryvdh\DomPDF\Facade\Pdf::loadView(...)` using clean print Blade templates.
