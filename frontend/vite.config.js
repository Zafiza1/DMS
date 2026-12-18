import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

const STATIC_SHELL = ['/field.html', '/app/manifest.webmanifest', '/app/icons/icon-192.png', '/app/icons/icon-512.png', '/favicon.svg']

/**
 * Field PWA (T-082, ADR-0006 D1/D3): serves `/app/*` from field.html in dev and emits `app/sw.js` (scope `/app/`)
 * with the precache list of the field entry only (hashed assets named in the built field.html + the static shell).
 * No API response or trip data is ever listed.
 */
function fieldPwa() {
  return {
    name: 'dms-field-pwa',
    enforce: 'post',
    configureServer(server) {
      server.middlewares.use((req, _res, next) => {
        const path = (req.url || '').split('?')[0]
        const isFile = /\.[a-z0-9]+$/i.test(path)
        if (path.startsWith('/app/') && !isFile) req.url = '/field.html'
        else if (path === '/app') req.url = '/field.html'
        next()
      })
    },
    generateBundle(_options, bundle) {
      const html = bundle['field.html']
      const text = html ? String(html.source) : ''
      const assets = [...text.matchAll(/(?:src|href)="(\/assets\/[^"]+)"/g)].map((m) => m[1])
      const urls = [...new Set([...STATIC_SHELL, ...assets])]
      const template = readFileSync(fileURLToPath(new URL('./src/field/sw.js', import.meta.url)), 'utf8')
      const version = String(urls.join('|').length) + '-' + urls.join('|').split('').reduce((h, c) => (h * 31 + c.charCodeAt(0)) >>> 0, 7)
      const source = template
        .replace('/*__PRECACHE__*/[]', JSON.stringify(urls))
        .replace('/*__VERSION__*/"dev"', JSON.stringify(version))
      this.emitFile({ type: 'asset', fileName: 'app/sw.js', source })
    },
  }
}

// The API the dev and preview servers proxy /api to. The E2E suite points it at its own backend (T-036).
const apiTarget = process.env.DMS_API_PROXY || 'http://localhost:8000'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), tailwindcss(), fieldPwa()],
  // Vitest: unit and component tests only; e2e/ holds the Playwright suite (`npm run e2e`).
  test: { exclude: ['**/node_modules/**', '**/dist/**', 'e2e/**'] },
  build: {
    rollupOptions: {
      input: {
        main: fileURLToPath(new URL('./index.html', import.meta.url)),
        field: fileURLToPath(new URL('./field.html', import.meta.url)),
      },
    },
  },
  server: {
    proxy: {
      '/api': apiTarget,
    },
  },
  preview: {
    proxy: {
      '/api': apiTarget,
    },
  },
})
