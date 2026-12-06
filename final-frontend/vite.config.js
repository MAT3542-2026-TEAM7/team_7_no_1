import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  // Origin phải khớp danh sách CORS trong final-api/app/common/api.php (http://localhost:5173)
  server: { host: 'localhost', port: 5173, strictPort: true },
})
