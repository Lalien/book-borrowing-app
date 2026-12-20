import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  server: {
    // Forward API calls to the Laravel dev server (php artisan serve).
    proxy: {
      '/api': 'http://127.0.0.1:8000',
    },
  },
})
