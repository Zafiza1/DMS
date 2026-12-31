// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, createEvent, fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { dateInPlanZone } from '../components/plan/planModel'

vi.mock('../api/client', () => ({ api: vi.fn(), getToken: () => 't' }))
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ can: () => true }) }))
const { api } = await import('../api/client')
const { default: PlanBuilder } = await import('./PlanBuilder')

const day = dateInPlanZone()
const point = (id, name, lng, region) => ({ id, role: 'delivery', locationName: name, lat: '-6.2', lng, master: { region } })
const request = {
  id: 'r1', code: 'DR-001', status: 'validated', priority: 'normal',
  items: [{ id: 'i1', description: 'Oksigen', qty: '10.000', uom: 'tabung', weightKg: '100.00', cargoClass: 'general' }],
  locations: [point('l1', 'Karawang Jaya', '107.3', 'Karawang'), point('l2', 'Bekasi Medika', '107.0', 'Bekasi')],
}
const vehicle = (id, plateNo) => ({ id, plateNo, type: 'box_truck', capacityWeightKg: '1000.00', eligibleCargo: ['general'], status: 'available', fuelType: 'Solar', kmPerLiter: '6.00' })
const trip = { kind: 'trip', from: `${day}T08:00:00+07:00`, to: `${day}T10:00:00+07:00`, planId: 'other' }
const sent = []

beforeEach(() => {
  sent.length = 0
  localStorage.setItem('dms.lang', 'id')
  api.mockImplementation(async (path, options = {}) => {
    if (path === '/plans/route-matrix') return { data: { source: 'estimate', km: null, minutes: null } }
    if (options.method && options.method !== 'GET') { sent.push([options.method, path, options.body]); return { data: options.body } }
    if (path.startsWith('/plans/pool')) return { data: [{ ...request, source: 'manual' }], meta: { shown: 1, total: 1 } }
    if (path === '/plans/cost-rates') return { data: { regions: [{ region: 'Bekasi', driver: 100000, helper: 50000 }], fuels: [{ type: 'solar', price: 6800 }] } }
    if (path === '/requests/r1') return { data: request }
    if (path.startsWith('/vehicles')) return { data: [vehicle('v1', 'B 1 FREE'), vehicle('v2', 'B 2 BUSY'), vehicle('v3', 'B 3 HOURS')] }
    if (path.startsWith('/locations')) return { data: [{ id: 'w1', code: 'GD', name: 'Gudang Utama', latitude: -6.2, longitude: 106.8 }, { id: 'w2', code: 'SIG-GDG-1', name: 'Gudang 1', company: 'PT Surya Inti Gas' }] }
    if (path.startsWith('/schedule-board')) {
      return { data: { rows: [{ resourceId: 'v1', entries: [] }, { resourceId: 'v2', entries: [trip] }, { resourceId: 'v3', entries: [{ ...trip, departAt: trip.from, returnAt: trip.to }] }] } }
    }
    return { data: [] }
  })
})
afterEach(cleanup)

function show() {
  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <MemoryRouter initialEntries={['/plans/new']}><Routes><Route path="/plans/new" element={<PlanBuilder />} /></Routes></MemoryRouter>
    </QueryClientProvider>,
  )
}

/** jsdom has no DataTransfer: one shared object stands in for it. */
function drag(from, to) {
  const store = {}
  const dataTransfer = { setData: (k, v) => { store[k] = v }, getData: (k) => store[k] || '', get types() { return Object.keys(store) } }
  const fire = (type, el) => { const e = createEvent[type](el); Object.defineProperty(e, 'dataTransfer', { value: dataTransfer }); fireEvent(el, e) }
  fire('dragStart', from)
  fire('dragOver', to)
  fire('drop', to)
}
const card = (plate) => screen.getAllByTestId('fleet-vehicle').find((el) => within(el).queryByText(plate))

