import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    // The Laravel plugin refuses to run inside Vitest.
    plugins: [vue(), process.env.VITEST ? null : laravel({ input: 'resources/js/app.ts' })],
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        // The browser is outside the container.
        hmr: { host: 'localhost' },
        cors: { origin: 'http://localhost:8000' },
    },
    test: { environment: 'jsdom', include: ['resources/js/**/*.test.ts'] },
});
