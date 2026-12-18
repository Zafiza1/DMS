// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes, useLocation } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { CARGO_CLASSES } from '../constants'
import { setLanguageForTests } from '../i18n'
import { permsOf } from '../test/roleDefaults'

const auth = { user: null, hasRole: () => false, can: () => false }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/requests', () => ({
  listRequestTypes: vi.fn(), listDepartments: vi.fn(), getRequest: vi.fn(), createRequest: vi.fn(), updateRequest: vi.fn(), submitRequest: vi.fn(), cancelRequest: vi.fn(),
  validateRequest: vi.fn(), listRequestWarnings: vi.fn(), dismissWarning: vi.fn(), uploadAttachment: vi.fn(), openAttachment: vi.fn(),
}))
vi.mock('../api/client', () => ({ api: vi.fn() }))
// The picker has its own tests (LocationScreens.test.jsx); here it only reports a chosen location.
vi.mock('../components/LocationPicker', () => ({
  default: ({ label, value, onChange }) => (
    <button type="button" onClick={() => onChange({ id: `loc-${label}`, name: `Lokasi ${label}` })}>{value ? `Dipilih: ${value.name}` : `Pilih ${label}`}</button>
  ),
}))
const requests = await import('../api/requests')
const { api } = await import('../api/client')
const { default: RequestForm } = await import('./RequestForm')
const { default: RequestDetail } = await import('./RequestDetail')
const { default: Queue } = await import('./Queue')
const { default: Requests } = await import('./Requests')

const as = (roles, extra = {}) => { auth.user = { id: 'u1', roles, permissions: permsOf(roles), department: { id: 'dep1', name: 'Sales' }, ...extra }; auth.hasRole = (...r) => r.some((x) => roles.includes(x)); auth.can = (...p) => p.some((x) => permsOf(roles).includes(x)) }
function Where() { const l = useLocation(); return <p data-testid="where">{l.pathname}{l.search}</p> }
const renderAt = (path, element, route = path.split('?')[0]) => {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[path]}>
        <Routes>
          <Route path={route} element={element} />
          <Route path="*" element={<Where />} />
        </Routes>
        <Where />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}
const apiError = (status, code, message, extra = {}) => Object.assign(new Error(message), { status, code, body: { error: { code, message } }, ...extra })
const request = (over = {}) => ({
  id: 'r1', code: 'DR-001', status: 'in_review', source: 'manual', priority: 'normal', requestedPriority: 'normal', type: { id: 't1', name: 'Pengiriman', code: 'DLV' },
  department: 'Sales', departmentId: 'dep1', requesterName: 'Budi', channel: 'phone', channelRef: null, urgentReason: null, businessRef: {}, neededBy: null,
  cargoWeightKg: '1000', cargoVolumeM3: '6', cargoAreaM2: null, updatedAt: 'u1', attachments: [], approvals: [], warnings: [],
  items: [{ id: 'i1', lineNo: 1, description: 'Tabung oksigen', qty: '10', uom: 'tabung', weightKg: '1000', direction: 'outbound', cargoClass: 'general' }],
  locations: [{ id: 'l1', role: 'pickup', locationName: 'Gudang', address: null }, { id: 'l2', role: 'delivery', locationName: 'Pabrik', address: null }], ...over,
})

beforeEach(() => {
  vi.clearAllMocks()
  requests.listRequestTypes.mockResolvedValue([{ id: 't1', code: 'DLV', name: 'Pengiriman', requires_business_ref: false }])
  requests.listDepartments.mockResolvedValue([{ id: 'dep1', code: 'SLS', name: 'Sales' }, { id: 'dep2', code: 'PRD', name: 'Produksi' }])
  api.mockImplementation(async (path) => (path.startsWith('/request-types') ? [] : { data: [], meta: {} }))
})
afterEach(cleanup)

