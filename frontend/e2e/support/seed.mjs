import { execFileSync } from 'node:child_process'
import fs from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import { BACKEND_DIR, SEED_SCRIPT, backendEnv } from './env.mjs'

let counter = 0

/** Runs seed.php against the E2E database and returns the created ids by key. */
export function seed(spec) {
  const out = path.join(os.tmpdir(), `dms-e2e-seed-${process.pid}-${Date.now()}-${counter++}.json`)
  try {
    execFileSync('php', ['artisan', 'tinker', `--execute=require '${SEED_SCRIPT}';`], {
      cwd: BACKEND_DIR,
      env: { ...backendEnv(), E2E_SPEC: JSON.stringify(spec), E2E_OUT: out },
      stdio: ['ignore', 'pipe', 'pipe'],
      timeout: 60_000,
    })
    return JSON.parse(fs.readFileSync(out, 'utf8'))
  } finally {
    fs.rmSync(out, { force: true })
  }
}
