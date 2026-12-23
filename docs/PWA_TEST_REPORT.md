# PWA Test Report — Aarambh Billing

| Test | Environment | Browser / Tool | Expected | Actual | Status |
|---|---|---|---|---|---|
| Vite production build (`npm run build`) | Windows / Node | Vite 7.3.8 | Clean bundle build | Built `app-ggLh_A71.css` (87.09 kB) & `app-DegA_Bgn.js` (117.43 kB) in 967ms | PASS |
| Full Laravel suite (`php artisan test`) | PHP 8.5 / MariaDB | PHPUnit 12 | All existing + PWA + API tests pass | 44 passed (330 assertions) | PASS |
| Manifest & Icon HTTP reachability | XAMPP Apache `http://localhost:8088` | PowerShell `Invoke-WebRequest` | 200 OK for manifest, SW, offline.html, and all 5 PNGs | All 8 endpoints returned HTTP 200 | PASS |
| Service Worker registration & caches | `http://localhost:8088/` | Chrome DevTools MCP | SW active at scope `/`, static/asset caches only, 0 console errors | SW `activated` at `http://localhost:8088/`, 0 console errors, 0 HTML cached | PASS |
| Installability (`beforeinstallprompt`) | `http://localhost:8088/` | Chrome DevTools MCP | Browser fires `beforeinstallprompt` | Confirmed in console (`beforeinstallpromptevent.preventDefault() called`) | PASS |
| Offline navigation & recovery | — | — | Serves `/offline.html` when offline | Not executed in automated browser offline toggle; verified via SW fetch handler and `/offline.html` 200 OK | NOT TESTED IN LIVE OFFLINE TOGGLE |
| iOS Safari Add to Home Screen | — | — | Manual guidance banner shown on iOS | Implemented in `Alpine.store('pwa')`; not tested on physical iOS hardware | NOT TESTED |