describe('planning canvas', () => {
  it('takes the warehouse from the SO and warns about short stock', async () => {
    const usual = api.getMockImplementation()
    const so = { ...request, locations: [{ id: 'l0', role: 'pickup', locationId: 'w2', locationName: 'Gudang 1' }, ...request.locations] }
    api.mockImplementation(async (path, options) => {
      if (path === '/requests/r1') return { data: so }
      if (path === '/plans/stock/r1') return { data: { ok: true, status: 'short', lines: [{ requestItemId: 'i1', description: 'Oksigen', qty: 10, uom: 'tabung', status: 'short', available: 4, onHand: 4 }] } }
      return usual(path, options)
    })
    show()
    const order = await screen.findByTestId('pool-order')
    expect(await within(order).findByText('Stok kurang')).toBeTruthy()
    expect(within(order).getByText(/butuh 10, tersedia 4/)).toBeTruthy()
    await waitFor(() => expect(screen.getAllByTestId('fleet-vehicle')).toHaveLength(2))
    drag(order.firstChild, card('B 1 FREE'))
    await userEvent.click(await screen.findByRole('button', { name: 'Lanjut ke detail perjalanan' }))

    expect(screen.getByTestId('trip-warehouse').textContent).toContain('Gudang 1')
    expect(screen.queryByLabelText('Gudang')).toBeNull()
    await userEvent.click(screen.getByRole('button', { name: /^Turunkan DR-001/ }))
    expect(screen.queryByTestId('trip-warehouse')).toBeNull()
    expect(screen.getByLabelText('Gudang').value).toBe('')
  })

  it('groups the loading warehouses by company and lets the arrivals follow a chosen departure', async () => {
    show()
    const order = await screen.findByTestId('pool-order')
    await waitFor(() => expect(screen.getAllByTestId('fleet-vehicle')).toHaveLength(2))
    drag(order.firstChild, card('B 1 FREE'))
    await userEvent.click(await screen.findByRole('button', { name: 'Lanjut ke detail perjalanan' }))

    const warehouse = screen.getByLabelText('Gudang')
    expect([...warehouse.querySelectorAll('optgroup')].map((g) => g.label)).toEqual(['PT Surya Inti Gas', 'Gudang lain'])
    const arrive = screen.getByLabelText(/^Tiba, titik terakhir/)
    expect(arrive.value.slice(0, 10)).toBe(day)
    const before = arrive.value
    fireEvent.change(screen.getByLabelText(/^Berangkat/), { target: { value: `${day}T10:00` } })
    expect(Date.parse(`${arrive.value}Z`) - Date.parse(`${before}Z`)).toBe(2 * 3600_000)

    // A warehouse without coordinates: the route cannot be measured and the page says so.
    await userEvent.selectOptions(warehouse, 'w2')
    expect(screen.getByText(/Gudang ini belum punya koordinat/)).toBeTruthy()
  })

  it('lists only vehicles that are free that day, also those free outside their hours', async () => {
    show()
    await waitFor(() => expect(screen.getAllByTestId('fleet-vehicle')).toHaveLength(2))
    expect(card('B 2 BUSY')).toBeUndefined()
    expect(card('B 3 HOURS').textContent).toContain('08.00–10.00')
    await userEvent.selectOptions(screen.getByLabelText('Ketersediaan'), 'used')
    expect(screen.getAllByTestId('fleet-vehicle')).toHaveLength(1)
    expect(card('B 2 BUSY').textContent).toContain('Dipakai seharian')
  })

  it('loads a request dropped from the list, then shows route, fuel and allowance, and uses the better route', async () => {
    show()
    const order = await screen.findByTestId('pool-order')
    await waitFor(() => expect(screen.getAllByTestId('fleet-vehicle')).toHaveLength(2))
    drag(order.firstChild, card('B 1 FREE'))

    // Route and cost belong to the vehicle: they open with it.
    expect(screen.queryByRole('region', { name: 'Analitik keuangan' })).toBeNull()
    await waitFor(() => expect(card('B 1 FREE').textContent).toContain('10%'))
    await userEvent.click(within(card('B 1 FREE')).getByRole('button', { name: 'B 1 FREE' }))
    const route = await screen.findByRole('article', { name: /^Rute Perjalanan 1/ })
    expect(route.textContent).toContain('Gudang Utama → Karawang Jaya → Bekasi Medika → Gudang Utama')
    expect(card('B 1 FREE').textContent).toContain('10%')
    expect(screen.getByRole('region', { name: 'Analitik keuangan' }).textContent).toContain('Total belum lengkap')
    expect(screen.getByRole('row', { name: /^Bekasi 1 Rp 100\.000 Rp 50\.000/ })).toBeTruthy()
    expect(screen.getByRole('row', { name: /^Karawang 1 — —/ })).toBeTruthy()

    await userEvent.click(screen.getByRole('button', { name: 'Tutup' }))

    // Trip details are a screen of their own; the canvas is not on it.
    expect(screen.queryByRole('button', { name: 'Simpan draf' })).toBeNull()
    await userEvent.click(screen.getByRole('button', { name: 'Lanjut ke detail perjalanan' }))
    expect(screen.queryByRole('region', { name: 'Armada' })).toBeNull()
    expect(screen.getByRole('heading', { level: 1, name: 'Detail perjalanan' })).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: 'Simpan draf' }))
    await waitFor(() => expect(sent).toHaveLength(1))
    const [method, path, body] = sent[0]
    expect([method, path]).toEqual(['POST', '/plans'])
    expect(body.trips).toHaveLength(1)
    expect(body.trips[0]).toMatchObject({ vehicle_id: 'v1', trip_date: day })
    expect(body.trips[0].stops.map((s) => s.request_location_id)).toEqual([null, 'l1', 'l2', null])
    // Nobody typed a time: departure 08.00 WIB, arrivals and return follow the route.
    expect(body.trips[0].scheduled_depart_at).toBe(`${day}T01:00:00.000Z`)
    expect(body.trips[0].loading_at).toBe(`${day}T00:00:00.000Z`)
    expect(body.trips[0].planned_arrival_at).toBe(body.trips[0].stops[2].planned_arrival_at)
    expect(body.trips[0].planned_return_at > body.trips[0].planned_arrival_at).toBe(true)
  })

  it('lets the manager set rates; a row without amounts is not sent as zero', async () => {
    show()
    await userEvent.click(await screen.findByRole('button', { name: 'Atur tarif' }))
    await userEvent.click(screen.getByRole('button', { name: 'Tambah wilayah' }))
    await userEvent.type(screen.getByLabelText('Wilayah 2'), 'Bogor')
    await userEvent.click(screen.getByRole('button', { name: 'Simpan tarif' }))
    await waitFor(() => expect(sent).toHaveLength(1))
    expect(sent[0]).toEqual(['PUT', '/plans/cost-rates', { regions: [{ region: 'Bekasi', driver: 100000, helper: 50000 }], fuels: [{ type: 'solar', price: 6800 }] }])
  })
})
