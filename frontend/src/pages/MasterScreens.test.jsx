// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes, useLocation } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { emptyTrip, planToState, structuralProblems, toDocument } from '../components/plan/planModel'
import { permsOf } from '../test/roleDefaults'

const auth = { user: { name: 'Sari Dewi', roles: [] }, logout: vi.fn(), can: () => false }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/client', () => ({ api: vi.fn() }))
vi.mock('../components/NotificationBell', () => ({ default: () => null }))
vi.mock('../components/ErpBanner', () => ({ default: () => null }))
const { api } = await import('../api/client')
const { default: MasterList } = await import('./MasterList')
const { default: MasterRecord } = await import('./MasterRecord')
const { Layout } = await import('../components/Layout')
const { hoursLabel } = await import('./scheduleHours')

const as = (role) => { auth.can = (...p) => p.some((x) => permsOf([role]).includes(x)) }
function Where() { return <p data-testid="where">{useLocation().pathname}</p> }
const renderAt = (path, routes) => render(
  <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
    <MemoryRouter initialEntries={[path]}><Routes>{routes}<Route path="*" element={null} /></Routes><Where /></MemoryRouter>
  </QueryClientProvider>,
)
const customer = { id: 'c1', code: 'CUST-01', name: 'PT Maju', city: 'Gresik', isActive: true }

beforeEach(() => { vi.clearAllMocks(); localStorage.clear(); api.mockResolvedValue({ data: [], meta: {} }) })
afterEach(cleanup)

describe('Customer and employee masters', () => {
  it('lists active customers; only a manager of the master can add', async () => {
    as('dist_admin')
    api.mockResolvedValue({ data: [customer], meta: {} })
    renderAt('/customers', <Route path="/customers" element={<MasterList kind="customers" />} />)
    expect((await screen.findByRole('link', { name: 'CUST-01' })).getAttribute('href')).toBe('/customers/c1')
    expect(api.mock.calls[0][0]).toBe('/customers?limit=25&active=1')
    expect(screen.queryByRole('link', { name: /Tambah/ })).toBeNull()
  })

  it('creates an employee after the required fields are filled in', async () => {
    as('supervisor')
    const user = userEvent.setup()
    renderAt('/employees/new', <Route path="/employees/new" element={<MasterRecord kind="employees" />} />)
    await user.click(screen.getByRole('button', { name: 'Simpan' }))
    expect(screen.getByText('Nama wajib diisi.')).toBeTruthy()
    await user.type(screen.getByLabelText(/^Nama/), 'Siti')
    await user.click(screen.getByRole('button', { name: 'Simpan' }))
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/employees'))
    expect(api).toHaveBeenCalledWith('/employees', { method: 'POST', body: { name: 'Siti', department_id: null, position: null, phone: null, site_code: null } })
  })

  it('continues to the licence data when the new employee is a driver', async () => {
    as('supervisor')
    const user = userEvent.setup()
    api.mockImplementation(async (path) => (path.startsWith('/employees') ? { data: { id: 'e9' } } : { data: [] }))
    renderAt('/employees/new', <Route path="/employees/new" element={<MasterRecord kind="employees" />} />)
    await user.click(screen.getByRole('button', { name: 'Sopir' }))
    await user.type(screen.getByLabelText(/^Nama/), 'Budi')
    await user.click(screen.getByRole('button', { name: 'Simpan' }))
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/fleet/crew/new'))
  })

  it('filters by the department and work site of the ERP', async () => {
    as('supervisor')
    api.mockResolvedValue({ filters: { departments: [{ id: 'd1', name: 'DRIVER' }], sites: [{ code: 'S1', name: 'Kantor Pusat' }] }, data: [{ id: 'e1', name: 'Budi', isActive: true, crew: { id: 'k1', role: 'driver', isActive: true, licenseMissing: true } }, { id: 'e2', name: 'Siti', isActive: true, crew: null }], meta: {} })
    renderAt('/employees?department=d1', <Route path="/employees" element={<MasterList kind="employees" />} />)
    expect((await screen.findByRole('link', { name: 'Budi' })).closest('tr').textContent).toContain('SIM belum diisi')
    expect(screen.getAllByText('SIM belum diisi')).toHaveLength(1)
    expect(api.mock.calls[0][0]).toContain('department=d1')
    expect(screen.queryByText('Semua kru')).toBeNull()
    await userEvent.selectOptions(screen.getByLabelText('Lokasi kerja'), 'Kantor Pusat')
    await waitFor(() => expect(api.mock.calls.at(-1)[0]).toContain('site=S1'))
  })

  it('leaves name and status of an ERP employee to the ERP', async () => {
    as('supervisor')
    const user = userEvent.setup()
    api.mockImplementation(async (path) => (path.startsWith('/employees') ? { data: { id: 'e1', name: 'Budi', position: 'Staf', erpEmployeeId: 7, isActive: true, crew: null } } : { data: [] }))
    renderAt('/employees/e1', <Route path="/employees/:id" element={<MasterRecord kind="employees" />} />)
    expect((await screen.findByLabelText(/^Nama/)).disabled).toBe(true)
    expect(screen.queryByRole('button', { name: 'Nonaktifkan' })).toBeNull()
    expect(screen.getByRole('link', { name: 'Jadikan sopir' }).getAttribute('href')).toBe('/fleet/crew/new?employee=e1&role=driver')
    await user.click(screen.getByRole('button', { name: 'Simpan' }))
    await waitFor(() => expect(api.mock.calls.some((c) => c[1]?.method === 'PATCH')).toBe(true))
    expect(api.mock.calls.find((c) => c[1]?.method === 'PATCH')[1].body).not.toHaveProperty('name')
  })

  it('edits without sending the fixed code, and deactivates', async () => {
    as('supervisor')
    const user = userEvent.setup()
    let saved = customer
    api.mockImplementation(async (path, options) => {
      if (options?.body && 'is_active' in options.body) saved = { ...saved, isActive: options.body.is_active }
      return { data: saved }
    })
    renderAt('/customers/c1', <Route path="/customers/:id" element={<MasterRecord kind="customers" />} />)
    expect((await screen.findByLabelText(/^Kode pelanggan/)).disabled).toBe(true)
    await user.click(screen.getByRole('button', { name: 'Nonaktifkan' }))
    expect(await screen.findByRole('button', { name: 'Aktifkan' })).toBeTruthy()
    await user.click(screen.getByRole('button', { name: 'Simpan' }))
    await waitFor(() => expect(api.mock.calls.some((c) => c[1]?.body?.name)).toBe(true))
    expect(api.mock.calls.find((c) => c[1]?.body?.name)[1].body).not.toHaveProperty('code')
  })
})

