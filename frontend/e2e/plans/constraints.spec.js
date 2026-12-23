// T-036 scenario 2: hard constraints block submitting; warnings need the acknowledgement checkbox.
import { createPlan, expect, planDate, planDoc, test } from '../support/fixtures.mjs'
import { chooseVehicle, loadViaSelect, openStep, saveDraft, setupTrip, statusLine, submitButton, tripCards } from '../support/plan-ui.mjs'

async function startBuilder(page, request, { vehicleId, driverId, depart }) {
  await page.goto(`/plans/new?requests=${request.id}`)
  await expect(page.getByTestId('waiting-request')).toHaveCount(1)
  const trip = tripCards(page).first()
  await openStep(page, 'Trip details')
  await setupTrip(trip, { driverId, depart })
  await openStep(page, 'Load vehicles')
  // No vehicle yet: everything loads, then the vehicle decides.
  await loadViaSelect(page.getByTestId('waiting-request'), 'Trip 1 (new)')
  await expect(statusLine(page)).toContainText('Choose a vehicle for this trip to check the load')
  await openStep(page, 'Trip details')
  await chooseVehicle(trip, vehicleId)
  return trip
}

test('an overloaded truck is an error: Submit stays disabled until the vehicle is fixed', async ({ seed, open, api }) => {
  const { vehicles, crew, requests } = seed({
    vehicles: [{ key: 'small', capacity_weight_kg: 1000 }, { key: 'big', capacity_weight_kg: 3000 }],
    crew: [{ key: 'd' }],
    requests: [{ key: 'R', qty: 100, weight_kg: 1500 }],
  })
  const page = await open('supervisor')
  const trip = await startBuilder(page, requests.R, { vehicleId: vehicles.small.id, driverId: crew.d.id, depart: '2027-05-03T08:00' })

  await expect(trip.getByTestId('trip-capacity')).toContainText('1,500 / 1,000 kg (150%)')
  await expect(submitButton(page)).toBeDisabled()
  await expect(page.getByText('Save the draft first — saving runs the plan check.')).toBeVisible()

  await saveDraft(page)
  await expect(page.getByText('1 error(s) — must fix')).toBeVisible()
  await expect(page.getByText('Load exceeds capacity (weight, volume or area)').first()).toBeVisible()
  await expect(page.getByText('Fix the errors in the plan check to submit.')).toBeVisible()
  await expect(submitButton(page)).toBeDisabled()

  const planId = page.url().split('/').at(-2)
  const refused = await api('supervisor').post(`/plans/${planId}/submit`, { acknowledge_warnings: true })
  expect(refused.status).toBe(422)
  expect(refused.body.validation.violations.map((v) => v.code)).toContain('CAPACITY_EXCEEDED')

  // Fix: a bigger truck.
  await chooseVehicle(trip, vehicles.big.id)
  await expect(page.getByText('You have unsaved changes — save the draft to check them.')).toBeVisible()
  await expect(submitButton(page)).toBeDisabled() // unsaved edits are not submittable
  await saveDraft(page)
  await expect(page.getByText('All clear — no problems found')).toBeVisible()
  await expect(submitButton(page)).toBeEnabled()
  await submitButton(page).click()
  await expect(page.getByText('Submitted for approval')).toBeVisible()
})

test('cargo the vehicle may not carry is an error', async ({ seed, open }) => {
  const { vehicles, crew, requests } = seed({
    vehicles: [
      { key: 'plain', capacity_weight_kg: 3000, eligible_cargo: ['general'] },
      { key: 'gas', type: 'cylinder_truck', capacity_weight_kg: 3000, eligible_cargo: ['general', 'pressurized_gas'] },
    ],
    crew: [{ key: 'd' }],
    requests: [{ key: 'GAS', qty: 50, cargo_class: 'pressurized_gas', weight_kg: 1000 }],
  })
  const page = await open('supervisor')
  const trip = await startBuilder(page, requests.GAS, { vehicleId: vehicles.plain.id, driverId: crew.d.id, depart: '2027-05-04T08:00' })

  await saveDraft(page)
  await expect(page.getByText('1 error(s) — must fix')).toBeVisible()
  await expect(page.getByText('Vehicle not allowed for this cargo').first()).toBeVisible()
  await expect(submitButton(page)).toBeDisabled()

  await chooseVehicle(trip, vehicles.gas.id)
  await saveDraft(page)
  await expect(page.getByText('All clear — no problems found')).toBeVisible()
  await expect(submitButton(page)).toBeEnabled()
})

test('a warning needs the acknowledgement before the plan can be submitted', async ({ seed, open, api }) => {
  const date = planDate()
  const { vehicles, crew, requests } = seed({
    vehicles: [{ key: 'v', capacity_weight_kg: 3000 }],
    crew: [{ key: 'd1' }, { key: 'd2' }],
    requests: [{ key: 'other', qty: 10, weight_kg: 100 }, { key: 'mine', qty: 10, weight_kg: 100 }],
  })
  // Another Supervisor's draft already holds the truck that day: a tentative booking is a warning, not a block.
  await createPlan(api, 'supervisor', planDoc({ requests: [requests.other], vehicle: vehicles.v, driver: crew.d1, date, qty: 10 }))

  const page = await open('supervisor')
  const trip = await startBuilder(page, requests.mine, { vehicleId: vehicles.v.id, driverId: crew.d2.id, depart: `${date}T08:00` })
  await saveDraft(page)
  await expect(page.getByText('1 warning(s) — review')).toBeVisible()
  await expect(page.getByText('Vehicle in another draft plan').first()).toBeVisible()

  await expect(submitButton(page)).toBeDisabled()
  await expect(page.getByText('Tick the box to confirm you reviewed the warnings.')).toBeVisible()
  await page.getByRole('checkbox', { name: /I have reviewed the 1 warning/ }).check()
  await expect(submitButton(page)).toBeEnabled()
  await expect(trip).toBeVisible()
  await submitButton(page).click()
  await expect(page.getByText('Submitted for approval')).toBeVisible()
})
