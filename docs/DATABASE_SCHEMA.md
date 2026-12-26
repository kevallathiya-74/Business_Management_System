# Database Schema

**Engine:** MariaDB `10.11.19` (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`)  
**Precision Conventions:**

- Money / Totals: `DECIMAL(15,2)`
- Unit Costs & Quantities: `DECIMAL(15,4)`
- Tax / Discount Percentages: `DECIMAL(5,2)`

> **Scope Note:** Zero payment, payment status, settlement, refund, or outstanding balance tables or columns exist in the schema.

---

## 1. Organization & RBAC (`2026_01_01_000001`, `000002`)

| Table                | Purpose                                                                                               |
| -------------------- | ----------------------------------------------------------------------------------------------------- |
| `businesses`         | Top-level legal entity, GSTIN, PAN, state/state code, currency (`INR` / `₹`), fiscal year start month |
| `branches`           | Business branches with branch `code`, `gstin`, `state_code`, `is_head_office`                         |
| `warehouses`         | Branch-scoped storage locations (`branch_id`, `code`, `is_default`)                                   |
| `roles`              | 4 RBAC roles (`admin`, `manager`, `staff`, `accountant`)                                              |
| `permissions`        | 64 granular `<module>.<action>` permission slugs                                                      |
| `role_permissions`   | Pivot mapping `role_id` to `permission_id`                                                            |
| `users`              | Altered from Laravel default to add `role_id`, `phone`, `is_active`                                   |
| `user_branch_access` | Pivot granting users access to specific branches + `is_default` flag                                  |
| `audit_logs`         | Security and operational audit trail                                                                  |

## 2. Catalog & Tax Masters (`2026_01_01_000003`)

| Table              | Purpose                                                                                                                                                              |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `categories`       | Hierarchical product categories                                                                                                                                      |
| `units`            | Measurement units (`PCS`, `BOX`, `KG`, etc.)                                                                                                                         |
| `unit_conversions` | Conversion factors between units                                                                                                                                     |
| `hsn_codes`        | Indian HSN/SAC codes                                                                                                                                                 |
| `gst_rates`        | GST slabs (`0%`, `5%`, `12%`, `18%`, `28%`) and cess rates                                                                                                           |
| `products`         | SKU (unique per `business_id`), `category_id`, `unit_id`, `hsn_code_id`, `gst_rate_id`, `purchase_price`, `selling_price`, `mrp`, `reorder_level`, `track_inventory` |

## 3. Parties (`2026_01_01_000004`)

| Table                | Purpose                                                                 |
| -------------------- | ----------------------------------------------------------------------- |
| `customers`          | Wholesale customers with optional Indian `gstin`, PAN, state/state code |
| `customer_addresses` | Billing and shipping addresses (`AddressType` enum)                     |
| `suppliers`          | Vendors with optional Indian `gstin`, PAN, state/state code             |
| `supplier_addresses` | Billing and shipping addresses (`AddressType` enum)                     |

## 4. Inventory (`2026_01_01_000005`)

| Table                                          | Purpose                                                                                                                        |
| ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| `stocks`                                       | Current `(warehouse_id, product_id)` balance: `quantity`, `reserved_quantity`, `avg_cost`                                      |
| `stock_movements`                              | Immutable append-only ledger (`movement_type`, signed `quantity`, `unit_cost`, `reference_type`, `reference_id`, `created_by`) |
| `stock_adjustments` / `stock_adjustment_items` | Manual positive/negative stock corrections with confirm workflow                                                               |
| `stock_transfers` / `stock_transfer_items`     | Inter-warehouse transfers (`draft` -> `dispatched` -> `received` / `cancelled`)                                                |

## 5. Sales (`2026_01_01_000006`)

| Table                                    | Purpose                                                                                                                                                                                                    |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `sales_invoices` / `sales_invoice_items` | Branch/warehouse-scoped tax invoices (`is_interstate`, `subtotal`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `cess_amount`, `round_off`, `total_amount`, `status`) |
| `sales_returns` / `sales_return_items`   | Customer returns linked to `sales_invoices`                                                                                                                                                                |
| `sales_credit_notes`                     | Credit notes generated on confirmed sales returns                                                                                                                                                          |

## 6. Purchases & Expenses (`2026_01_01_000007`, `000008`)

| Table                                          | Purpose                                                                                                                               |
| ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| `purchase_invoices` / `purchase_invoice_items` | Supplier tax invoices with GST breakdown and `status`                                                                                 |
| `purchase_returns` / `purchase_return_items`   | Returns to suppliers                                                                                                                  |
| `expense_categories`                           | Operational expense categories                                                                                                        |
| `expenses`                                     | Branch-scoped expenses with optional GST (`gst_rate`, `tax_amount`) and private `document_path` / `document_name` (added in `000008`) |
