import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// PWA plugin is configured at the end of the project, not in the prototype.
export default defineConfig({
  devtools: {
    apply: 'serve',
  },
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    // Tunnels send their own Host header and Vite blocks unknown hosts.
    // A leading dot allows every subdomain of that tunnel service.
    allowedHosts: ['.ngrok-free.app', '.ngrok.app', '.trycloudflare.com', '.devtunnels.ms', '.loca.lt'],
  },
})