describe('Request form (SCR-01)', () => {
  const fillBasics = async (user, channel = 'phone') => {
    await screen.findByRole('option', { name: /Pengiriman/ })
    await user.selectOptions(screen.getByLabelText(/^Jenis request/), 't1')
    await user.type(screen.getByLabelText(/^Nama pemohon/), 'Budi')
    await user.selectOptions(screen.getByLabelText(/^Saluran permintaan/), channel)
  }

  it('shows Admin the intake fields: cargo dimensions with units and no approval or emergency step', async () => {
    as(['dist_admin'])
    renderAt('/requests/new', <RequestForm />)
    expect(await screen.findByLabelText(/Berat total \(kg\)/)).toBeTruthy()
    expect(screen.getByLabelText(/Volume total \(m³\)/)).toBeTruthy()
    expect(screen.getByLabelText(/Luas permukaan total \(m²\)/)).toBeTruthy()
    await screen.findByRole('option', { name: 'Produksi (PRD)' })
    expect(screen.getByLabelText(/^Departemen pemohon/).value).toBe('dep1')
    expect(screen.queryByText(/emergency|darurat/i)).toBeNull()
    expect(screen.queryByText(/persetujuan departemen|department head/i)).toBeNull()
    expect(screen.getByText(/Draf boleh disimpan tanpa ketiganya/)).toBeTruthy()
  })

  it('lets Admin enter the request for another department (QA review T-078 F1)', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    requests.createRequest.mockResolvedValue({ data: { id: 'r9' } })
    renderAt('/requests/new', <RequestForm />)
    await fillBasics(user)
    await screen.findByRole('option', { name: 'Produksi (PRD)' })
    await user.selectOptions(screen.getByLabelText(/^Departemen pemohon/), 'dep2')
    await user.click(screen.getByRole('button', { name: 'Simpan draf' }))
    await waitFor(() => expect(requests.createRequest).toHaveBeenCalled())
    expect(requests.createRequest.mock.calls[0][0].department_id).toBe('dep2')
  })

  it('requires a department when the account has none', async () => {
    as(['dist_admin'], { department: null })
    const user = userEvent.setup()
    renderAt('/requests/new', <RequestForm />)
    await fillBasics(user)
    await user.click(screen.getByRole('button', { name: 'Simpan draf' }))
    expect((await screen.findAllByText(/Departemen pemohon wajib ada/)).length).toBeGreaterThan(0)
    expect(requests.createRequest).not.toHaveBeenCalled()
  })

  it('asks for the urgent reason only when priority is urgent', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    renderAt('/requests/new', <RequestForm />)
    await screen.findByLabelText(/Berat total/)
    expect(screen.queryByLabelText(/Alasan urgent/)).toBeNull()
    await user.click(screen.getByRole('radio', { name: /Urgent/ }))
    expect(screen.getByLabelText(/Alasan urgent/)).toBeTruthy()
    await user.click(screen.getByRole('button', { name: 'Simpan draf' }))
    expect((await screen.findAllByText(/Alasan urgent wajib diisi/)).length).toBeGreaterThan(0)
    expect(requests.createRequest).not.toHaveBeenCalled()
  })

  it('saves a draft without cargo dimensions and opens the new request', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    requests.createRequest.mockResolvedValue({ data: { id: 'r9' } })
    renderAt('/requests/new', <RequestForm />)
    await fillBasics(user)
    await user.click(screen.getByRole('button', { name: 'Simpan draf' }))
    await waitFor(() => expect(requests.createRequest).toHaveBeenCalled())
    const body = requests.createRequest.mock.calls[0][0]
    expect(body).toMatchObject({ cargo_weight_kg: null, cargo_volume_m3: null, cargo_area_m2: null, department_id: 'dep1', channel: 'phone', locations: [] })
    expect(requests.submitRequest).not.toHaveBeenCalled()
    expect((await screen.findAllByTestId('where')).some((n) => n.textContent === '/requests/r9')).toBe(true)
  })

  it('refuses to submit a memo request without evidence and says what is missing', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    renderAt('/requests/new', <RequestForm />)
    await fillBasics(user, 'memo')
    await user.click(screen.getByRole('button', { name: 'Simpan dan ajukan' }))
    const alert = await screen.findByRole('alert')
    expect(within(alert).getByText(/Lampirkan bukti permintaan/)).toBeTruthy()
    expect(within(alert).getByText(/Pilih minimal dua lokasi/)).toBeTruthy()
    expect(requests.createRequest).not.toHaveBeenCalled()
  })

  it('creates with stops from the picker (location_id), uploads evidence, then submits', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    requests.createRequest.mockResolvedValue({ data: { id: 'r9' } })
    requests.uploadAttachment.mockResolvedValue({})
    requests.submitRequest.mockResolvedValue({})
    renderAt('/requests/new', <RequestForm />)
    await fillBasics(user, 'email')
    await user.type(screen.getByLabelText(/^Berat total/), '1000')
    await user.type(screen.getByLabelText(/^Volume total/), '6')
    await user.type(screen.getByLabelText(/^Luas permukaan total/), '4')
    await user.type(screen.getByLabelText('Item 1 deskripsi'), 'Tabung oksigen')
    await user.click(screen.getByRole('button', { name: 'Pilih Lokasi titik 1' }))
    await user.click(screen.getByRole('button', { name: 'Pilih Lokasi titik 2' }))
    const file = new File(['%PDF'], 'memo.pdf', { type: 'application/pdf' })
    await user.upload(screen.getByLabelText(/^Bukti permintaan/), file)
    await user.click(screen.getByRole('button', { name: 'Simpan dan ajukan' }))
    await waitFor(() => expect(requests.submitRequest).toHaveBeenCalledWith('r9'))
    const body = requests.createRequest.mock.calls[0][0]
    expect(body).toMatchObject({ cargo_weight_kg: 1000, cargo_volume_m3: 6, cargo_area_m2: 4 })
    expect(body.locations.map((l) => [l.location_id, l.role])).toEqual([['loc-Lokasi titik 1', 'pickup'], ['loc-Lokasi titik 2', 'delivery']])
    expect(requests.uploadAttachment).toHaveBeenCalledWith('r9', file)
  }, 20000)

  it('shows the server refusal as a list naming the field', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    requests.createRequest.mockRejectedValue(apiError(422, 'VALIDATION_FAILED', 'Data tidak valid', { errors: { requester_name: ['Nama pemohon wajib diisi.'] } }))
    renderAt('/requests/new', <RequestForm />)
    await fillBasics(user)
    await user.click(screen.getByRole('button', { name: 'Simpan draf' }))
    expect((await screen.findAllByText('Nama pemohon wajib diisi.')).length).toBeGreaterThan(0)
  })

  it('loads a request for revision and keeps stops it cannot map untouched', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    requests.getRequest.mockResolvedValue({ data: request({ status: 'revision', decisionNote: 'Lengkapi luas.' }) })
    requests.updateRequest.mockResolvedValue({ data: request() })
    renderAt('/requests/r1/edit', <RequestForm />, '/requests/:id/edit')
    expect(await screen.findByText('Lengkapi luas.')).toBeTruthy()
    expect(screen.getByLabelText(/^Berat total/).value).toBe('1000')
    await user.type(screen.getByLabelText(/^Luas permukaan total/), '4')
    await user.click(screen.getByRole('button', { name: 'Simpan draf' }))
    await waitFor(() => expect(requests.updateRequest).toHaveBeenCalled())
    const [id, body] = requests.updateRequest.mock.calls[0]
    expect(id).toBe('r1')
    expect(body).toMatchObject({ cargo_area_m2: 4, expected_updated_at: 'u1' })
    expect(body).not.toHaveProperty('locations')
  })

  it('blocks roles other than Admin Distribusi', async () => {
    as(['supervisor'])
    renderAt('/requests/new', <RequestForm />)
    expect(await screen.findByText(/Hanya Admin Distribusi/)).toBeTruthy()
  })

  it('shows an error state when the request to edit cannot be loaded', async () => {
    as(['dist_admin'])
    requests.getRequest.mockRejectedValue(apiError(500, 'INTERNAL', 'Gagal memuat'))
    renderAt('/requests/r1/edit', <RequestForm />, '/requests/:id/edit')
    expect(await screen.findByText('Request tidak dapat dimuat')).toBeTruthy()
    expect(screen.getByRole('button', { name: /Coba lagi/ })).toBeTruthy()
  })
})

