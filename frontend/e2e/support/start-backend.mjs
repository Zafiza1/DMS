// Playwright webServer command: build a fresh throwaway database, then serve the API (T-036).
import { spawn, spawnSync } from 'node:child_process'
import fs from 'node:fs'
import { API_PORT, BACKEND_DIR, E2E_USERS, SQLITE_FILE, backendEnv } from './env.mjs'
import { seed } from './seed.mjs'

const env = backendEnv()
fs.rmSync(SQLITE_FILE, { force: true })
fs.closeSync(fs.openSync(SQLITE_FILE, 'w'))

const migrate = spawnSync('php', ['artisan', 'migrate:fresh', '--seed', '--force'], { cwd: BACKEND_DIR, env, stdio: 'inherit' })
if (migrate.status !== 0) process.exit(migrate.status ?? 1)

// One login per role of the APR-0008 model. Outside `testing` the seed creates only the primary Super Admin, so the
// suite creates its own users. Two Managers: nobody approves their own plan or change (SOD), so a second one decides.
seed({ users: E2E_USERS })
if (env.CACHE_STORE !== 'array') spawnSync('php', ['artisan', 'cache:clear'], { cwd: BACKEND_DIR, env, stdio: 'ignore' }) // no lock or throttle left from a previous run

const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${API_PORT}`, '--no-reload'], { cwd: BACKEND_DIR, env, stdio: 'inherit' })
server.on('exit', (code) => process.exit(code ?? 0))
for (const sig of ['SIGINT', 'SIGTERM']) process.on(sig, () => { server.kill(); process.exit(0) })
