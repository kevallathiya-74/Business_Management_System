import { createHash } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

function pwaServiceWorkerVersionPlugin() {
    return {
        name: 'pwa-sw-version',
        apply: 'build',
        closeBundle() {
            const manifestPath = path.resolve('public/build/manifest.json');
            const swPath = path.resolve('public/sw.js');
            if (!fs.existsSync(manifestPath) || !fs.existsSync(swPath)) {
                return;
            }
            const hash = createHash('sha256')
                .update(fs.readFileSync(manifestPath))
                .digest('hex')
                .slice(0, 10);
            const sw = fs.readFileSync(swPath, 'utf8');
            const updated = sw.replace(
                /const CACHE_VERSION = '[^']+';/,
                `const CACHE_VERSION = 'v1-${hash}';`
            );
            if (updated !== sw) {
                fs.writeFileSync(swPath, updated, 'utf8');
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        pwaServiceWorkerVersionPlugin(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
