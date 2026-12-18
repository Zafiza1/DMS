// T-036 scenario 6: controlled change of an active plan (FR-017): request -> another manager approves -> v2.
import { approvePlan, draftPlan, expect, submitPlan, test } from '../support/fixtures.mjs'

async function activePlan(seed, api) {
  const built = await draftPlan(seed, api, { spareVehicle: true })
  const pending = await submitPlan(built.plan)
  const active = await approvePlan(pending, 'manager')
  return { ...built, plan: active }
}

async function requestVehicleChange(page, plan, vehicle, reason) {
  await page.goto(`/plans/${plan.id}`)
  await page.getByRole('button', { name: 'Request change' }).click()
  const form = page.getByRole('form', { name: 'Request a change' })
  await expect(form).toBeVisible()
  await form.getByLabel(/New vehicle/).selectOption(vehicle.id)
  await form.getByLabel(/Reason \*/).fill(reason)
  await form.getByRole('button', { name: 'Send change request' }).click()
  await expect(page.getByTestId('change-item')).toHaveCount(1)
}

test('the Supervisor requests a vehicle change, the manager approves it: version 2 with the diff', async ({ seed, open, api }) => {
  const { plan, data } = await activePlan(seed, api)
  const spare = data.vehicles.spare
  const supervisor = await open('supervisor')

  await requestVehicleChange(supervisor, plan, spare, 'The first truck is in the workshop.')
  const item = supervisor.getByTestId('change-item')
  await expect(item).toContainText('Vehicle change')
  await expect(item).toContainText('Waiting for decision')
  await expect(item).toContainText(`vehicle → ${spare.plateNo}`)
  await expect(item.getByRole('button', { name: 'Approve' })).toHaveCount(0) // not a manager
  expect((await api('supervisor').get(`/plans/${plan.id}`)).data.version).toBe(1) // the plan is untouched

  const manager = await open('manager')
  await manager.goto(`/plans/${plan.id}?tab=changes`)
  const decide = manager.getByTestId('change-item')
  await decide.getByRole('button', { name: 'Approve', exact: true }).click()
  await decide.getByRole('button', { name: 'Approve → v2' }).click()
  await expect(manager.getByText('Version 2', { exact: true })).toBeVisible()
  await expect(decide).toContainText('on v1 → v2')

  await manager.getByRole('tab', { name: /Versions/ }).click()
  const versions = manager.getByTestId('plan-version')
  await expect(versions).toHaveCount(2)
  await expect(versions.first()).toContainText('v2')
  await expect(versions.first()).toContainText('Current')
  await expect(versions.first()).toContainText('vehicle change: “The first truck is in the workshop.”')
  await expect(versions.first()).toContainText(/Changed from v1: TRIP-\d+ \(vehicle\)/)
  await versions.first().getByRole('button', { name: /Show snapshot/ }).click()
  await expect(versions.first()).toContainText(spare.plateNo)
  await versions.last().getByRole('button', { name: /Show snapshot/ }).click()
  await expect(versions.last()).toContainText(data.vehicles.v.plateNo)
  await expect(versions.last()).toContainText('initial approval')

  const after = (await api('manager').get(`/plans/${plan.id}`)).data
  expect(after.version).toBe(2)
  expect(after.trips[0].vehicle.plateNo).toBe(spare.plateNo)
})

test('the requester cannot decide their own change; another manager can', async ({ seed, open, api }) => {
  const { plan, data } = await activePlan(seed, api)
  const asManager2 = await open('manager2')
  await requestVehicleChange(asManager2, plan, data.vehicles.spare, 'Swap to the spare truck for the route.')

  const item = asManager2.getByTestId('change-item')
  await expect(item.getByText('Another Distribution Manager decides your own request.')).toBeVisible()
  await expect(item.getByRole('button', { name: 'Approve', exact: true })).toHaveCount(0)
  await expect(item.getByRole('button', { name: 'Withdraw' })).toBeVisible()
  const changeId = (await api('manager2').get(`/plans/${plan.id}/changes`)).data[0].id
  expect((await api('manager2').post(`/plan-changes/${changeId}/approve`, {})).status).toBe(403)

  const other = await open('manager')
  await other.goto(`/plans/${plan.id}?tab=changes`)
  const decide = other.getByTestId('change-item')
  await decide.getByRole('button', { name: 'Approve', exact: true }).click()
  await decide.getByRole('button', { name: 'Approve → v2' }).click()
  await expect(other.getByText('Version 2', { exact: true })).toBeVisible()
  expect((await api('manager').get(`/plans/${plan.id}`)).data.version).toBe(2)
})
