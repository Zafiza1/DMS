// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { permsOf } from '../test/roleDefaults'

const auth = { user: null, hasRole: () => false, can: () => false }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/locations', () => ({
  listLocations: vi.fn(), getLocation: vi.fn(), createLocation: vi.fn(), updateLocation: vi.fn(), createRequestLocation: vi.fn(),
}))
const api = await import('../api/locations')
const { default: Locations } = await import('./Locations')
const { default: LocationDetail } = await import('./LocationDetail')
const { default: LocationPicker } = await import('../components/LocationPicker')

const as = (roles) => { auth.user = { id: 1, roles, permissions: permsOf(roles) }; auth.hasRole = (...r) => r.some((x) => roles.includes(x)); auth.can = (...p) => p.some((x) => permsOf(roles).includes(x)) }
const renderAt = (path, element, route = path) => {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[path]}>
        <Routes>
          <Route path={route} element={element} />
          <Route path="/locations/:id" element={<p>Detail dibuka</p>} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )
}
const loc = (over = {}) => ({
  id: 'l1', code: 'C-014', name: 'PT Maju Jaya', type: 'customer', address: 'Jl. Raya 1', city: 'Surabaya', region: 'Jatim',
  latitude: null, longitude: null, contactName: null, contactPhone: null, timeWindowStart: '08:00', timeWindowEnd: '16:00',
  accessNotes: null, isActive: true, erpPartnerCode: null, usedByRequests: 14, updatedAt: 't1', ...over,
})
const apiError = (status, error, extra = {}) => Object.assign(new Error(error.message), { status, body: { error }, ...extra })

beforeEach(() => {
  vi.clearAllMocks()
  api.listLocations.mockResolvedValue({ data: [loc(), loc({ id: 'l2', code: 'WH-001', name: 'Gudang Utama', type: 'warehouse', timeWindowStart: null, timeWindowEnd: null, isActive: false })], meta: {} })
})
afterEach(cleanup)

describe('Locations list (SCR-10)', () => {
  it('shows the master with add button for a Supervisor', async () => {
    as(['supervisor'])
    renderAt('/locations', <Locations />)
    expect(await screen.findByText('PT Maju Jaya')).toBeTruthy()
    expect(screen.getByRole('link', { name: 'Tambah lokasi' })).toBeTruthy()
    expect(screen.getByText('08:00-16:00')).toBeTruthy()
    expect(screen.getByText('24 jam')).toBeTruthy()
    expect(api.listLocations).toHaveBeenCalledWith({ limit: 25, active: '1' })
  })

  it('shows the 403 state to Admin Distribusi and never calls the API', async () => {
    as(['dist_admin'])
    renderAt('/locations', <Locations />)
    expect(await screen.findByText(/tidak memiliki akses ke data induk lokasi/)).toBeTruthy()
    expect(screen.queryByRole('link', { name: 'Tambah lokasi' })).toBeNull()
    expect(api.listLocations).not.toHaveBeenCalled()
  })

  it('filters by type through the URL and offers to clear', async () => {
    as(['super_admin'])
    const user = userEvent.setup()
    renderAt('/locations', <Locations />)
    await screen.findByText('PT Maju Jaya')
    await user.selectOptions(screen.getByLabelText('Jenis'), 'warehouse')
    await waitFor(() => expect(api.listLocations).toHaveBeenLastCalledWith({ limit: 25, type: 'warehouse', active: '1' }))
    expect(screen.getByRole('button', { name: 'Hapus filter' })).toBeTruthy()
  })

  it('shows empty and error states', async () => {
    as(['supervisor'])
    api.listLocations.mockResolvedValueOnce({ data: [], meta: {} })
    renderAt('/locations', <Locations />)
    expect(await screen.findByText('Belum ada lokasi')).toBeTruthy()
    cleanup()
    api.listLocations.mockRejectedValueOnce(Object.assign(new Error('Server error'), { status: 500 }))
    renderAt('/locations', <Locations />)
    expect(await screen.findByText('Lokasi tidak dapat dimuat')).toBeTruthy()
    expect(screen.getByRole('button', { name: /Coba lagi/ })).toBeTruthy()
  })
})

