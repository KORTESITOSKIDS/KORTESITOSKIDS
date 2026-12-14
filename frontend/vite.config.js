import { readFileSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'
import { VitePWA } from 'vite-plugin-pwa'
import { brandLetters } from './src/components/layout/brand/brandLetters.js'

const variables = readFileSync(new URL('./src/assets/styles/variables.css', import.meta.url), 'utf8')

function brandColor(name) {
  const color = variables.match(new RegExp(`--color-${name}:\\s*(#[a-f0-9]{6})\\s*;`, 'i'))?.[1]
  if (!color) throw new Error(`Missing hex color --color-${name} in variables.css.`)
  return color
}

const themeColor = brandColor('primary')
const startupTemplate = new URL('./src/components/layout/brand/startup-screen.html', import.meta.url)

function renderStartupScreen() {
  const [initial, ...letters] = brandLetters
  const wordmark = letters.map(({ char, color }, index) =>
    `<span class="${color}" style="--startup-letter-delay: ${index * 32}ms">${char}</span>`,
  ).join('')

  return readFileSync(startupTemplate, 'utf8').trimEnd()
    .replace('<!-- brand-initial -->', initial.char)
    .replace('<!-- brand-letters -->', wordmark)
}

export default defineConfig({
  devtools: {
    apply: 'serve',
  },
  plugins: [
    vue(),
    tailwindcss(),
    {
      name: 'site-entry',
      transformIndexHtml(html) {
        return {
          html: html.replace('<!-- startup-screen -->', renderStartupScreen()),
          tags: [{ tag: 'meta', attrs: { name: 'theme-color', content: themeColor }, injectTo: 'head' }],
        }
      },
    },
    VitePWA({
      injectRegister: 'script-defer',
      includeManifestIcons: false,
      manifest: {
        id: '/',
        name: 'Kortesitos Kids',
        short_name: 'Kortesitos Kids',
        lang: 'es',
        start_url: '/',
        scope: '/',
        display: 'standalone',
        theme_color: themeColor,
        background_color: brandColor('bg'),
        icons: [
          { src: '/icons/pwa-192.png', sizes: '192x192', type: 'image/png', purpose: 'any' },
          { src: '/icons/pwa-512.png', sizes: '512x512', type: 'image/png', purpose: 'any' },
          { src: '/icons/pwa-maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
        ],
      },
      workbox: {
        globPatterns: ['assets/**/*.{js,css,woff2}'],
        navigateFallback: null,
      },
    }),
  ],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    // Tunnels send their own Host header and Vite blocks unknown hosts.
    // A leading dot allows every subdomain of that tunnel service.
    allowedHosts: ['.ngrok-free.app', '.ngrok.app', '.trycloudflare.com', '.devtunnels.ms', '.loca.lt'],
  },
})
