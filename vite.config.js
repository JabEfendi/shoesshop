import { cpSync, createReadStream, existsSync, statSync } from 'node:fs';
import { extname, resolve, sep } from 'node:path';
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Vercel menetapkan env VERCEL=1. Build Laravel tetap ke public/build.
const IS_VERCEL = Boolean(process.env.VERCEL);
const OUT_DIR = IS_VERCEL ? 'dist' : 'public/build';

const copyPublicAssets = {
    name: 'copy-public-assets',
    configureServer(server) {
        const publicRoot = resolve('public');

        server.middlewares.use((request, response, next) => {
            const pathname = new URL(request.url || '/', 'http://localhost').pathname;
            if (!pathname.startsWith('/assets/') && !pathname.startsWith('/3d-assets/')) return next();

            const filePath = resolve(publicRoot, `.${decodeURIComponent(pathname)}`);
            if (!filePath.startsWith(`${publicRoot}${sep}`) || !existsSync(filePath)) return next();

            const stats = statSync(filePath);
            if (!stats.isFile()) return next();

            const contentTypes = {
                '.css': 'text/css; charset=utf-8',
                '.glb': 'model/gltf-binary',
                '.gltf': 'model/gltf+json',
                '.ico': 'image/x-icon',
                '.js': 'application/javascript; charset=utf-8',
                '.json': 'application/json',
                '.jpeg': 'image/jpeg',
                '.jpg': 'image/jpeg',
                '.png': 'image/png',
                '.svg': 'image/svg+xml',
                '.webp': 'image/webp',
            };
            response.statusCode = 200;
            response.setHeader('Content-Type', contentTypes[extname(filePath).toLowerCase()] || 'application/octet-stream');
            response.setHeader('Content-Length', stats.size);
            response.setHeader('Accept-Ranges', 'bytes');
            if (request.method === 'HEAD') return response.end();
            createReadStream(filePath).pipe(response);
        });
    },
    closeBundle() {
        const source = resolve('public/assets');
        const destination = resolve(OUT_DIR, 'assets');
        const modelsSource = resolve('public/3d-assets');
        const modelsDestination = resolve(OUT_DIR, '3d-assets');
        const faviconSource = resolve('public/favicon.svg');
        const faviconDestination = resolve(OUT_DIR, 'favicon.svg');

        if (existsSync(source)) {
            cpSync(source, destination, {
                recursive: true,
                filter: (path) => {
                    const normalized = path.replace(/\\/g, '/');

                    // Jangan ikut menyalin aset internal / file mentah ke build publik.
                    return !/\/(3d-models|evid|pemanis)(\/|$)/.test(normalized);
                },
            });
        }

        if (existsSync(modelsSource)) {
            cpSync(modelsSource, modelsDestination, { recursive: true });
        }

        if (existsSync(faviconSource)) {
            cpSync(faviconSource, faviconDestination);
        }
    },
};

export default defineConfig(({ command }) => ({
    base: IS_VERCEL ? '/' : command === 'build' ? '/build/' : '/',
    plugins: [react(), copyPublicAssets],
    resolve: {
        alias: {
            '@inertiajs/react': resolve('resources/js/static/inertia.jsx'),
        },
    },
    publicDir: false,
    build: {
        outDir: OUT_DIR,
        manifest: IS_VERCEL ? false : 'manifest.json',
        emptyOutDir: true,
        rollupOptions: {
            input: IS_VERCEL ? resolve('index.html') : resolve('resources/js/app.jsx'),
        },
    },
}));
