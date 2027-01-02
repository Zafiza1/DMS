// The last step of a request: the driver reports a partial delivery, the office closes it and sends the rest again.
import { CLIENT_VERSION } from '../../src/field/constants.js'
import { API_URL } from '../support/env.mjs'
import { expect, test } from '../support/fixtures.mjs'

test('a partly delivered request is closed and the rest becomes a new request', async ({ seed, open, request }) => {
  const driver = `e2eclose${Date.now().toString(36)}`
  const trip = seed({ fieldTrips: [{ key: 't', driver, qty: 10 }] }).fieldTrips.t
  const deviceId = crypto.randomUUID()
  const client = { Accept: 'application/json', 'X-Client-Version': CLIENT_VERSION }
  const login = await request.post(`${API_URL}/api/v1/auth/field-login`, { headers: client, data: { username: driver, password: 'password', device_name: 'E2E', device_id: deviceId } })
  expect(login.ok(), await login.text()).toBeTruthy()
  const headers = { ...client, Authorization: `Bearer ${(await login.json()).token}`, 'X-Device-Id': deviceId }
  const detail = await (await request.get(`${API_URL}/api/v1/field/trips/${trip.tripId}`, { headers })).json()
  const answers = detail.checklistTemplate.map((i) => ({ key: i.key, ok: true }))
  const event = (type, payload = {}) => ({ client_event_id: crypto.randomUUID(), trip_id: trip.tripId, plan_version: trip.planVersion, type, client_at: new Date().toISOString(), payload })
  const sent = await request.post(`${API_URL}/api/v1/field/events/batch`, { headers, data: { sentAt: new Date().toISOString(), events: [
    event('checkin'), event('checklist.submit', { items: answers }), event('trip.start'),
    event('stop.complete', { stop_id: trip.stopId, result: 'partial', items: [{ request_item_id: trip.itemId, actual_qty: 6 }], exception_reason: 'Toko penuh' }),
  ] } })
  expect((await sent.json()).results.map((r) => r.status)).toEqual(Array(4).fill('accepted'))

  const page = await open('supervisor')
  await page.goto('/requests?tab=closing')
  await page.locator(`a[href="/requests/${trip.requestId}"]:visible`).first().click()
  await expect(page.getByText('6 of 10 koli')).toBeVisible()
  const form = page.getByRole('form', { name: 'Close request' })
  await expect(form.getByLabel('Kardus E2E')).toHaveValue('6')
  await expect(form.getByLabel('Reason')).toHaveValue('Toko penuh')
  await form.getByRole('button', { name: 'Close request' }).click()

  await expect(form).toBeHidden()
  await page.getByText('Linked requests').getByRole('link').click()
  await expect(page.getByText('Ready to plan').first()).toBeVisible()
  await expect(page.getByRole('cell', { name: '4 koli' })).toBeVisible()
})