describe('Request detail (SCR-02a)', () => {
  it('lets a Supervisor correct the cargo dimensions and validates with all three', async () => {
    as(['supervisor'])
    const user = userEvent.setup()
    requests.getRequest.mockResolvedValue({ data: request() })
    requests.validateRequest.mockResolvedValue({})
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    const area = await screen.findByLabelText(/^Luas permukaan total/)
    expect(screen.getByLabelText(/^Berat total/).value).toBe('1000')
    await user.type(area, '6')
    await user.click(screen.getByRole('button', { name: 'Konfirmasi' }))
    await waitFor(() => expect(requests.validateRequest).toHaveBeenCalled())
    expect(requests.validateRequest.mock.calls[0]).toEqual(['r1', { decision: 'validate', note: null, priority: 'normal', cargo_weight_kg: 1000, cargo_volume_m3: 6, cargo_area_m2: 6 }])
  })

  it('refuses an urgent reason over 500 characters before calling validate (QA T-078 F3)', async () => {
    as(['supervisor'])
    const user = userEvent.setup()
    requests.getRequest.mockResolvedValue({ data: request({ cargoAreaM2: '6', requestedPriority: 'urgent', priority: 'urgent', urgentReason: 'x'.repeat(501) }) })
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    await screen.findByLabelText(/^Alasan urgent/)
    await user.click(screen.getByRole('button', { name: 'Konfirmasi' }))
    expect(await screen.findByText(/Alasan urgent wajib diisi, 10-500 karakter/)).toBeTruthy()
    expect(requests.validateRequest).not.toHaveBeenCalled()
  })

  it('does not call validate while a dimension is still empty', async () => {
    as(['supervisor'])
    const user = userEvent.setup()
    requests.getRequest.mockResolvedValue({ data: request() })
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    await screen.findByLabelText(/^Luas permukaan total/)
    await user.click(screen.getByRole('button', { name: 'Konfirmasi' }))
    expect(await screen.findByText(/Luas permukaan total wajib diisi/)).toBeTruthy()
    expect(requests.validateRequest).not.toHaveBeenCalled()
  })

  it('shows the server refusal CARGO_DIMENSIONS_REQUIRED on the field', async () => {
    as(['supervisor'])
    const user = userEvent.setup()
    requests.getRequest.mockResolvedValue({ data: request({ cargoAreaM2: '4' }) })
    requests.validateRequest.mockRejectedValue(apiError(422, 'CARGO_DIMENSIONS_REQUIRED', 'Berat, volume, dan luas muatan wajib diisi', { body: { error: { details: [{ field: 'cargo_area_m2' }] } } }))
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    await screen.findByLabelText(/^Luas permukaan total/)
    await user.click(screen.getByRole('button', { name: 'Konfirmasi' }))
    expect(await screen.findByText('Berat, volume, dan luas muatan wajib diisi')).toBeTruthy()
  })

  it('has no department approval or emergency actions, and shows the origin and gaps', async () => {
    as(['manager'])
    requests.getRequest.mockResolvedValue({ data: request({ status: 'draft', source: 'erp', urgentReason: 'Stok habis', priority: 'urgent' }) })
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    expect((await screen.findAllByText('ERP')).length).toBeGreaterThan(0)
    expect(screen.getByText('Stok habis')).toBeTruthy()
    expect(screen.getAllByText('Belum diisi').length).toBe(1)
    expect(screen.queryByText(/emergency/i)).toBeNull()
    expect(screen.queryByRole('button', { name: /setujui|approve/i })).toBeNull()
  })

  it('lets Admin edit and submit a draft but never validate', async () => {
    as(['dist_admin'])
    requests.getRequest.mockResolvedValue({ data: request({ status: 'draft' }) })
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    expect(await screen.findByRole('link', { name: /Ubah request/ })).toBeTruthy()
    expect(screen.getByRole('button', { name: /Ajukan ke Supervisor/ })).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Konfirmasi' })).toBeNull()
  })

  it('shows an error state with retry when the request cannot be loaded', async () => {
    as(['dist_admin'])
    requests.getRequest.mockRejectedValue(apiError(404, 'NOT_FOUND', 'Tidak ada'))
    renderAt('/requests/r1', <RequestDetail />, '/requests/:id')
    expect(await screen.findByText('Request tidak ditemukan')).toBeTruthy()
  })
})

