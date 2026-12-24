import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

const api = 'http://localhost:8010'

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5180,
    strictPort: true,
    // Send API calls through Vite so the browser sees one origin.
    // This lets the login cookie work without any CORS setup.
    proxy: {
      '/api': api,
      '/sanctum': api,
    },
  },
})
