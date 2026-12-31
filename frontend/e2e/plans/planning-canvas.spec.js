// Planning canvas (2026-12-23): drag a request from the list onto a free vehicle, read route and cost analytics,
// describe the loading and attach a document, and find all of it again after saving.
import { expect, test, uniqueTag } from '../support/fixtures.mjs'
import { dragToVehicle, openStep, saveDraft, statusLine, tripCards } from '../support/plan-ui.mjs'

test('request list → free vehicle → analytics → loading document', async ({ seed, open, api }) => {
  const data = seed({
    vehicles: [{ key: 'v', capacity_weight_kg: 1000 }],
    requests: [{ key: 'A', qty: 10, weight_kg: 200, location: `Bogor ${uniqueTag()}` }],
  })
  const { A } = data.requests
  const vehicle = (await api('supervisor').get(`/vehicles/${data.vehicles.v.id}`)).data
  const page = await open('supervisor')
  await page.goto('/plans/new')

  const canvas = page.getByTestId('planning-canvas')
  await canvas.getByLabel('Search (code, ref, location)').fill(A.code)
  await canvas.getByLabel('Search fleet').fill(vehicle.plateNo)
  const order = canvas.getByTestId('pool-order').filter({ hasText: A.code })
  const truck = canvas.getByTestId('fleet-vehicle').filter({ hasText: vehicle.plateNo })
  await expect(order).toHaveCount(1)
  await expect(canvas.getByTestId('pool-order')).toHaveCount(1)
  await expect(truck).toContainText('Free')

  await dragToVehicle(page, order, truck)
  await expect(statusLine(page)).toContainText(`Loaded 10 units of ${A.code}`)
  await expect(truck).toContainText('20%')
  // Load, route and cost of one vehicle open with that vehicle.
  await expect(page.getByRole('region', { name: 'Cost analytics' })).toHaveCount(0)
  await truck.getByRole('button', { name: vehicle.plateNo }).click()
  const details = page.getByRole('dialog', { name: new RegExp(vehicle.plateNo) })
  await expect(details.getByRole('article', { name: /^Route Trip 1/ })).toBeVisible()
  await expect(details.getByRole('region', { name: 'Cost analytics' })).toContainText('Allowance per region')
  await page.screenshot({ path: 'test-results/vehicle-dialog.png' })
  await details.getByRole('button', { name: 'Close' }).click()

  await openStep(page, 'Trip details')
  await expect(canvas).toBeHidden()
  await tripCards(page).first().getByLabel('Loading description').fill('Heavy cylinders first')
  await saveDraft(page)
  await expect(page).toHaveURL(/\/plans\/[0-9a-f-]{36}\/edit(\?|$)/)
  await page.reload() // the first save remounts the builder on its new URL; a file set during that moment is lost
  await expect(tripCards(page)).toHaveCount(1)
  await tripCards(page).first().locator('input[type=file]').setInputFiles({ name: 'picking-list.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n%%EOF') })
  await expect(tripCards(page).first().getByRole('button', { name: 'picking-list.pdf', exact: true })).toBeVisible()
  await page.screenshot({ path: 'test-results/planning-canvas.png', fullPage: true })

  await page.reload()
  await expect(tripCards(page).first().getByLabel('Loading description')).toHaveValue('Heavy cylinders first')
  await expect(tripCards(page).first().getByRole('button', { name: 'picking-list.pdf', exact: true })).toBeVisible()
})