describe('Queue (SCR-02)', () => {
  const row = (over = {}) => ({ id: 'r1', code: 'DR-001', status: 'in_review', source: 'manual', priority: 'normal', department: 'Sales', type: { code: 'DLV' }, cargoWeightKg: '1', cargoVolumeM3: null, cargoAreaM2: null, ...over })

  it('reads its filters from the URL and sends them to the API', async () => {
    as(['supervisor'])
    renderAt('/queue?source=erp&q=gresik&status=draft', <Queue />)
    await waitFor(() => expect(api).toHaveBeenCalled())
    const url = api.mock.calls.map((c) => c[0]).find((u) => u.startsWith('/requests?'))
    const q = new URLSearchParams(url.split('?')[1])
    expect(Object.fromEntries(q)).toMatchObject({ source: 'erp', q: 'gresik', status: 'draft' })
    expect(q.has('emergency')).toBe(false)
  })

  it('shows the origin badge and what a request still lacks', async () => {
    as(['supervisor'])
    api.mockImplementation(async (path) => (path.startsWith('/requests?') ? { data: [row(), row({ id: 'r2', code: 'DR-002', source: 'erp' })], meta: {} } : []))
    renderAt('/queue', <Queue />)
    await screen.findAllByRole('link', { name: 'DR-002' })
    expect(screen.getAllByText('ERP', { selector: 'span' }).length).toBeGreaterThan(0)
    expect(screen.getAllByText('Manual', { selector: 'span' }).length).toBeGreaterThan(0)
    expect(screen.getAllByText(/Belum lengkap: volume, luas permukaan/).length).toBeGreaterThan(0)
    expect(screen.getAllByRole('link', { name: 'Validasi DR-001' }).length).toBeGreaterThan(0)
  })

  it('shows the empty state, and an error state with retry', async () => {
    as(['supervisor'])
    renderAt('/queue', <Queue />)
    expect(await screen.findByText('Tidak ada request')).toBeTruthy()
    cleanup()
    api.mockImplementation(async (path) => { if (path.startsWith('/requests?')) throw apiError(500, 'INTERNAL', 'Server error'); return [] })
    renderAt('/queue', <Queue />)
    expect(await screen.findByText('Antrean tidak dapat dimuat')).toBeTruthy()
    expect(screen.getByRole('button', { name: /Coba lagi/ })).toBeTruthy()
  })
})

