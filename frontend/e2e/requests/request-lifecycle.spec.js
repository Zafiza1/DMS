// T-016 (rewritten for APR-0008): Admin Distribusi enters a request → Supervisor validates (SOD-01) →
// urgent needs a reason → return for revision and resubmit.
import { evidence, expect, test, uniqueTag } from '../support/fixtures.mjs'

/** Pick a master location in one route point of the request form (search, then click the option). */
async function pickLocation(page, point, search) {
  const box = page.getByRole('combobox', { name: `Point ${point} location` })
  await box.fill(search)
  await page.getByRole('listbox', { name: /Search results/ }).getByRole('option').first().click()
}

/** Fill a complete Sales Delivery request. Returns the reference document number. */
async function fillRequest(page, { priority = 'Normal', urgentReason = null } = {}) {
  const ref = `SO-E2E-${uniqueTag()}`
  await page.getByRole('combobox', { name: 'Request type' }).selectOption({ label: 'Sales Delivery (DLV)' })
  await page.getByRole('textbox', { name: 'Requester name' }).fill('Budi Gudang')
  await page.getByRole('textbox', { name: 'Requester contact' }).fill('0812000111')
  await page.getByRole('textbox', { name: 'Reference document number' }).fill(ref)
  await page.getByRole('textbox', { name: 'Needed by' }).fill('2027-02-10T10:00')
  await page.getByRole('radio', { name: new RegExp(`^${priority}`) }).check()
  if (urgentReason !== null) await page.getByRole('textbox', { name: /Urgent reason/ }).fill(urgentReason)
  await page.getByRole('spinbutton', { name: 'Total weight (kg)' }).fill('300')
  await page.getByRole('spinbutton', { name: 'Total volume (m³)' }).fill('2')
  await page.getByRole('spinbutton', { name: 'Total surface area (m²)' }).fill('3')
  await page.getByRole('combobox', { name: 'Item 1 name' }).fill('Tabung oksigen 6 m³')
  await page.getByRole('spinbutton', { name: 'Item 1 quantity' }).fill('20')
  await page.getByRole('textbox', { name: 'Item 1 unit' }).fill('tabung')
  await page.getByRole('spinbutton', { name: 'Item 1 total weight in kg' }).fill('300')
  await pickLocation(page, 1, 'Tangerang')
  await pickLocation(page, 2, 'Bekasi')
  return ref
}

/** The Supervisor's decision form on the request detail page: pick a decision, optionally a note, Confirm. */
async function decide(page, decision, note = null) {
  const form = page.getByRole('form', { name: 'Validate request' })
  await form.getByRole('radio', { name: decision }).check({ force: true }) // the tick card covers the hidden radio
  if (note !== null) await form.getByRole('textbox').last().fill(note)
  await form.getByRole('button', { name: 'Confirm' }).click()
}

const statusBadge = (page, label) => page.getByRole('main').getByText(label, { exact: true }).first()

/** Submit the form and land on the new request's detail page; returns its id. */
async function saveAndSubmit(page) {
  await page.getByRole('button', { name: 'Save and submit' }).click()
  await expect(page).toHaveURL(/\/requests\/[0-9a-f-]{36}$/)
  return page.url().split('/').pop()
}

test('Admin Distribusi enters a request, the Supervisor validates it: ready to plan in the list', async ({ open, api }) => {
  const admin = await open('admin')
  await admin.goto('/requests/new')
  const ref = await fillRequest(admin)
  const id = await saveAndSubmit(admin)
  await expect(statusBadge(admin, 'In review')).toBeVisible()
  // Admin Distribusi may enter but never validate (no request:validate), in the UI and at the API.
  await expect(admin.getByRole('form', { name: 'Validate request' })).toHaveCount(0)
  expect((await api('admin').post(`/requests/${id}/validate`, { decision: 'validate', priority: 'normal' })).status).toBe(403)

  const supervisor = await open('supervisor')
  await supervisor.goto(`/requests/${id}`)
  await expect(supervisor.getByText(ref)).toBeVisible()
  await decide(supervisor, /^Accept/)
  await expect(statusBadge(supervisor, 'Ready to plan')).toBeVisible()
  await evidence(supervisor, 'request-validated')

  const code = (await api('supervisor').get(`/requests/${id}`)).data.code
  await supervisor.goto('/requests')
  await supervisor.getByRole('searchbox', { name: 'Search requests' }).fill(code)
  await expect(supervisor.getByRole('row').filter({ hasText: code })).toBeVisible()
  expect((await api('supervisor').get(`/requests/${id}`)).data.status).toBe('validated')
})

