import { createHash } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

function resolveReleaseSemver() {
    const pkg = JSON.parse(fs.readFileSync(path.resolve('package.json'), 'utf8'));
    return String(process.env.APP_RELEASE_VERSION || pkg.version || '1.0.0').replace(/^v/, '');
}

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
            const semver = resolveReleaseSemver();
            const sw = fs.readFileSync(swPath, 'utf8');
            const updated = sw.replace(
                /const CACHE_VERSION = '[^']+';/,
                `const CACHE_VERSION = 'v${semver}-${hash}';`
            );
            if (updated !== sw) {
                fs.writeFileSync(swPath, updated, 'utf8');
            }

            const versionPath = path.resolve('public/build/version.json');
            fs.writeFileSync(
                versionPath,
                JSON.stringify(
                    {
                        version: `v${semver}`,
                        semver,
                        build: hash,
                        cache_version: `v${semver}-${hash}`,
                        built_at: new Date().toISOString(),
                    },
                    null,
                    2
                ) + '\n',
                'utf8'
            );
        },
    };
}

export default defineConfig({
    define: {
        __APP_VERSION__: JSON.stringify(`v${resolveReleaseSemver()}`),
    },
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
