// T-036 scenario 5: a plan changed behind the user's back -> 409 -> reload message -> recover.
import { draftPlan, expect, planDoc, submitPlan, test, waitForNextVersionSecond } from '../support/fixtures.mjs'
import { statusLine, submitButton } from '../support/plan-ui.mjs'

test('stale submit: the builder reloads the latest draft and the second submit succeeds', async ({ seed, open, api }) => {
  const { plan, data, reqs, date } = await draftPlan(seed, api)
  const supervisor = await open('supervisor')
  await supervisor.goto(`/plans/${plan.id}/edit`)
  await expect(submitButton(supervisor)).toBeEnabled()

  // Someone else saves the draft while this screen is open.
  const edited = await api('manager').patch(`/plans/${plan.id}`, {
    ...planDoc({ requests: reqs, vehicle: data.vehicles.v, driver: data.crew.d, date, qty: 10, notes: 'changed elsewhere' }),
    expected_updated_at: plan.updatedAt,
  })
  expect(edited.status, JSON.stringify(edited.body)).toBe(200)

  await submitButton(supervisor).click()
  await expect(statusLine(supervisor)).toContainText('Not submitted:')
  await expect(statusLine(supervisor)).toContainText('The latest saved version is shown below')
  await expect(supervisor.getByPlaceholder('Anything the manager or the drivers should know')).toHaveValue('changed elsewhere')
  expect((await api('supervisor').get(`/plans/${plan.id}`)).data.status).toBe('draft')

  await expect(submitButton(supervisor)).toBeEnabled()
  await submitButton(supervisor).click()
  await expect(supervisor.getByText('Submitted for approval')).toBeVisible()
  expect((await api('supervisor').get(`/plans/${plan.id}`)).data.status).toBe('pending_approval')
})

test('stale save: the builder offers to reload the latest version', async ({ seed, open, api }) => {
  const { plan, data, reqs, date } = await draftPlan(seed, api)
  const supervisor = await open('supervisor')
  await supervisor.goto(`/plans/${plan.id}/edit`)
  const notes = supervisor.getByPlaceholder('Anything the manager or the drivers should know')
  await notes.fill('my edit')

  const edited = await api('manager').patch(`/plans/${plan.id}`, {
    ...planDoc({ requests: reqs, vehicle: data.vehicles.v, driver: data.crew.d, date, qty: 10, notes: 'their edit' }),
    expected_updated_at: plan.updatedAt,
  })
  expect(edited.status).toBe(200)

  await supervisor.getByRole('button', { name: 'Save draft' }).click()
  await expect(supervisor.getByText('The plan was changed elsewhere.')).toBeVisible()
  await supervisor.getByRole('button', { name: 'Reload the latest version' }).click()
  await expect(notes).toHaveValue('their edit')
  await expect(supervisor.getByText('The plan was changed elsewhere.')).toHaveCount(0)
})

test('stale approve: the manager is told to review again, reloads and then approves', async ({ seed, open, api }) => {
  const { plan } = await draftPlan(seed, api)
  const pending = await submitPlan(plan)

  const manager = await open('manager2')
  await manager.goto(`/plans/${plan.id}`)
  await expect(manager.getByRole('button', { name: 'Approve', exact: true })).toBeVisible()

  // Behind the manager's back: sent back and submitted again, so the version on screen is old.
  await waitForNextVersionSecond(pending.updatedAt) // the resubmission must carry a new version token
  const rejected = await api('manager').post(`/plans/${plan.id}/reject`, { note: 'Please double check the stops.' })
  expect(rejected.status).toBe(200)
  const again = await submitPlan(rejected.data)
  expect(again.updatedAt).not.toBe(pending.updatedAt)

  await manager.getByRole('button', { name: 'Approve', exact: true }).click()
  await manager.getByRole('button', { name: 'Approve v1' }).click()
  // 409: the form shows the server's message (Indonesian: the API is not translated) and offers a reload.
  await expect(manager.getByRole('button', { name: 'Reload plan' })).toBeVisible()
  expect((await api('manager2').get(`/plans/${plan.id}`)).data.status).toBe('pending_approval')

  // The next click must carry the refetched version: wait for the reload and one paint.
  await Promise.all([
    manager.waitForResponse((r) => r.request().method() === 'GET' && r.url().endsWith(`/api/v1/plans/${plan.id}`)),
    manager.getByRole('button', { name: 'Reload plan' }).click(),
  ])
  await manager.evaluate(() => new Promise((done) => requestAnimationFrame(() => requestAnimationFrame(done))))
  await manager.getByRole('button', { name: 'Approve v1' }).click()
  await expect(manager.getByText('the plan is approved and the trips follow it.')).toBeVisible()
  expect((await api('manager2').get(`/plans/${plan.id}`)).data.status).toBe('active')
})