test('urgent needs a reason; a request returned for revision can be resubmitted and accepted', async ({ open, api }) => {
  const admin = await open('admin')
  await admin.goto('/requests/new')
  await fillRequest(admin, { priority: 'Urgent' })
  await admin.getByRole('button', { name: 'Save and submit' }).click()
  await expect(admin.getByText(/urgent reason/i).locator('..').getByText(/required|wajib/i).first()).toBeVisible()
  await expect(admin).toHaveURL(/\/requests\/new$/)

  await admin.getByRole('textbox', { name: /Urgent reason/ }).fill('Rumah sakit kehabisan oksigen')
  const id = await saveAndSubmit(admin)

  const supervisor = await open('supervisor')
  await supervisor.goto(`/requests/${id}`)
  await expect(supervisor.getByText('Rumah sakit kehabisan oksigen').first()).toBeVisible()
  // The screen offers only accept and reject; the API still takes a return for revision, and Admin can resubmit it.
  await expect(supervisor.getByRole('form', { name: 'Validate request' }).getByRole('radio')).toHaveCount(2)
  expect((await api('supervisor').post(`/requests/${id}/validate`, { decision: 'revision', note: 'Lampirkan memo yang ditandatangani' })).status).toBe(200)
  await supervisor.reload()
  await expect(statusBadge(supervisor, 'Needs revision')).toBeVisible()
  await evidence(supervisor, 'request-returned-for-revision')

  await admin.goto(`/requests/${id}`)
  await expect(admin.getByText('Lampirkan memo yang ditandatangani').first()).toBeVisible()
  await admin.getByRole('link', { name: 'Edit and resubmit' }).click()
  await admin.getByRole('textbox', { name: 'Notes' }).fill('Memo sudah ditandatangani')
  await admin.getByRole('button', { name: 'Save and submit' }).click()
  await expect(admin).toHaveURL(new RegExp(`/requests/${id}$`))
  await expect(statusBadge(admin, 'In review')).toBeVisible()

  await supervisor.goto(`/requests/${id}`)
  // The operational priority keeps the requested Urgent unless the Supervisor changes it.
  await expect(supervisor.getByRole('combobox', { name: 'Operational priority' })).toHaveValue('urgent')
  await decide(supervisor, /^Accept/)
  await expect(statusBadge(supervisor, 'Ready to plan')).toBeVisible()
  const data = (await api('supervisor').get(`/requests/${id}`)).data
  expect(data.status).toBe('validated')
  expect(data.priority).toBe('urgent')
})

test('SOD-01: whoever entered a request cannot validate it, even holding the Supervisor role; another Supervisor can', async ({ seed, open, api }) => {
  const { requests } = seed({ requests: [{ key: 'own', status: 'in_review', entered_by: 'adminsup' }] })
  const own = requests.own

  const res = await api('adminSupervisor').post(`/requests/${own.id}/validate`, { decision: 'validate', priority: 'normal' })
  expect(res.status).toBe(403)
  expect(res.body.error.code).toBe('SOD_OWN_ENTRY')

  const hybrid = await open('adminSupervisor')
  await hybrid.goto(`/requests/${own.id}`)
  await expect(hybrid.getByText(own.code).first()).toBeVisible()
  await expect(hybrid.getByText('You entered this request, so another Supervisor or Manager validates it.')).toBeVisible()
  await expect(hybrid.getByRole('form', { name: 'Validate request' })).toHaveCount(0)
  await evidence(hybrid, 'sod-01-own-entry')

  const ok = await api('supervisor').post(`/requests/${own.id}/validate`, { decision: 'validate', priority: 'normal' })
  expect(ok.status, JSON.stringify(ok.body)).toBe(200)
})
