// T-036 (APR-0008 rewrite): cylinder moves from the order pool onto saved trips, choosing the crew on the
// work order, and a readiness block.
import { approvePlan, createPlan, evidence, expect, planDate, planDoc, submitPlan, test } from '../support/fixtures.mjs'
import { openStep, saveDraft, setupTrip, statusLine, submitButton, tripCards } from '../support/plan-ui.mjs'

/**
 * A saved draft with one trip per vehicle; a draft needs at least one shipment, so `filler` (a small
 * gas request: general cargo may not share a trip with gas) rides on the first trip. The order pool then moves cylinders onto these trips.
 */
function tripsDoc({ vehicles, date, filler }) {
  return {
    notes: 'E2E cylinders',
    shipments: [{ key: 'f', distribution_request_id: filler.id, planned_qty: [{ request_item_id: filler.itemId, qty: 1 }] }],
    trips: vehicles.map((vehicle, i) => ({
      key: `t${i}`,
      vehicle_id: vehicle.id,
      trip_date: date,
      scheduled_depart_at: `${date}T08:00:00+07:00`,
      planned_arrival_at: `${date}T11:00:00+07:00`,
      planned_return_at: `${date}T14:00:00+07:00`,
      crew: [],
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
    requests: [{ key: 'gas', qty: 12, cargo_class: 'pressurized_gas', weight_kg: 240 }, { key: 'filler', qty: 1, cargo_class: 'pressurized_gas', weight_kg: 10 }],
  })
  const { gas: request, filler } = data.requests
  const plan = await createPlan(api, 'supervisor', tripsDoc({ vehicles: [data.vehicles.v1, data.vehicles.v2], date, filler }))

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

test('work order: only people present today can be chosen, and a driver on leave cannot', async ({ seed, open, api }) => {
  const date = planDate()
  const data = seed({
    vehicles: [{ key: 'v' }],
    crew: [{ key: 'away', leave_on: date }, { key: 'here' }, { key: 'absent' }],
    requests: [{ key: 'r', qty: 10, weight_kg: 100 }],
  })
  // The plan itself has no crew: that is no error any more.
  const plan = await createPlan(api, 'supervisor', planDoc({ requests: [data.requests.r], vehicle: data.vehicles.v, date, qty: 10 }))
  const active = await approvePlan(await submitPlan(plan))
  const tripId = active.trips[0].id
  for (const key of ['away', 'here']) {
    const res = await api('supervisor').put(`/attendance/${data.crew[key].id}`, { present: true })
    expect(res.status, JSON.stringify(res.body)).toBe(200)
  }

  const page = await open('supervisor')
  await page.goto(`/work-orders/${tripId}`)
  await expect(page.getByRole('main').getByText(active.trips[0].spkNo).first()).toBeVisible()
  const names = Object.fromEntries((await api('supervisor').get('/attendance')).data.map((c) => [c.crewMemberId, c.name]))
  await expect(page.getByRole('radio', { name: new RegExp(names[data.crew.away.id]) })).toBeDisabled()
  await expect(page.getByRole('radio', { name: new RegExp(names[data.crew.absent.id]) })).toHaveCount(0)
  await page.getByRole('radio', { name: new RegExp(names[data.crew.here.id]) }).check()
  await page.getByRole('button', { name: 'Save crew' }).click()
  await expect(page.getByRole('article', { name: 'Work order' })).toContainText(names[data.crew.here.id])
  await evidence(page, 'work-order-crew')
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