describe('Sidebar', () => {
  it('shrinks to icons that keep their names, and remembers it', async () => {
    as('supervisor')
    api.mockResolvedValue({ data: { total: 5, byStatus: { in_review: 2 } } })
    const user = userEvent.setup()
    renderAt('/', <Route element={<Layout />}><Route path="/" element={<p>isi</p>} /></Route>)
    expect(screen.queryByRole('link', { name: /Antrean permintaan/ })).toBeNull()
    expect(screen.getByRole('link', { name: /Semua permintaan/ }).getAttribute('title')).toBeNull()
    await user.click(screen.getByRole('button', { name: 'Ciutkan bilah samping' }))
    expect(screen.getByRole('link', { name: /Semua permintaan/ }).getAttribute('title')).toBe('Semua permintaan')
    cleanup()
    renderAt('/', <Route element={<Layout />}><Route path="/" element={<p>isi</p>} /></Route>)
    expect(screen.getByRole('button', { name: 'Perluas bilah samping' })).toBeTruthy()
  })
})

describe('Trip hours and loading point', () => {
  it('labels an entry with its WIB hours', () => {
    expect(hoursLabel({ departAt: '2026-12-22T07:00:00+00:00', returnAt: '2026-12-22T08:00:00+00:00' })).toBe('14.00–15.00')
    expect(hoursLabel({ departAt: '2026-12-22T07:00:00+00:00', returnAt: null })).toBe('14.00–?')
    expect(hoursLabel({ shift: 'pagi' })).toBe('Shift pagi')
  })

  it('keeps the loading point through save and load, and refuses loading after departure', () => {
    const trip = { ...emptyTrip('2026-12-22'), depart: '2026-12-22T14:00', loadingLocationId: 'w1', loadingPoint: ' DOCK-3 ', loadingAt: '2026-12-22T13:00' }
    const sent = toDocument({ notes: '', shipments: [], trips: [trip] }).trips[0]
    expect(sent).toMatchObject({ loading_location_id: 'w1', loading_point: 'DOCK-3', loading_at: '2026-12-22T06:00:00.000Z' })
    const loaded = planToState({ trips: [{ key: 'T', tripDate: '2026-12-22', loadingLocation: { id: 'w1' }, loadingPoint: 'DOCK-3', loadingAt: sent.loading_at }] }).trips[0]
    expect(loaded).toMatchObject({ loadingLocationId: 'w1', loadingPoint: 'DOCK-3', loadingAt: '2026-12-22T13:00' })
    expect(structuralProblems({ shipments: [], trips: [{ ...trip, loadingAt: '2026-12-22T15:00' }] }, {}).some((p) => /pemuatan setelah keberangkatan/.test(p))).toBe(true)
  })
})
