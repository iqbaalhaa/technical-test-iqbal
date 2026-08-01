import { fileURLToPath, URL } from 'node:url'

import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue(), vueDevTools(), tailwindcss()],
  server: {
    port: 5173,
    // Backend hanya mengizinkan permintaan dari porta ini. Tanpa strictPort,
    // Vite diam-diam berpindah ke porta lain saat 5173 terpakai dan seluruh
    // pemanggilan API akan ditolak CORS tanpa penjelasan yang jelas.
    strictPort: true,
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
})
