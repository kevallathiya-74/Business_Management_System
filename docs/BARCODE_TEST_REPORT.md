# Barcode Management & POS Mobile Scanner — Test Report

## 1. Automated Build & Test Summary

- **Production Asset Build (`npm run build`)**: **PASS**
    - Vite `v7.3.8`, `91` modules transformed, built in `1.55s`.
    - `public/build/manifest.json`: `0.33 kB` (`gzip: 0.17 kB`)
    - `public/build/assets/app-Bf-metpy.css`: `89.74 kB` (`gzip: 16.39 kB`)
    - `public/build/assets/app-DbuxJcDG.js`: `456.66 kB` (`gzip: 144.10 kB`)
- **Full PHPUnit Test Suite (`php artisan test`)**: **PASS**
    - **60 passed (421 assertions), 0 failed** (`Duration: 13.97s`).

---

## 2. Barcode Feature Test Breakdown

### `Tests\Feature\BarcodeManagementAndScannerTest` (5 passed, 46 assertions)

1. `product auto generates code 128 barcode and renders svg` — **PASS**
    - Verifies SKU-based `CODE_128` auto-generation, `ABM-{businessId}-{seq}` fallback when SKU collides with an existing barcode, SVG rendering on `products.show`, and `Print Label` action.
2. `ean 13 and ean 8 check digit validation` — **PASS**
    - Verifies invalid `EAN_13` (`8901234567891`) and invalid `EAN_8` (`96385075`) are rejected with validation errors, while valid `EAN_13` (`8901234567890`) and valid `EAN_8` (`96385074`) succeed.
3. `duplicate barcode prevention is scoped to business` — **PASS**
    - Verifies duplicate barcode within the same business is rejected on `products.store`, while the same barcode in another business is permitted.
4. `bulk label print authorization and quantity limits` — **PASS**
    - Verifies unauthenticated redirect to login, `403` for users without `products.view`, `> 100` product IDs rejected, `quantities < 1` and `quantities > 100` rejected, and valid label sheet rendering with SVG.
5. `pos barcode lookup auth rbac scope inactive no purchase price and rate limit` — **PASS**
    - Verifies `401` when unauthenticated, `403` without `sales.create|sales.edit`, `403` for unauthorized branch, `404` for cross-business product, `200` with minimal fields and no `purchase_price`, `422` (`This product is unavailable.`) for inactive product, and `429` after exceeding `throttle:60,1` (61st request).

### `Tests\Feature\SalesInvoiceBarcodeLookupTest` (8 passed)

- Verified authentication (`401`), minimal JSON payload without `purchase_price`, missing product (`404`), inactive product (`422`), business scope (`404`), branch & permission enforcement (`403`), max length validation (`422`), and POS scanner UI rendering (`Scan Product`, `#pos-barcode-reader`, `Barcode scanner input`).

### Regression Suites (All Passed)

- `Tests\Unit\ExampleTest` (1 passed)
- `Tests\Unit\GstCalculatorTest` (8 passed)
- `Tests\Feature\ApiAuthenticationAndRoutingTest` (6 passed)
- `Tests\Feature\AuthenticationAndRbacTest` (6 passed)
- `Tests\Feature\ChangePasswordTest` (3 passed)
- `Tests\Feature\ExampleTest` (1 passed)
- `Tests\Feature\InventoryAndStockTest` (5 passed)
- `Tests\Feature\MasterDataTest` (4 passed)
- `Tests\Feature\PwaAssetsAndHeadersTest` (3 passed)
- `Tests\Feature\ReportsAndExportsTest` (6 passed)
- `Tests\Feature\SalesAndPurchaseWorkflowTest` (4 passed)

---

## 3. Manual / Hardware Verification Status

| Check                                                                    | Status         | Notes                                                                                       |
| :----------------------------------------------------------------------- | :------------- | :------------------------------------------------------------------------------------------ |
| Real physical Android Chrome camera scan (`CODE_128`, `EAN_13`, `EAN_8`) | **NOT TESTED** | No physical Android hardware / HTTPS mobile session executed in this environment.           |
| Real physical iOS Safari camera scan (`CODE_128`, `EAN_13`, `EAN_8`)     | **NOT TESTED** | No physical iOS hardware / HTTPS mobile session executed in this environment.               |
| Physical USB/Bluetooth HID keyboard-wedge barcode scanner                | **NOT TESTED** | No physical HID scanner hardware attached in this environment.                              |
| Physical thermal/A4 printer label output                                 | **NOT TESTED** | Print CSS and SVG rendering verified in automated tests; physical paper print not executed. |
