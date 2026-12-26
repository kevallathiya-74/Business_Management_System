# Security & Access Control

## 1. Authentication & Session Hardening

- **Rate Limiting:** `AppServiceProvider` defines `RateLimiter::for('login')` at **5 attempts per minute** keyed by `strtolower(email) . '|' . $request->ip()`.
- **Active Account Enforcement:** `LoginController` and `EnsureUserIsActive` (`active` middleware alias) verify `user->is_active === true`. Deactivated users are immediately logged out with session invalidation and CSRF token regeneration.
- **Session Fixation Protection:** Login calls `$request->session()->regenerate()`; logout invalidates the session and regenerates the CSRF token.

## 2. Role-Based Access Control (RBAC) & Policies

- **Roles:** `admin` (full access), `manager` (operations without `users.delete`, `roles.edit`, `settings.edit`, `branches.delete`), `staff` (day-to-day billing & stock), `accountant` (GST, expenses, reports, audit logs).
- **Middleware:** `EnsurePermission` (`permission:<slug1>|<slug2>`) enforces `<module>.<action>` permissions on every route.
- **Gates & Policies:** `AppServiceProvider` registers `BranchPolicy`, `WarehousePolicy`, `UserPolicy`, and `BusinessPolicy`, plus `Gate::before` rejecting inactive users and resolving `module.action` abilities.

## 3. Multi-Branch & Warehouse Isolation

- Every user is scoped via `user_branch_access`.
- Controllers and services validate that requested `branch_id` and `warehouse_id` belong to the user's authorized branches on the server side (never trusting client-supplied IDs).

## 4. Secure File Uploads (Expenses)

- `StoreExpenseRequest` / `UpdateExpenseRequest` restrict uploads to `mimes:pdf,jpg,jpeg,png,webp` with `max:5120` (5 MB).
- Files are stored outside `public/` in `storage/app/private/expenses/` and served only through the authorized `expenses.document` controller route.

## 5. Export & Input Safety

- All SQL queries use Eloquent / parameterized bindings (no raw interpolated user input).
- CSV exports neutralize spreadsheet formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`).
- Blade `{{ ... }}` auto-escaping protects against XSS across all views.
