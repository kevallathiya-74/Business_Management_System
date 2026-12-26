# Barcode Management & POS Mobile Scanner — Research & Architecture

## 1. Overview

This document captures the technical research, library verification, browser/mobile camera findings, and architecture decisions for adding **Barcode Management (Generation, Validation, Single/Bulk Label Printing)** and **POS Mobile Camera + Keyboard-Wedge Barcode Scanning** to **Aarambh Billing** (Laravel 13 + Blade + Tailwind CSS v4 + Alpine.js 3 + Vite 7).

---

## 2. Context7 & Official Documentation Consulted

| Library / Source          | Context7 ID / Reference         | Installed Version                   | Key Topics Researched                                                                                                                                                     |
| :------------------------ | :------------------------------ | :---------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **html5-qrcode**          | `/mebjas/html5-qrcode`          | `^2.3.9` (`package.json`)           | `Html5Qrcode`, `Html5QrcodeSupportedFormats`, `Html5QrcodeScannerState`, `start()`, `pause()`, `resume()`, `stop()`, `clear()`, `getState()`, `facingMode: "environment"` |
| **php-barcode-generator** | `/picqer/php-barcode-generator` | `^3.4` (`3.4.1` in `composer.json`) | `Picqer\Barcode\BarcodeGeneratorSVG`, `TYPE_CODE_128`, `TYPE_EAN_13`, `TYPE_EAN_8`, `getBarcode()` parameters & SVG rendering                                             |
| **Laravel 13**            | `/laravel/docs`                 | `^13.0` (`composer.json`)           | `Rule::unique()->where()` business-scoped uniqueness, `throttle:60,1` route rate limiting, Form Request authorization, `@vite` asset bundling                             |
| **MDN Web Docs**          | `/mdn/content`                  | Web Standards                       | `navigator.mediaDevices.getUserMedia()`, Secure Contexts, `facingMode`, `visibilitychange`, `pagehide`, `@media print` CSS                                                |

---

## 3. Library Findings

### 3.1 `html5-qrcode` (`/mebjas/html5-qrcode`, v2.3.9)

- **Strict Policy**: `html5-qrcode` is the **sole** camera barcode scanning engine. No secondary/fallback scanning library (such as QuaggaJS, ZXing-js standalone, or native `BarcodeDetector` polyfills) is introduced.
- **Core API (`Html5Qrcode`)**:
    - Use the low-level `Html5Qrcode(elementId, { formatsToSupport })` class rather than `Html5QrcodeScanner` so the UI integrates cleanly into Aarambh Billing's custom Alpine/Tailwind POS modal.
    - Restrict `formatsToSupport` to:
        - `Html5QrcodeSupportedFormats.CODE_128`
        - `Html5QrcodeSupportedFormats.EAN_13`
        - `Html5QrcodeSupportedFormats.EAN_8`
    - **State Inspection (`getState()`)**: Returns `Html5QrcodeScannerState` numeric values (`1 = NOT_STARTED`, `2 = SCANNING`, `3 = PAUSED`, `4 = ENDED` / stopped). Checking `getState()` before calling `stop()`, `pause()`, `resume()`, or `clear()` prevents uncaught state-transition exceptions.
    - **Video-Only Constraint**: Pass `{ facingMode: "environment" }` as the camera config to `start()`. Never request audio/microphone permissions and never hardcode device IDs.

### 3.2 `picqer/php-barcode-generator` (`/picqer/php-barcode-generator`, v3.4.1)

- **Local Vector Rendering**: `Picqer\Barcode\BarcodeGeneratorSVG` generates pure inline SVG markup locally in PHP with zero external HTTP calls or GD/Imagick dependencies.
- **Supported Types**:
    - `BarcodeGeneratorSVG::TYPE_CODE_128`: Alphanumeric internal barcodes (e.g., SKU-derived or `ABM-{businessId}-{seq}`).
    - `BarcodeGeneratorSVG::TYPE_EAN_13`: Strictly 13-digit numeric codes with valid GS1 Mod-10 check digit.
    - `BarcodeGeneratorSVG::TYPE_EAN_8`: Strictly 8-digit numeric codes with valid GS1 Mod-10 check digit.
- **Method Signature**: `getBarcode(string $barcode, $type, float $widthFactor = 2, float $height = 30, string $foregroundColor = 'black'): string`.
- **Quiet Zones & Human-Readable Text**: `BarcodeGeneratorSVG` outputs raw bars without text underneath; our label and product views render quiet-zone padding and human-readable digits/SKU beneath the SVG in HTML/CSS.

### 3.3 Laravel 13 (`/laravel/docs`)

