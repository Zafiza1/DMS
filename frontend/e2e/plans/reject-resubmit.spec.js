// T-036 scenario 4: the Manager sends a plan back with a reason -> the Supervisor sees it, edits, resubmits.
import { draftPlan, expect, submitPlan, test } from '../support/fixtures.mjs'
import { saveDraft, submitButton } from '../support/plan-ui.mjs'

test('send back with a reason: the Supervisor sees it, edits the draft and resubmits', async ({ seed, open, api }) => {
  const { plan } = await draftPlan(seed, api)
  await submitPlan(plan)
  const reason = 'Add a helper for the unloading at the second stop.'

  const manager = await open('manager')
  await manager.goto(`/plans/${plan.id}`)
  await manager.getByRole('button', { name: 'Send back to planner' }).click()
  const sendBack = manager.getByRole('form', { name: 'Plan decision' }).getByRole('button', { name: 'Send back to planner' })
  await expect(sendBack).toBeVisible()
  await manager.getByLabel(/Reason \(shown to the planner/).fill('no')
  await sendBack.click() // too short: the browser blocks it
  await expect(sendBack).toBeVisible()
  await manager.getByLabel(/Reason \(shown to the planner/).fill(reason)
  await sendBack.click()
  await expect(manager.getByText('Draft', { exact: true }).first()).toBeVisible()

  const supervisor = await open('supervisor')
  await supervisor.goto(`/plans/${plan.id}`)
  await expect(supervisor.getByText('Sent back by the Distribution Manager')).toBeVisible()
  await expect(supervisor.getByText(reason)).toBeVisible()

  await supervisor.getByRole('link', { name: 'Open in builder' }).click()
  await expect(supervisor.getByRole('heading', { name: /Plan builder/ })).toBeVisible()
  await supervisor.getByPlaceholder('Anything the manager or the drivers should know').fill('Helper added as asked.')
  await expect(submitButton(supervisor)).toBeDisabled() // unsaved edit
  await saveDraft(supervisor)
  await expect(submitButton(supervisor)).toBeEnabled()
  await submitButton(supervisor).click()
  await expect(supervisor.getByText('Submitted for approval')).toBeVisible()

  const after = (await api('supervisor').get(`/plans/${plan.id}`)).data
  expect(after.status).toBe('pending_approval')
  expect(after.notes).toBe('Helper added as asked.')
})
