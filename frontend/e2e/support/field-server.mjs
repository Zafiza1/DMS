// T-087 webServer: builds the production frontend and serves it the way deploy/gcp/nginx.conf does, so the field PWA
// runs with its real service worker and the real security headers (ADR-0006 D1 CSP). Routing mirrors nginx:
// /api and /up → Laravel (the E2E backend), /app/* → field.html unless a file exists, everything else → index.html.
import { spawnSync } from 'node:child_process'
import fs from 'node:fs'
import http from 'node:http'
import path from 'node:path'
import { pathToFileURL } from 'node:url'
import { API_URL, FIELD_DIST, FIELD_PORT, NGINX_CONF } from './env.mjs'

/** The server-level `add_header` lines of nginx.conf (those before the first `location`), as a header map. */
export function nginxHeaders(conf = fs.readFileSync(NGINX_CONF, 'utf8')) {
  const server = conf.slice(conf.indexOf('server {'))
  const head = server.slice(0, server.search(/^\s*location\s/m)) // a directive at line start, not the word in a comment
  return Object.fromEntries([...head.matchAll(/^\s*add_header\s+([\w-]+)\s+"([^"]*)"\s+always;/gm)].map((m) => [m[1], m[2]]))
}

const TYPES = {
  '.html': 'text/html; charset=utf-8', '.js': 'application/javascript', '.css': 'text/css', '.svg': 'image/svg+xml',
  '.png': 'image/png', '.woff2': 'font/woff2', '.json': 'application/json', '.webmanifest': 'application/manifest+json', '.ico': 'image/x-icon',
}

function build() {
  const r = spawnSync('npx', ['vite', 'build', '--outDir', FIELD_DIST, '--emptyOutDir', '--logLevel', 'error'], { cwd: path.resolve(FIELD_DIST, '../../..'), stdio: 'inherit', shell: true })
  if (r.status !== 0) process.exit(r.status ?? 1)
}

function fileFor(urlPath) {
  const clean = path.normalize(decodeURIComponent(urlPath)).replace(/^([/\\])+/, '')
  const full = path.join(FIELD_DIST, clean)
  if (!full.startsWith(FIELD_DIST)) return null
  return fs.existsSync(full) && fs.statSync(full).isFile() ? full : null
}

function proxy(req, res) {
  const target = new URL(req.url, API_URL)
  const up = http.request(target, { method: req.method, headers: { ...req.headers, host: target.host } }, (r) => {
    res.writeHead(r.statusCode ?? 502, r.headers) // nginx hides Laravel's copies of its own headers; the API CSP passes through
    r.pipe(res)
  })
  up.on('error', () => { res.writeHead(502); res.end() })
  req.pipe(up)
}

export function startFieldServer() {
  const security = nginxHeaders()
  return http.createServer((req, res) => {
    const urlPath = (req.url || '/').split('?')[0]
    if (/^\/(api|up)(\/|$)/.test(urlPath)) return proxy(req, res)
    const file = fileFor(urlPath) ?? path.join(FIELD_DIST, urlPath === '/app' || urlPath.startsWith('/app/') ? 'field.html' : 'index.html')
    const noStore = /(index|field)\.html$|\/app\/(sw\.js|manifest\.webmanifest)$/.test(file.replaceAll('\\', '/'))
    res.writeHead(200, { ...security, 'Content-Type': TYPES[path.extname(file)] ?? 'application/octet-stream', 'Cache-Control': noStore ? 'no-cache' : 'max-age=31536000' })
    fs.createReadStream(file).pipe(res)
  }).listen(FIELD_PORT, 'localhost')
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  build()
  startFieldServer()
}
