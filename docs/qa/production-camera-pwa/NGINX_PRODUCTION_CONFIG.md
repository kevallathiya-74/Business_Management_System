# Production Nginx Configuration — Aarambh Billing

Production (`https://aarambhitsolution.in/`) runs on **AWS EC2 + Nginx** behind **Cloudflare** (per `.github/workflows/ci-cd.yml`).
Nginx ignores `public/.htaccess`. Update your Nginx server block (e.g. `/etc/nginx/conf.d/bms.conf` or `/etc/nginx/sites-available/bms`) with:

```nginx
# Allow camera only on same origin (self); keep geolocation and microphone blocked
add_header Permissions-Policy "geolocation=(), microphone=(), camera=(self)" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;

# Never cache service worker or manifest so installed PWAs detect updates immediately
location = /sw.js {
    add_header Cache-Control "no-cache, no-store, must-revalidate, max-age=0" always;
    add_header Pragma "no-cache" always;
    add_header Permissions-Policy "geolocation=(), microphone=(), camera=(self)" always;
    try_files $uri =404;
}

location = /manifest.webmanifest {
    add_header Cache-Control "no-cache, no-store, must-revalidate, max-age=0" always;
    try_files $uri =404;
}

# Cache immutable Vite-hashed assets for 1 year
location ^~ /build/assets/ {
    add_header Cache-Control "public, max-age=31536000, immutable" always;
    try_files $uri =404;
}
```

Then run on EC2:
```bash
sudo nginx -t && sudo systemctl reload nginx
```
And in **Cloudflare Dashboard -> Caching -> Configuration**, click **Purge Everything** once (and verify no Cloudflare Transform Rule is setting `Permissions-Policy: camera=()`).
