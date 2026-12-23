// T-036 scenario 1: validated requests -> Plan Builder -> split one request over two trucks and
// consolidate two others on one truck, by dragging requests onto the vehicles.
import { evidence, expect, test, uniqueTag } from '../support/fixtures.mjs'
import { dragToVehicle, loadViaSelect, openStep, saveDraft, setupTrip, statusLine, submitButton, tripCards, waitingCard } from '../support/plan-ui.mjs'

test('split A over two trucks, consolidate B and C, save and submit', async ({ seed, open, api }) => {
  const place = `Depok ${uniqueTag()}`
  const data = seed({
    vehicles: [{ key: 'v1', capacity_weight_kg: 900 }, { key: 'v2', capacity_weight_kg: 1500 }],
    crew: [{ key: 'd1' }, { key: 'd2' }],
    requests: [
      { key: 'A', qty: 100, weight_kg: 1500, location: place }, // 15 kg a unit
      { key: 'B', qty: 20, weight_kg: 400, location: place },
      { key: 'C', qty: 10, weight_kg: 200, location: place },
    ],
  })
  const { A, B, C } = data.requests
  const page = await open('supervisor')

  await test.step('choose the three requests in the list and open the builder', async () => {
    await page.goto('/requests?tab=ready')
    // The search also matches location names; it applies after typing settles and clears any selection,
    // so the rows are ticked only afterwards.
    await page.getByRole('searchbox', { name: 'Search requests' }).fill(place)
    await expect(page).toHaveURL(/[?&]q=/)
    await expect(page.getByRole('checkbox', { name: `Select ${A.code}` })).toBeVisible()
    for (const r of [A, B, C]) await page.getByRole('checkbox', { name: `Select ${r.code}` }).check()
    await page.getByRole('button', { name: 'Plan selected (3)' }).click()
    await expect(page).toHaveURL(/\/plans\/new\?requests=/)
    await expect(page.getByTestId('waiting-request')).toHaveCount(3)
  })

  const trips = tripCards(page)
  const truck1 = page.getByTestId('fleet-vehicle').filter({ hasText: 'Trip 1 (new)' })
  const truck2 = page.getByTestId('fleet-vehicle').filter({ hasText: 'Trip 2 (new)' })
  await test.step('two trips with a truck, a driver and a departure time each', async () => {
    await openStep(page, 'Trip details')
    await page.getByRole('button', { name: 'Add trip' }).click()
    await expect(trips).toHaveCount(2)
    await setupTrip(trips.nth(0), { vehicleId: data.vehicles.v1.id, driverId: data.crew.d1.id, depart: '2027-04-05T08:00' })
    await setupTrip(trips.nth(1), { vehicleId: data.vehicles.v2.id, driverId: data.crew.d2.id, depart: '2027-04-05T09:00' })
    await expect(trips.nth(0).getByTestId('trip-capacity')).toContainText('0 / 900 kg (0%)')
    await openStep(page, 'Load vehicles')
  })

  await test.step('drag A onto truck 1: only 60 of 100 fit, the truck is full', async () => {
    await dragToVehicle(page, waitingCard(page, A.code), truck1)
    await expect(statusLine(page)).toContainText(`Loaded 60 of 100 units of ${A.code} onto Trip 1 (new)`)
    await expect(statusLine(page)).toContainText('the vehicle is now full. Still waiting: 40 units')
    await expect(trips.nth(0).getByTestId('trip-capacity')).toContainText('900 / 900 kg (100%)')
    await expect(waitingCard(page, A.code)).toContainText('partly loaded')
    await expect(waitingCard(page, A.code)).toContainText('40')
  })

  await test.step('dropping A on the full truck loads nothing', async () => {
    await dragToVehicle(page, waitingCard(page, A.code), truck1)
    await expect(statusLine(page)).toContainText('is full — nothing of')
    await expect(trips.nth(0).getByTestId('trip-capacity')).toContainText('900 / 900 kg (100%)')
  })

  await test.step('the other 40 units of A go onto truck 2', async () => {
    await dragToVehicle(page, waitingCard(page, A.code), truck2)
    await expect(statusLine(page)).toContainText('Loaded 40 units of')
    await expect(statusLine(page)).toContainText('onto Trip 2 (new)')
    await expect(waitingCard(page, A.code)).toHaveCount(0)
    await expect(trips.nth(1).getByTestId('trip-capacity')).toContainText('600 / 1,500 kg (40%)')
  })

  await test.step('consolidate B (drag) and C ("Load onto…" select) on truck 2', async () => {
    await dragToVehicle(page, waitingCard(page, B.code), truck2)
    await expect(statusLine(page)).toContainText(`Loaded 20 units of ${B.code} onto Trip 2 (new)`)
    await loadViaSelect(waitingCard(page, C.code), 'Trip 2 (new)')
    await expect(statusLine(page)).toContainText(`Loaded 10 units of ${C.code} onto Trip 2 (new)`)
    await expect(page.getByText('Everything is loaded onto trips.')).toBeVisible()
    await expect(trips.nth(1).getByTestId('trip-capacity')).toContainText('1,200 / 1,500 kg (80%)')
    await expect(trips.nth(1)).toContainText(`${A.code} · 40 unit`)
    await expect(trips.nth(1)).toContainText(`${B.code} · 20 unit`)
    await expect(trips.nth(1)).toContainText(`${C.code} · 10 unit`)
  })

  let planId
  await test.step('save the draft: the plan check is clear', async () => {
    await saveDraft(page)
    await expect(page).toHaveURL(/\/plans\/[0-9a-f-]{36}\/edit(\?|$)/)
    await expect(page.getByText('All clear — no problems found')).toBeVisible()
    planId = page.url().split('/').at(-2)
  })

  await test.step('the server holds the same split and consolidation', async () => {
    const plan = (await api('supervisor').get(`/plans/${planId}`)).data
    expect(plan.status).toBe('draft')
    expect(plan.shipments).toHaveLength(4) // A twice, B, C
    const qtyOn = (trip) => trip.jobs
      .map((j) => plan.shipments.find((s) => s.code === j.shipmentCode))
      .map((s) => `${s.request.code}:${s.plannedQty.reduce((sum, l) => sum + Number(l.qty), 0)}`).sort()
    const [t1, t2] = [...plan.trips].sort((x, y) => x.code.localeCompare(y.code))
    expect(qtyOn(t1)).toEqual([`${A.code}:60`])
    expect(qtyOn(t2)).toEqual([`${A.code}:40`, `${B.code}:20`, `${C.code}:10`].sort())
    expect(plan.validation.errors).toBe(0)
    expect(plan.validation.violations.map((v) => v.code)).not.toEqual(expect.arrayContaining(['QTY_MISMATCH', 'CAPACITY_EXCEEDED']))
  })

  await test.step('submit for approval', async () => {
    await expect(submitButton(page)).toBeEnabled()
    await evidence(page, 'split-and-consolidate-built')
    await submitButton(page).click()
    await expect(page.getByText('Submitted for approval')).toBeVisible()
    expect((await api('supervisor').get(`/plans/${planId}`)).data.status).toBe('pending_approval')
  })
})
