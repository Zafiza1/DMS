// T-036 scenario 3: submit -> manager approves -> plan Active, requests Planned; separation of duties.
import { approvePlan, createPlan, draftPlan, evidence, expect, planDate, planDoc, submitPlan, test, waitForNextVersionSecond } from '../support/fixtures.mjs'
import { submitButton } from '../support/plan-ui.mjs'

const approveButton = (page) => page.getByRole('button', { name: 'Approve', exact: true })

test('the Supervisor submits, the manager approves: plan Active and the requests are Planned', async ({ seed, open, api }) => {
  const { plan, reqs } = await draftPlan(seed, api, { requests: 2 })
  const supervisor = await open('supervisor')

  await test.step('the Supervisor submits from the builder', async () => {
    await supervisor.goto(`/plans/${plan.id}/edit`)
    await expect(submitButton(supervisor)).toBeEnabled()
    await submitButton(supervisor).click()
    await expect(supervisor.getByText('Submitted for approval')).toBeVisible()
  })

  await test.step('the Supervisor cannot approve (no button, API says 403)', async () => {
    await supervisor.goto(`/plans/${plan.id}`)
    await expect(supervisor.getByText('Awaiting approval by the Distribution Manager.')).toBeVisible()
    await expect(approveButton(supervisor)).toHaveCount(0)
    const res = await api('supervisor').post(`/plans/${plan.id}/approve`, { expected_updated_at: plan.updatedAt })
    expect(res.status).toBe(403)
  })

  const manager = await open('manager')
  await test.step('the manager approves', async () => {
    await manager.goto(`/plans/${plan.id}`)
    await expect(manager.getByText('Your turn:')).toBeVisible()
    await approveButton(manager).click()
    await manager.getByRole('button', { name: 'Approve v1' }).click()
    await expect(manager.getByText('Version 1', { exact: true })).toBeVisible()
    await expect(manager.getByText('the plan is approved and the trips follow it.')).toBeVisible()
    await expect(manager.getByRole('tab', { name: /Versions/ })).toBeVisible()
    await evidence(manager, 'plan-approved')
  })

  await test.step('every request of the plan now shows Planned', async () => {
    for (const r of reqs) {
      await supervisor.goto(`/requests/${r.id}`)
      await expect(supervisor.getByTitle('On an approved plan with vehicle and crew assigned.').first()).toBeVisible()
    }
    const after = (await api('supervisor').get(`/plans/${plan.id}`)).data
    expect(after.status).toBe('active')
    expect(after.trips.every((t) => t.status === 'assigned')).toBe(true)
  })
})

test('a manager who built and submitted a plan cannot approve it; another manager can', async ({ seed, open, api }) => {
  const { plan } = await draftPlan(seed, api, { role: 'manager' })
  const builder = await open('manager')

  await builder.goto(`/plans/${plan.id}/edit`)
  await submitButton(builder).click()
  await expect(builder.getByText('Submitted for approval')).toBeVisible()

  await builder.goto(`/plans/${plan.id}`)
  await expect(builder.getByText(/You built or submitted this plan, so another Distribution Manager must approve it/)).toBeVisible()
  await expect(approveButton(builder)).toHaveCount(0)
  expect((await api('manager').post(`/plans/${plan.id}/approve`, { expected_updated_at: plan.updatedAt })).status).toBe(403)

  const other = await open('manager2')
  await other.goto(`/plans/${plan.id}`)
  await approveButton(other).click()
  await other.getByRole('button', { name: 'Approve v1' }).click()
  await expect(other.getByText('the plan is approved and the trips follow it.')).toBeVisible()
  expect((await api('manager2').get(`/plans/${plan.id}`)).data.status).toBe('active')
})

test('an unsafe plan never reaches the manager: submit is refused with the violation', async ({ seed, api }) => {
  const date = planDate()
  const data = seed({
    vehicles: [{ key: 'v', capacity_weight_kg: 500 }],
    crew: [{ key: 'd' }],
    requests: [{ key: 'r', qty: 10, weight_kg: 900 }],
  })
  const plan = await createPlan(api, 'supervisor', planDoc({ requests: [data.requests.r], vehicle: data.vehicles.v, driver: data.crew.d, date, qty: 10 }))
  expect(plan.validation.errors).toBeGreaterThan(0)
  const res = await api('supervisor').post(`/plans/${plan.id}/submit`, { expected_updated_at: plan.updatedAt })
  expect(res.status).toBe(422)
  expect(res.body.validation.violations.map((v) => v.code)).toContain('CAPACITY_EXCEEDED')
  expect((await api('supervisor').get(`/plans/${plan.id}`)).data.status).toBe('draft')
})

test('a Manager who sent the plan back cannot approve the resubmission; another Manager can', async ({ seed, open, api }) => {
  const { plan } = await draftPlan(seed, api)
  const pending = await submitPlan(plan)
  await waitForNextVersionSecond(pending.updatedAt) // the resubmission must carry a new version token
  const sentBack = await api('manager').post(`/plans/${plan.id}/reject`, { note: 'Tambahkan helper untuk bongkar muat.' })
  expect(sentBack.status, JSON.stringify(sentBack.body)).toBe(200)
  const again = await submitPlan(sentBack.data)
  expect(again.updatedAt).not.toBe(pending.updatedAt)

  const rejecter = await open('manager')
  await rejecter.goto(`/plans/${plan.id}`)
  await expect(approveButton(rejecter)).toHaveCount(0)
  await evidence(rejecter, 'sod-rejecter-cannot-approve')
  const refused = await api('manager').post(`/plans/${plan.id}/approve`, { expected_updated_at: again.updatedAt })
  expect(refused.status).toBe(403)

  const ok = await approvePlan(again, 'manager2')
  expect(ok.status).toBe('active')
})