describe('Request list', () => {
  it('lists requests with origin badge and an input button for Admin', async () => {
    as(['dist_admin'])
    api.mockImplementation(async () => ({ data: [{ id: 'r1', code: 'DR-001', status: 'draft', source: 'erp', priority: 'normal', type: { name: 'Pengiriman' }, requesterName: 'Budi', cargoWeightKg: null, cargoVolumeM3: null, cargoAreaM2: null }], meta: {} }))
    renderAt('/requests?source=erp', <Requests />)
    // Rendered twice: the mobile card list and the desktop table (CSS decides which one shows).
    expect(await screen.findAllByText('DR-001')).toHaveLength(2)
    expect(screen.getByText('ERP', { selector: 'span' })).toBeTruthy()
    expect(screen.getByRole('link', { name: /Request baru/ })).toBeTruthy()
    // List and summary both carry the URL filters.
    expect(api.mock.calls.map((c) => c[0]).filter((u) => u.startsWith('/requests')).every((u) => u.includes('source=erp'))).toBe(true)
    expect(api.mock.calls.some((c) => c[0].startsWith('/requests/summary'))).toBe(true)
  })

  it('renders in English when English is chosen, and shared labels follow the language', async () => {
    setLanguageForTests('en')
    try {
      as(['dist_admin'])
      renderAt('/requests', <Requests />)
      expect(await screen.findByText('No requests yet')).toBeTruthy()
      expect(screen.getByRole('heading', { name: 'Requests' })).toBeTruthy()
      expect(screen.getAllByRole('link', { name: /New request/ }).length).toBeGreaterThan(0)
      expect(CARGO_CLASSES[0][1]).toBe('General')
    } finally {
      setLanguageForTests('id')
    }
    expect(CARGO_CLASSES[0][1]).toBe('Umum')
  })

  it('shows loading then empty with an action, and an error with retry', async () => {
    as(['dist_admin'])
    renderAt('/requests', <Requests />)
    expect(await screen.findByText('Belum ada request')).toBeTruthy()
    cleanup()
    api.mockRejectedValue(apiError(500, 'INTERNAL', 'Gagal'))
    renderAt('/requests', <Requests />)
    expect(await screen.findByText('Request tidak dapat dimuat')).toBeTruthy()
  })
})
