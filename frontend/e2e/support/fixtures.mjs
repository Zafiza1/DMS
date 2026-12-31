// Shared Playwright fixtures for the DMS E2E suite (T-036, T-016).
//   seed(spec)      create vehicles / crew / validated requests in the E2E database (see seed.php)
//   open(role)      a page already logged in as that role (saved login, no throttled re-login)
//   api(role)       JSON calls to the API as that role — for setup and for "the server refuses" checks
import fs from 'node:fs'
import path from 'node:path'
import { test as base, expect } from '@playwright/test'
import { API_URL, AUTH_DIR } from './env.mjs'
import { seed } from './seed.mjs'

const tokenOf = (role) => {
  const state = JSON.parse(fs.readFileSync(path.join(AUTH_DIR, `${role}.json`), 'utf8'))
  return state.origins[0].localStorage.find((x) => x.name === 'dms_token').value
}

export function apiAs(role) {
  const token = tokenOf(role)
  const call = async (method, url, body) => {
    const res = await fetch(`${API_URL}/api/v1${url}`, {
      method,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
    const json = await res.json().catch(() => ({}))
    return { status: res.status, body: json, data: json.data }
  }
  return {
    get: (url) => call('GET', url),
    post: (url, body = {}) => call('POST', url, body),
    patch: (url, body) => call('PATCH', url, body),
    put: (url, body) => call('PUT', url, body),
  }
}

export const test = base.extend({
  // Playwright's fixture callback is named `provide` (not `use`) so the React hooks lint rule leaves it alone.
  seed: async ({}, provide) => { await provide(seed) }, // eslint-disable-line no-empty-pattern
  api: async ({}, provide) => { await provide(apiAs) }, // eslint-disable-line no-empty-pattern
  open: async ({ browser }, provide) => {
    const contexts = []
    await provide(async (role) => {
      const context = await browser.newContext({ storageState: path.join(AUTH_DIR, `${role}.json`) })
      contexts.push(context)
      return context.newPage()
    })
    await Promise.all(contexts.map((c) => c.close()))
  },
})

export { expect }

let unique = 0
/** A short token that is unique within the run, for location names and the like. */
export const uniqueTag = () => `${Date.now().toString(36)}${(unique++).toString(36)}`.toUpperCase()

/** A planning date far in the future, distinct per call, so tests never share a vehicle-day. */
let day = 0
export function planDate() {
  const d = new Date(Date.UTC(2027, 2, 1 + day++))
  return d.toISOString().slice(0, 10)
}

/**
 * A POST /plans document: one trip carrying every given request in full. `requests` are seed results
 * ({id, itemId, locationIds}); `qty` is each request's quantity.
 */
export function planDoc({ requests, vehicle, driver, date, qty = 100, shift = null, notes = 'E2E plan' }) {
  return {
    notes,
    shipments: requests.map((r, i) => ({ key: `s${i}`, distribution_request_id: r.id, planned_qty: [{ request_item_id: r.itemId, qty: Array.isArray(qty) ? qty[i] : qty }] })),
    trips: [{
      key: 't0',
      vehicle_id: vehicle.id,
      trip_date: date,
      shift,
      scheduled_depart_at: `${date}T08:00:00+07:00`,
      planned_arrival_at: `${date}T11:00:00+07:00`,
      planned_return_at: `${date}T14:00:00+07:00`,
      crew: driver ? [{ crew_member_id: driver.id, role: 'driver' }] : [],
      shipment_keys: requests.map((_, i) => `s${i}`),
      stops: [
        { role: 'depot', label: 'Gudang' },
        ...requests.flatMap((r) => r.locationIds.map((id, k) => ({ role: k === 0 ? 'pickup' : 'delivery', label: `${r.code} ${k === 0 ? 'pickup' : 'delivery'}`, request_location_id: id }))),
        { role: 'return', label: 'Gudang' },
      ],
    }],
  }
}

/** Setup helper: create a draft plan through the API as `role`; returns the plan resource. */
export async function createPlan(api, role, doc) {
  const res = await apiAs(role).post('/plans', doc)
  expect(res.status, JSON.stringify(res.body)).toBe(201)
  return res.data
}

/** Setup helper: take a draft plan to pending_approval (as `role`) or on to active (approved by `approver`). */
export async function submitPlan(plan, role = 'supervisor') {
  const res = await apiAs(role).post(`/plans/${plan.id}/submit`, { expected_updated_at: plan.updatedAt })
  expect(res.status, JSON.stringify(res.body)).toBe(200)
  return res.data
}
export async function approvePlan(plan, role = 'manager') {
  const res = await apiAs(role).post(`/plans/${plan.id}/approve`, { expected_updated_at: plan.updatedAt })
  expect(res.status, JSON.stringify(res.body)).toBe(200)
  return res.data
}

/**
 * Wait until the wall clock is past the second of `updatedAt`. `updatedAt` (the `expected_updated_at` concurrency
 * token) has whole-second precision, so API writes within the same second as `updatedAt` keep the same token; call
 * this before writes that must produce a new version token. The backend runs on this machine, so its clock is ours.
 */
export async function waitForNextVersionSecond(updatedAt) {
  const waitMs = Date.parse(updatedAt) + 1000 - Date.now()
  if (waitMs > 0) await new Promise((resolve) => setTimeout(resolve, waitMs + 50))
}

/**
 * Setup helper: fresh data plus a clean draft plan built through the API as `role`.
 * `vehicles: 2` also seeds a spare truck for change-request tests.
 */
export async function draftPlan(seedFn, api, { role = 'supervisor', requests = 1, spareVehicle = false } = {}) {
  const date = planDate()
  const data = seedFn({
    vehicles: [{ key: 'v', capacity_weight_kg: 3000 }, ...(spareVehicle ? [{ key: 'spare', capacity_weight_kg: 3000 }] : [])],
    crew: [{ key: 'd' }],
    requests: Array.from({ length: requests }, (_, i) => ({ key: `r${i}`, qty: 10, weight_kg: 100 })),
  })
  const reqs = Object.values(data.requests)
  const plan = await createPlan(api, role, planDoc({ requests: reqs, vehicle: data.vehicles.v, date, qty: 10 }))
  expect(plan.validation.errors, JSON.stringify(plan.validation)).toBe(0)
  return { plan, data, reqs, date }
}

/** Evidence for the review (T-036): a full-page screenshot attached to the test report under `name`. */
export async function evidence(page, name) {
  await test.info().attach(name, { body: await page.screenshot({ fullPage: true }), contentType: 'image/png' })
}
