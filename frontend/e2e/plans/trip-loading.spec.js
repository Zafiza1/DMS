// Loading (owner decision 2026-12-24): stock is short -> buy from a supplier -> goods arrive -> approve -> load the truck.
import { approvePlan, createPlan, expect, planDate, planDoc, submitPlan, test } from '../support/fixtures.mjs'

test('Distribution buys a shortage first, then loads the whole trip', async ({ seed, open, api }) => {
  const tag = Date.now().toString(36)
  const location = async (type, name) => {
    const res = await api('supervisor').post('/locations', { code: `${type.slice(0, 3)}-${tag}`.toUpperCase(), name, type, address: 'Jl. E2E 1', city: 'Bekasi', region: 'Jawa Barat' })
    expect(res.status, JSON.stringify(res.body)).toBe(201)
    return res.data
  }
  const warehouse = await location('warehouse', `Gudang ${tag}`)
  await location('supplier', `Supplier ${tag}`)
  const data = seed({ vehicles: [{ key: 'v', capacity_weight_kg: 3000 }], crew: [{ key: 'd' }], requests: [{ key: 'r', qty: 10, weight_kg: 100 }] })
  const doc = planDoc({ requests: Object.values(data.requests), vehicle: data.vehicles.v, driver: data.crew.d, date: planDate(), qty: 10 })
  Object.assign(doc.trips[0], { loading_location_id: warehouse.id, loading_point: 'DOCK-03' })
  const plan = await createPlan(api, 'supervisor', doc)

  const page = await open('admin')
  await page.goto(`/plans/${plan.id}`)
  await page.getByRole('link', { name: 'Loading & readiness' }).click()
  const save = page.getByRole('button', { name: 'Save quantities' })
  const available = page.getByRole('spinbutton', { name: /^Available/ })

  await test.step('stock is short: a purchase request is created', async () => {
    await available.fill('4')
    await save.click()
    await expect(page.getByText('Short by 6')).toBeVisible()
    await page.getByRole('combobox', { name: /^Supplier/ }).selectOption({ label: `Supplier ${tag}` })
    if (process.env.LOADING_SHOT) await page.screenshot({ path: `${process.env.LOADING_SHOT}/short.png` })
    await page.getByRole('button', { name: 'Create purchase request' }).click()
    await expect(page.getByText('Waiting for purchase')).toBeVisible()
  })

  const submitted = await submitPlan(plan)
  await test.step('a known shortage stops the approval', async () => {
    const res = await api('manager').post(`/plans/${plan.id}/approve`, { expected_updated_at: submitted.updatedAt })
    expect([res.status, res.body.error?.code]).toEqual([409, 'STOCK_SHORT'])
  })

  await test.step('the goods arrive, the plan is approved and everything is loaded', async () => {
    await available.fill('10')
    await save.click()
    await expect(page.getByText('Ready to load')).toBeVisible()
    await approvePlan(submitted)
    await page.reload()
    await page.getByRole('spinbutton', { name: /^Loaded/ }).fill('10')
    await save.click()
    await expect(page.getByText('Everything is loaded.')).toBeVisible()
    if (process.env.LOADING_SHOT) await page.screenshot({ path: `${process.env.LOADING_SHOT}/loaded.png` })
  })
})