- **Business-Scoped Uniqueness**: `Rule::unique('products', 'barcode')->where('business_id', $businessId)->ignore($productId)` matches the database composite unique index `unique(['business_id', 'barcode'])`. MariaDB/MySQL permits multiple `NULL` values in a composite unique index, allowing products without barcodes alongside uniquely barcoded products.
- **Rate Limiting**: Applying `throttle:60,1` middleware to `GET /sales-invoices/barcode-lookup` protects POS lookup endpoints from burst abuse while allowing rapid continuous scanning (up to 60 lookups/minute per authenticated user/IP).

### 3.4 MDN Web Standards (`/mdn/content`)

- **Secure Contexts**: `navigator.mediaDevices.getUserMedia()` is available **only** in Secure Contexts (`https://` in production, or `http://localhost` / `http://127.0.0.1` in local development). On insecure `http://` LAN origins (e.g., `http://192.168.x.x`), `navigator.mediaDevices` is `undefined`.
- **Lifecycle Cleanup**: Mobile browsers keep the camera hardware active and indicator lit until all `MediaStreamTrack` instances are stopped. Listening to `visibilitychange` (`document.hidden === true`), `pagehide`, modal close, and Alpine `$destroy` ensures `html5QrCode.stop()` is called reliably.

---

## 4. Browser, iOS & Android Camera & HTTPS Findings

| Platform                   | Camera Support                                        | Key Constraints & Mitigations                                                                                                                                                                                                      |
| :------------------------- | :---------------------------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Android Chrome**         | Full `getUserMedia` + `{ facingMode: "environment" }` | Requires HTTPS (or `localhost`). Rear camera autofocus works well for 1D `CODE_128`/`EAN_13`/`EAN_8` barcodes when `qrbox` is sized as a horizontal rectangle.                                                                     |
| **iOS Safari (15.1+)**     | Full `getUserMedia` + `{ facingMode: "environment" }` | Must invoke `start()` from a direct user gesture (button tap). Requires `visibilitychange` / `pagehide` cleanup so iOS releases the camera indicator when switching apps or locking the screen.                                    |
| **Desktop Browsers**       | Supported if webcam is attached                       | Primary desktop workflow also supports **USB/Bluetooth HID keyboard-wedge** barcode scanners via a dedicated scan input field that submits on `Enter`.                                                                             |
| **Insecure HTTP (LAN IP)** | Blocked (`navigator.mediaDevices` undefined)          | Scanner UI detects non-secure context / unavailable mediaDevices and displays a clear, non-crashing status message (`Camera is unavailable` / `Allow camera access to scan`) while keeping keyboard-wedge/manual entry functional. |

---

## 5. Architecture Decisions

1. **Product Barcode Metadata (`products` table)**:
    - Add `barcode_format` (`varchar(20)`, default `'CODE_128'`) and `barcode_source` (`varchar(20)`, default `'system'`), plus `unique(['business_id', 'barcode'])`.
    - Preserve `NULL` barcodes for products that do not use barcodes; auto-generate `CODE_128` barcodes when requested.
2. **Centralized `BarcodeService` (`app/Services/Barcode/BarcodeService.php`)**:
    - Validates `CODE_128`, `EAN_13` (13 digits + GS1 Mod-10 check digit), and `EAN_8` (8 digits + GS1 Mod-10 check digit).
    - Auto-generates unique `CODE_128` barcodes per business (preferring sanitized SKU if valid & unique, otherwise `ABM-{businessId}-{seq}` with collision/transaction safety).
    - Renders inline SVG via `BarcodeGeneratorSVG` with quiet zones.
3. **Label Printing (`products/labels.blade.php`)**:
    - Single-product and bulk-selected label printing with `@media print` CSS, configurable label sizes, quantity bounds (`1..100` per product), batch cap (`max 100` products), and zero navigation clutter.
4. **POS Scanner State Machine (`resources/js/barcode-scanner.js`)**:
    - Explicit states: `idle`, `requesting_permission`, `starting`, `scanning`, `processing`, `paused`, `stopping`, `error`.
    - Rapid-callback deduplication prevents double-adding the same item within a short scan window.
    - Concise user-facing messages: `Ready to scan`, `Opening camera`, `Product added`, `Quantity updated`, `Product not found`, `Invalid barcode`, `Allow camera access to scan`, `Camera is unavailable`, `Connection lost. Try again`, `This product is unavailable`.
5. **POS Barcode Lookup Endpoint (`GET /sales-invoices/barcode-lookup`)**:
    - Protected by `auth`, `active`, `permission:sales.create|sales.edit`, and `throttle:60,1`.
    - Enforces `authorizeBranch` and `business_id` scope.
    - Returns **only** minimal POS fields (`id`, `sku`, `barcode`, `name`, `unit`, `hsn_code`, `selling_price`, `cgst_rate`, `sgst_rate`, `igst_rate`, `cess_rate`) — **never** `purchase_price` or sensitive cost/admin fields.
    - Returns HTTP `422` for inactive products and HTTP `404` for missing/out-of-scope barcodes.
