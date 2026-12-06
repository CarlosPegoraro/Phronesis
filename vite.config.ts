import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
export default defineConfig({
 plugins: [laravel({ input: ['resources/js/app.tsx'], refresh: true }), react(), tailwindcss()],
 build: {
  rollupOptions: {
   output: {
    manualChunks(id) {
     if (!id.includes('node_modules')) return;
     if (id.includes('@tiptap') || id.includes('prosemirror')) return 'editor';
     if (id.includes('lodash')) return 'utilities';
     if (id.includes('katex')) return 'math';
     if (id.includes('lucide-react')) return 'icons';
     return 'vendor';
    },
   },
  },
 },
 server: { host: '0.0.0.0', port: 5173, hmr: { host: 'localhost' } },
});