describe('Location form (SCR-11)', () => {
  const fill = async (user) => {
    await user.type(screen.getByLabelText(/^Kode( \*)?$/), 'C-099')
    await user.type(screen.getByLabelText(/^Nama( \*)?$/), 'PT Maju Jaya')
    await user.type(screen.getByLabelText(/^Alamat/), 'Jl. Raya 1')
    await user.type(screen.getByLabelText(/^Kota/), 'Surabaya')
    await user.type(screen.getByLabelText(/^Wilayah/), 'Jatim')
  }

  it('lists the duplicates and "Tetap simpan" resends with confirm_duplicate', async () => {
    as(['supervisor'])
    const dup = apiError(422, { code: 'VALIDATION_FAILED', message: 'Mirip', details: [{ field: 'name', issue: 'POSSIBLE_DUPLICATE', matches: [{ id: 'l1', code: 'C-014', name: 'PT Maju Jaya', address: 'Jl. Raya 1', isActive: true }] }] })
    api.createLocation.mockRejectedValueOnce(dup).mockResolvedValueOnce({ data: loc({ id: 'new1', code: 'C-099' }) })
    const user = userEvent.setup()
    renderAt('/locations/new', <LocationDetail />)
    await fill(user)
    await user.click(screen.getByRole('button', { name: 'Simpan lokasi' }))
    const alert = await screen.findByRole('alert')
    expect(within(alert).getByText('Lokasi serupa sudah ada')).toBeTruthy()
    expect(within(alert).getByText(/C-014/)).toBeTruthy()
    expect(api.createLocation.mock.calls[0][0].confirm_duplicate).toBeUndefined()
    await user.click(within(alert).getByRole('button', { name: 'Tetap simpan' }))
    await waitFor(() => expect(api.createLocation).toHaveBeenCalledTimes(2))
    expect(api.createLocation.mock.calls[1][0]).toMatchObject({ code: 'C-099', name: 'PT Maju Jaya', confirm_duplicate: true })
    expect(await screen.findByText('Detail dibuka')).toBeTruthy()
  })

  it('shows "code taken" inline under the code field', async () => {
    as(['supervisor'])
    api.createLocation.mockRejectedValueOnce(apiError(422, { code: 'LOCATION_CODE_TAKEN', message: 'Kode sudah dipakai oleh PT Maju Jaya', details: [{ field: 'code', issue: 'LOCATION_CODE_TAKEN', message: 'Kode sudah dipakai oleh PT Maju Jaya' }] }))
    const user = userEvent.setup()
    renderAt('/locations/new', <LocationDetail />)
    await fill(user)
    await user.click(screen.getByRole('button', { name: 'Simpan lokasi' }))
    const code = screen.getByLabelText(/^Kode( \*)?$/)
    await waitFor(() => expect(code.getAttribute('aria-invalid')).toBe('true'))
    expect(screen.getByText('Kode sudah dipakai oleh PT Maju Jaya')).toBeTruthy()
  })

  it('blocks Admin Distribusi from the master form', async () => {
    as(['dist_admin'])
    renderAt('/locations/new', <LocationDetail />)
    expect(await screen.findByText(/tidak memiliki akses ke data induk lokasi/)).toBeTruthy()
    expect(screen.queryByLabelText(/^Kode( \*)?$/)).toBeNull()
  })

  it('deactivates after a confirmation that names the usage', async () => {
    as(['supervisor'])
    api.getLocation.mockResolvedValue({ data: loc() })
    api.updateLocation.mockResolvedValue({ data: loc({ isActive: false, updatedAt: 't2' }) })
    const user = userEvent.setup()
    renderAt('/locations/l1', <LocationDetail />, '/locations/:id')
    expect(await screen.findByTestId('used-by')).toHaveProperty('textContent', '14')
    expect(screen.queryByLabelText(/^Kode( \*)?$/)).toBeNull() // code is fixed after creation
    await user.click(screen.getByRole('button', { name: 'Nonaktifkan' }))
    const dialog = await screen.findByRole('dialog')
    expect(within(dialog).getByText(/dipakai oleh 14 permintaan/)).toBeTruthy()
    await user.click(within(dialog).getByRole('button', { name: 'Nonaktifkan lokasi' }))
    await waitFor(() => expect(api.updateLocation).toHaveBeenCalledWith('l1', { is_active: false }))
    expect(await screen.findByText('Lokasi dinonaktifkan.')).toBeTruthy()
  })
})

