# PWA Research & Architecture — Aarambh Billing (Business Management System)

## 1. PWA Architecture

Aarambh Billing is an existing Laravel 13 + Blade + Tailwind CSS v4 + Alpine.js 3 + Vite 7 application. The PWA integrates directly into this architecture without introducing a separate SPA or secondary frontend framework:

- **Web App Manifest**: `public/manifest.webmanifest` linked in both `resources/views/layouts/guest.blade.php` and `resources/views/layouts/app.blade.php`.
- **Application Icons**: Branded PNG icons in `public/pwa-icons/` derived from `public/aarambh-logo.jpeg` (`192x192`, `512x512`, `maskable-192x192`, `maskable-512x512`, and `apple-touch-icon.png` at `180x180`).
- **Service Worker**: `public/sw.js` registered from `resources/js/app.js` only in secure contexts when `'serviceWorker' in navigator` and not running under Vite HMR dev mode.
- **Offline Fallback**: `public/offline.html` precached during service worker installation and served on failed navigation requests when offline.
- **Client State (Alpine.js)**: `Alpine.store('pwa')` in `resources/js/app.js` managing `online` / `offline` status, `beforeinstallprompt` / `appinstalled` lifecycle, iOS standalone/guidance detection, and controlled service worker update notifications (`SKIP_WAITING` on explicit user action).

## 2. Official Documentation Consulted

- Web App Manifest: https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Manifest and https://web.dev/learn/pwa/web-app-manifest
- Service Worker API & Lifecycle: https://developer.mozilla.org/en-US/docs/Web/API/Service_Worker_API and https://web.dev/learn/pwa/service-workers
- Cache & CacheStorage API: https://developer.mozilla.org/en-US/docs/Web/API/Cache and https://developer.mozilla.org/en-US/docs/Web/API/CacheStorage
- Offline & Background Operation: https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Offline_and_background_operation and https://web.dev/learn/pwa/assets-and-data
- PWA Installation & `beforeinstallprompt`: https://web.dev/learn/pwa/installation and https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Installing
- PWA Updates: https://web.dev/learn/pwa/update
- Secure Contexts: https://developer.mozilla.org/en-US/docs/Web/Security/Secure_Contexts
- Background Sync Limitations: https://developer.mozilla.org/en-US/docs/Web/API/Background_Synchronization_API
- DevTools & Lighthouse PWA Testing: https://developer.chrome.com/docs/devtools/progressive-web-apps/ and https://developer.chrome.com/docs/lighthouse/
- Laravel 13 Vite Integration: https://laravel.com/docs/13.x/vite
- Vite 7 Static Assets & Manifest: https://vite.dev/guide/assets and https://vite.dev/guide/backend-integration

## 3. Context7 Library Identifiers

- `/laravel/docs` (Laravel 13.x documentation; Context7 served current documentation)
- `/websites/vite_dev` (Vite v7 documentation)
- `/websites/alpinejs_dev` (Alpine.js documentation)

## 4. Documentation Topics Retrieved via Context7

- `/laravel/docs`: `@vite(['resources/css/app.css', 'resources/js/app.js'])` directive behavior, HMR hot-file detection vs production `public/build/manifest.json`, and URL processing caveats for `public/` assets.
- `/websites/vite_dev`: `publicDir` (`public/`) serving static unhashed files at `/` and `build.manifest` JSON structure mapping entrypoints to hashed `build/assets/*` files.
- `/websites/alpinejs_dev`: `Alpine.store()` initialization with `init()` and `alpine:init` lifecycle for reactive global UI state.

## 5. Browser Compatibility Findings

- **Desktop Chrome & Microsoft Edge**: Full support for Web App Manifest, Service Workers, CacheStorage, `beforeinstallprompt`, and `appinstalled`.
- **Android Chrome**: Full support for Web App Manifest, maskable icons, Service Workers, and native install prompt via `beforeinstallprompt`.
- **iOS Safari (iPhone/iPad)**: Supports Service Workers and standalone mode via `<meta name="apple-mobile-web-app-capable" content="yes">` and `apple-touch-icon`, but **does not fire `beforeinstallprompt`**. Users install manually via Share -> Add to Home Screen.
- **Firefox Desktop**: Supports Service Workers and CacheStorage; desktop PWA installation is not supported natively in standard builds.

## 6. Installability Requirements

