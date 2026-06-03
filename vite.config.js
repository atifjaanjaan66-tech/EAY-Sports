import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    build: {
        // Increase the chunk size limit to avoid the warning for slightly larger chunks
        chunkSizeWarningLimit: 1000,
        rollupOptions: {
            output: {
                // Split large dependencies into separate chunks
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        return 'vendor'; // Groups all node_modules into a 'vendor' chunk
                    }
                }
            }
        }
    }
});
