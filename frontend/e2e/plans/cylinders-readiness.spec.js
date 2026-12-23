// T-036 (APR-0008 rewrite): cylinder moves from the order pool onto saved trips, and a readiness block
// (driver on leave) that stops the plan until the crew is changed.
import { createPlan, evidence, expect, planDate, planDoc, test } from '../support/fixtures.mjs'
import { openStep, saveDraft, setupTrip, statusLine, submitButton, tripCards } from '../support/plan-ui.mjs'

/**
 * A saved draft with one trip per vehicle/driver pair; a draft needs at least one shipment, so `filler` (a small
 * gas request: general cargo may not share a trip with gas) rides on the first trip. The order pool then moves cylinders onto these trips.
 */
function tripsDoc({ pairs, date, filler }) {
  return {
    notes: 'E2E cylinders',
    shipments: [{ key: 'f', distribution_request_id: filler.id, planned_qty: [{ request_item_id: filler.itemId, qty: 1 }] }],
    trips: pairs.map(([vehicle, driver], i) => ({
      key: `t${i}`,
      vehicle_id: vehicle.id,
      trip_date: date,
      scheduled_depart_at: `${date}T08:00:00+07:00`,
      planned_arrival_at: `${date}T11:00:00+07:00`,
      planned_return_at: `${date}T14:00:00+07:00`,
      crew: [{ crew_member_id: driver.id, role: 'driver' }],
      shipment_keys: i === 0 ? ['f'] : [],
      stops: [
        { role: 'depot', label: 'Gudang' },
        ...(i === 0 ? filler.locationIds.map((id, k) => ({ role: k === 0 ? 'pickup' : 'delivery', label: `filler ${k}`, request_location_id: id })) : []),
        { role: 'return', label: 'Gudang' },
      ],
    })),
  }
}

test('cylinders move from the order pool onto two trips: 8 + 4 of 12, then the plan checks clean', async ({ seed, open, api }) => {
  const date = planDate()
  const gas = ['general', 'pressurized_gas']
  const data = seed({
    vehicles: [{ key: 'v1', eligible_cargo: gas }, { key: 'v2', eligible_cargo: gas }],
    crew: [{ key: 'd1' }, { key: 'd2' }],
    requests: [{ key: 'gas', qty: 12, cargo_class: 'pressurized_gas', weight_kg: 240 }, { key: 'filler', qty: 1, cargo_class: 'pressurized_gas', weight_kg: 10 }],
  })
  const { gas: request, filler } = data.requests
  const plan = await createPlan(api, 'supervisor', tripsDoc({ pairs: [[data.vehicles.v1, data.crew.d1], [data.vehicles.v2, data.crew.d2]], date, filler }))

  const page = await open('supervisor')
  await page.goto(`/plans/${plan.id}/edit`)
  await openStep(page, 'Load vehicles')
  const order = page.getByTestId('pool-order').filter({ hasText: request.code })
  await order.getByRole('button', { name: request.code }).click()

  const group = order.getByRole('group').first()
  await group.getByLabel(/^Number of /).fill('8')
  await group.getByRole('combobox').selectOption({ index: 1 })
  await group.getByRole('button', { name: 'Move', exact: true }).click()
  await expect(statusLine(page)).toContainText(`8 tabung ${request.code} moved to`)
  await expect(statusLine(page)).toContainText('4 tabung left')

  await group.getByLabel(/^Number of /).fill('5')
  await group.getByRole('combobox').selectOption({ index: 2 })
  await group.getByRole('button', { name: 'Move', exact: true }).click()
  await expect(group.getByRole('alert')).toBeVisible() // only 4 left: refused before the server is asked

  await group.getByRole('button', { name: 'Move all remaining' }).click()
  await group.getByRole('combobox').selectOption({ index: 2 })
  await group.getByRole('button', { name: 'Move', exact: true }).click()
  await expect(statusLine(page)).toContainText('0 tabung left')

  const saved = (await api('supervisor').get(`/plans/${plan.id}`)).data
  const gasQty = saved.shipments.filter((s) => s.request.id === request.id)
    .map((s) => s.plannedQty.reduce((q, line) => q + Number(line.qty), 0))
  expect(gasQty.sort((a, b) => b - a), JSON.stringify(saved.shipments)).toEqual([8, 4])
  expect(saved.validation.errors, JSON.stringify(saved.validation)).toBe(0)
  await openStep(page, 'Trip details')
  await expect(submitButton(page)).toBeEnabled()
})

test('readiness: a driver on leave blocks the plan until another driver is assigned', async ({ seed, open, api }) => {
  const date = planDate()
  const data = seed({
    vehicles: [{ key: 'v' }],
    crew: [{ key: 'away', leave_on: date }, { key: 'here' }],
    requests: [{ key: 'r', qty: 10, weight_kg: 100 }],
  })
  const plan = await createPlan(api, 'supervisor', planDoc({ requests: [data.requests.r], vehicle: data.vehicles.v, driver: data.crew.away, date, qty: 10 }))
  expect(plan.validation.violations.map((v) => v.code)).toContain('CREW_ON_LEAVE')

  const refused = await api('supervisor').post(`/plans/${plan.id}/submit`, { expected_updated_at: plan.updatedAt, acknowledge_warnings: true })
  expect(refused.status).toBe(422)

  const page = await open('supervisor')
  await page.goto(`/plans/${plan.id}/edit`)
  await expect(page.getByText('Crew member on leave').first()).toBeVisible()
  await expect(submitButton(page)).toBeDisabled()

  await setupTrip(tripCards(page).first(), { driverId: data.crew.here.id })
  await saveDraft(page)
  await expect(page.getByText('Crew member on leave')).toHaveCount(0)
  await expect(submitButton(page)).toBeEnabled()
  await submitButton(page).click()
  await expect(page.getByText('Submitted for approval')).toBeVisible()
  expect((await api('supervisor').get(`/plans/${plan.id}`)).data.status).toBe('pending_approval')
})

test('readiness: a vehicle whose KIR expired before the trip blocks the plan; times show in WIB', async ({ seed, open, api }) => {
  const date = planDate()
  const data = seed({
    vehicles: [{ key: 'expired', kir_expires_on: '2026-01-31' }, { key: 'ok' }],
    crew: [{ key: 'd' }],
    requests: [{ key: 'r', qty: 10, weight_kg: 100 }],
  })
  // planDoc sends the departure as 08:00+07:00: it must be stored as that instant and shown as 08:00 WIB.
  const plan = await createPlan(api, 'supervisor', planDoc({ requests: [data.requests.r], vehicle: data.vehicles.expired, driver: data.crew.d, date, qty: 10 }))
  expect(plan.validation.violations.map((v) => v.code)).toContain('VEHICLE_DOCUMENT_EXPIRED')
  expect(new Date(plan.trips[0].scheduledDepartAt).toISOString()).toBe(`${date}T01:00:00.000Z`)

  const page = await open('supervisor')
  await page.goto(`/plans/${plan.id}/edit`)
  const trip = tripCards(page).first()
  await expect(trip.locator('label').filter({ hasText: /^Depart/ }).locator('input')).toHaveValue(`${date}T08:00`)
  await expect(page.getByText('Vehicle document expired').first()).toBeVisible()
  await expect(submitButton(page)).toBeDisabled()
  await evidence(page, 'readiness-block-expired-kir')

  await setupTrip(trip, { vehicleId: data.vehicles.ok.id })
  await saveDraft(page)
  await expect(page.getByText('Vehicle document expired')).toHaveCount(0)
  await expect(submitButton(page)).toBeEnabled()
  await evidence(page, 'readiness-cleared')
})