1. Valid JSON manifest (`manifest.webmanifest`) with `name`, `short_name`, `id`, `start_url`, `scope`, `display: "standalone"`, `theme_color`, `background_color`, and PNG icons (`192x192` and `512x512`, plus `maskable` purpose icons).
2. Served in a Secure Context (`https://` in production, or `http://localhost` / `http://127.0.0.1` in local development).
3. Active Service Worker registered with scope `/` and a `fetch` event handler.

## 7. Service Worker Lifecycle

- **Install**: Precache only non-sensitive static shell assets (`/offline.html`, `/aarambh-logo.jpeg`, `/pwa-icons/icon-192x192.png`, `/pwa-icons/icon-512x512.png`). Do **not** call `self.skipWaiting()` unconditionally so active forms are never disrupted.
- **Activate**: Clean up obsolete caches prefixed with `aarambh-billing-` that do not match the current `CACHE_VERSION`, then call `self.clients.claim()` only when appropriate.
- **Waiting / Update**: When a new worker enters `waiting`, notify the client UI via Alpine store so the user chooses when to apply the update (`postMessage({ type: 'SKIP_WAITING' })`), reloading on `controllerchange`.

## 8. Cache Strategy

- **Precache (`aarambh-billing-static-v1`)**: `/offline.html`, `/aarambh-logo.jpeg`, `/pwa-icons/icon-192x192.png`, `/pwa-icons/icon-512x512.png`, `/pwa-icons/apple-touch-icon.png`.
- **Cache-First (Static Build Assets Only)**: `/build/assets/*` (Vite content-hashed immutable CSS/JS bundles) and `/pwa-icons/*`.
- **Network-Only (Strict)**:
    - All non-GET requests (`POST`, `PUT`, `PATCH`, `DELETE`).
    - All `/api/*` requests.
    - All authenticated HTML pages, `/login`, `/logout`, `/dashboard`, `/sales-invoices`, `/purchase-invoices`, `/reports`, `/gst`, `/stocks`, `/customers`, `/suppliers`, `/users`, `/settings`, and export downloads (`pdf`, `xlsx`, `csv`).
    - **Navigation fallback**: For `request.mode === 'navigate'`, always attempt network first (`fetch(request)`). If the network fails (offline), serve `/offline.html` from cache — never serve cached authenticated HTML.

## 9. Offline Strategy

- Display a non-intrusive offline/reconnected status banner in the UI (`navigator.onLine` + `online`/`offline` window events).
- Serve `public/offline.html` on failed navigation with clear explanation that live inventory, GST invoicing, and reports require server connectivity, plus a "Retry connection" button.
- No fake offline business data, no silent offline transaction queuing, and no IndexedDB storage of business records or credentials.

## 10. Security Considerations

- **Zero sensitive caching**: Authenticated HTML, API JSON, exports, and session responses are never written to `CacheStorage`.
- **No token/cookie storage in CacheStorage or IndexedDB**: Session cookies and CSRF tokens remain strictly server/browser-managed.
- **Secure Contexts**: Registration checks `window.isSecureContext` and `'serviceWorker' in navigator`.
- **No Vite HMR interference**: Skip SW registration when Vite dev server is active or if `vite` HMR client is detected (`import.meta.hot`).

## 11. Update Strategy

- Versioned cache key (`CACHE_VERSION = 'v1'`) in `public/sw.js`.
- Registration checks for updates on load and listens for `updatefound` -> `installed` when `navigator.serviceWorker.controller` exists.
- Shows a quiet "Update available" toast/banner with an "Update now" action; clicking sends `SKIP_WAITING` to the waiting worker and reloads once `controllerchange` fires.

## 12. Laravel Integration Approach

- Static PWA files live in `public/` (`manifest.webmanifest`, `sw.js`, `offline.html`, `icons/`), served directly by Apache/Laravel at `/` without altering `vite.config.js` entry points or database schemas.
- `resources/views/layouts/guest.blade.php` and `resources/views/layouts/app.blade.php` include manifest link, `theme-color`, Apple touch icon, and Alpine-powered PWA status/install/update UI.

## 13. Package Compatibility

- No external npm or Composer PWA packages are required. Native Web App Manifest + Service Worker + CacheStorage + Vite 7 + Alpine.js 3 avoids version conflicts with Laravel 13, PHP 8.5, Tailwind v4, and Windows/XAMPP.

## 14. Known Limitations

- Production installation requires HTTPS; local testing works on `http://localhost:8088` (secure context exception for `localhost`).
- iOS Safari does not support `beforeinstallprompt`; manual Add to Home Screen instructions are provided.
- Offline mode intentionally blocks mutations (sales, purchases, stock transfers, returns) to preserve ACID integrity and GST/stock accuracy.
