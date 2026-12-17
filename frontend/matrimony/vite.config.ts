import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath, URL } from 'node:url';

// Dev: /api is proxied to Laravel, so no CORS setup is needed locally.
// Production: set VITE_API_BASE_URL to the API origin, e.g. https://api.example.com/api/v1/matrimony
export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  server: {
    port: 5174,
    strictPort: true, // fail instead of moving to another port
    host: true,
    proxy: { '/api': { target: process.env.VITE_DEV_API_TARGET || 'http://127.0.0.1:8000', changeOrigin: true } },
  },
});
