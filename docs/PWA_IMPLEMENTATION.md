# PWA Implementation — Aarambh Billing

## Files Created

- `public/manifest.webmanifest`
- `public/sw.js`
- `public/offline.html`
- `public/pwa-icons/icon-192x192.png`
- `public/pwa-icons/icon-512x512.png`
- `public/pwa-icons/maskable-192x192.png`
- `public/pwa-icons/maskable-512x512.png`
- `public/pwa-icons/apple-touch-icon.png`
- `tests/Feature/PwaAssetsAndHeadersTest.php`
- `docs/PWA_RESEARCH.md`
- `docs/PWA_IMPLEMENTATION.md`
- `docs/PWA_TEST_REPORT.md`

## Files Modified

- `resources/js/app.js`: Added `Alpine.store('pwa')` for network status, `beforeinstallprompt` / `appinstalled`, iOS Add to Home Screen hint, and service worker registration/update handling (`SKIP_WAITING` on user click).
- `resources/views/layouts/guest.blade.php`: Added manifest link, `theme-color`, `mobile-web-app-capable`, Apple touch icon metadata, and offline status bar.
- `resources/views/layouts/app.blade.php`: Added manifest link, `theme-color`, `mobile-web-app-capable`, Apple touch icon metadata, topbar Install App / Add to Home triggers, and offline/reconnected/update banners.

## Manifest Configuration (`public/manifest.webmanifest`)

- `id`: `"/"`
- `name`: `"Aarambh Billing"`
- `short_name`: `"Aarambh"`
- `start_url`: `"/"`
- `scope`: `"/"`
- `display`: `"standalone"`
- `theme_color`: `"#047857"`
- `background_color`: `"#f8fafc"`
- `icons`: `192x192` (`any`), `512x512` (`any`), `192x192` (`maskable`), `512x512` (`maskable`) under `/pwa-icons/` (avoiding XAMPP Apache's global `/icons/` alias).
- `shortcuts`: `/dashboard`, `/sales-invoices`, `/stocks`.

## Service Worker & Cache Policy (`public/sw.js`)

- **Precache (`aarambh-billing-static-v1`)**: `/offline.html`, `/aarambh-logo.jpeg`, `/pwa-icons/icon-192x192.png`, `/pwa-icons/icon-512x512.png`, `/pwa-icons/apple-touch-icon.png`.
- **Cache-First (`aarambh-billing-assets-v1`)**: `/build/assets/*`, `/pwa-icons/*`, `/aarambh-logo.jpeg`, `/manifest.webmanifest`.
- **Network-Only**: All `POST`/`PUT`/`PATCH`/`DELETE` requests, `/api/*`, `/login`, `/logout`, and all authenticated routes.
- **Navigation**: Network-first; falls back to `/offline.html` only when offline.

## Production Deployment Requirements

1. Serve over **HTTPS** with a valid TLS certificate (required for Service Workers outside `localhost`).
2. Point web server document root to `public/`.
3. Run `npm run build` on deploy so Vite hashes assets in `public/build/assets/`.
4. When releasing breaking static shell changes, bump `CACHE_VERSION` in `public/sw.js` so old `aarambh-billing-*` caches are purged on activation.