describe('Location edit, errors and access', () => {
  it('saves an edit with PATCH and no code, and reactivates', async () => {
    as(['super_admin'])
    api.getLocation.mockResolvedValue({ data: loc({ isActive: false }) })
    api.updateLocation.mockResolvedValue({ data: loc({ name: 'PT Baru', updatedAt: 't3' }) })
    const user = userEvent.setup()
    renderAt('/locations/l1', <LocationDetail />, '/locations/:id')
    const name = await screen.findByLabelText(/^Nama( \*)?$/)
    await user.clear(name)
    await user.type(name, 'PT Baru')
    await user.click(screen.getByLabelText('Lokasi aktif'))
    await user.click(screen.getByRole('button', { name: 'Simpan perubahan' }))
    await waitFor(() => expect(api.updateLocation).toHaveBeenCalled())
    const body = api.updateLocation.mock.calls[0][1]
    expect(body).toMatchObject({ name: 'PT Baru', is_active: true })
    expect('code' in body).toBe(false)
    expect(await screen.findByText('Perubahan lokasi disimpan.')).toBeTruthy()
  })

  it('shows not-found and load errors on the detail', async () => {
    as(['supervisor'])
    api.getLocation.mockRejectedValue(Object.assign(new Error('x'), { status: 404 }))
    renderAt('/locations/l1', <LocationDetail />, '/locations/:id')
    expect(await screen.findByText('Lokasi tidak ditemukan')).toBeTruthy()
  })

  it('403 state on the detail route for Admin Distribusi, no fetch', async () => {
    as(['dist_admin'])
    renderAt('/locations/l1', <LocationDetail />, '/locations/:id')
    expect(await screen.findByText(/tidak memiliki akses ke data induk lokasi/)).toBeTruthy()
    expect(api.getLocation).not.toHaveBeenCalled()
  })

  it('rejects a reserved code prefix before calling the API', async () => {
    as(['supervisor'])
    const user = userEvent.setup()
    renderAt('/locations/new', <LocationDetail />)
    await user.type(screen.getByLabelText(/^Kode( \*)?$/), 'loc-m-1')
    await user.type(screen.getByLabelText(/^Nama( \*)?$/), 'X')
    await user.click(screen.getByRole('button', { name: 'Simpan lokasi' }))
    expect(await screen.findByText(/dicadangkan sistem/)).toBeTruthy()
    expect(api.createLocation).not.toHaveBeenCalled()
  })

  it('applies the region filter on Enter, not per keystroke', async () => {
    as(['supervisor'])
    const user = userEvent.setup()
    renderAt('/locations', <Locations />)
    await screen.findByText('PT Maju Jaya')
    api.listLocations.mockClear()
    await user.type(screen.getByLabelText(/^Wilayah/), 'Jawa Timur')
    expect(api.listLocations).not.toHaveBeenCalled()
    await user.keyboard('{Enter}')
    await waitFor(() => expect(api.listLocations).toHaveBeenCalledWith({ limit: 25, region: 'Jawa Timur', active: '1' }))
  })
})

describe('LocationPicker', () => {
  it('shows a load error inside the list', async () => {
    as(['planner'])
    api.listLocations.mockRejectedValue(new Error('Gagal'))
    const user = userEvent.setup()
    function H() { const [v, s] = useState(null); return <LocationPicker value={v} onChange={s} /> }
    renderAt('/x', <H />)
    await user.click(screen.getByRole('combobox'))
    expect(await screen.findByText(/Lokasi tidak dapat dimuat: Gagal/)).toBeTruthy()
  })

  function Harness({ requestId }) {
    const [value, setValue] = useState(null)
    return <LocationPicker label="Lokasi stop 1" requestId={requestId} value={value} onChange={setValue} />
  }

  it('searches active locations and picks one with the keyboard', async () => {
    as(['dist_admin'])
    const user = userEvent.setup()
    renderAt('/x', <Harness requestId="r1" />)
    const box = screen.getByRole('combobox', { name: 'Lokasi stop 1' })
    await user.click(box)
    await user.type(box, 'maju')
    await waitFor(() => expect(api.listLocations).toHaveBeenCalledWith({ q: 'maju', active: 1, limit: 10 }))
    await screen.findByRole('option', { name: /PT Maju Jaya/ })
    await user.keyboard('{ArrowDown}{Enter}')
    const picked = await screen.findByTestId('picked-location')
    expect(within(picked).getByText('PT Maju Jaya')).toBeTruthy()
    expect(screen.getByLabelText('Lokasi stop 1').tagName).toBe('BUTTON')
    await user.click(screen.getByRole('button', { name: /Ganti lokasi/ }))
    expect(screen.getByRole('combobox')).toBeTruthy()
  })

  it('lets Admin Distribusi add a location through the request route (no code field)', async () => {
    as(['dist_admin'])
    api.createRequestLocation.mockResolvedValue({ data: loc({ id: 'n1', name: 'Gudang Baru', code: 'AUTO-1' }) })
    const user = userEvent.setup()
    renderAt('/x', <Harness requestId="r1" />)
    await user.click(screen.getByRole('button', { name: 'Tambah lokasi' }))
    const dialog = await screen.findByRole('dialog')
    expect(within(dialog).queryByLabelText(/^Kode( \*)?$/)).toBeNull()
    await user.type(within(dialog).getByLabelText(/^Nama( \*)?$/), 'Gudang Baru')
    await user.type(within(dialog).getByLabelText(/^Alamat/), 'Jl. B')
    await user.type(within(dialog).getByLabelText(/^Kota/), 'Gresik')
    await user.type(within(dialog).getByLabelText(/^Wilayah/), 'Jatim')
    await user.click(within(dialog).getByRole('button', { name: 'Simpan lokasi' }))
    await waitFor(() => expect(api.createRequestLocation).toHaveBeenCalledWith('r1', expect.objectContaining({ name: 'Gudang Baru' })))
    expect(api.createLocation).not.toHaveBeenCalled()
    expect((await screen.findByTestId('picked-location')).textContent).toContain('Gudang Baru')
  })

  it('hides "Tambah lokasi" for Admin Distribusi without a request and for other roles', () => {
    as(['dist_admin'])
    renderAt('/x', <Harness />)
    expect(screen.queryByRole('button', { name: 'Tambah lokasi' })).toBeNull()
    cleanup()
    as(['planner'])
    renderAt('/x', <Harness requestId="r1" />)
    expect(screen.queryByRole('button', { name: 'Tambah lokasi' })).toBeNull()
  })

  it('announces an empty result', async () => {
    as(['planner'])
    api.listLocations.mockResolvedValue({ data: [], meta: {} })
    const user = userEvent.setup()
    renderAt('/x', <Harness />)
    await user.type(screen.getByRole('combobox'), 'zzz')
    expect(await screen.findByText(/Tidak ada lokasi aktif untuk "zzz"/)).toBeTruthy()
  })
})
