// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../api/client', () => ({ api: vi.fn(), getToken: () => 't' }))
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ can: () => true, user: { id: 'u1' } }) }))
const { api } = await import('../api/client')
const { default: WorkOrder } = await import('./WorkOrder')
const { default: Attendance } = await import('./Attendance')
const { default: Guide } = await import('./Guide')
const { default: TableColumns } = await import('../components/TableColumns')
const { GUIDE, guideFor } = await import('./guideContent')

const order = {
  id: 't1', spkNo: 'SPK-000001', tripCode: 'TRIP-00001', status: 'assigned', plan: { id: 'p1', code: 'DP-000001' }, tripDate: '2026-12-31', departAt: null, returnAt: null,
  vehicle: { plateNo: 'B 1 A', type: 'box_truck' }, crew: [], route: [], canChooseCrew: true, updatedAt: 'v1', stopList: [{ seq: 1, role: 'delivery', label: 'Toko' }], goods: [{ requestCode: 'DR-1', item: 'Oksigen', qty: 5, uom: 'tabung' }],
}
const person = (id, name, role, driverIssues = []) => ({ crewMemberId: id, name, role, present: true, driverIssues, helperIssues: [] })
const show = (path, route, element) => render(
  <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}><MemoryRouter initialEntries={[path]}><Routes><Route path={route} element={element} /></Routes></MemoryRouter></QueryClientProvider>,
)
beforeEach(() => { localStorage.clear(); localStorage.setItem('dms.lang', 'id'); api.mockReset() })
afterEach(cleanup)

describe('work order', () => {
  it('sends one driver and the helpers, and shows why somebody cannot drive', async () => {
    api.mockImplementation(async (path, options) => {
      if (path.endsWith('/crew-options')) return { data: [person('c1', 'Ali', 'driver'), person('c2', 'Budi', 'driver', ['SIM Budi kedaluwarsa']), person('c3', 'Cici', 'helper')] }
      return { data: { ...order, ...(options?.method === 'PUT' ? { crew: [{ crewMemberId: 'c1', name: 'Ali', role: 'driver' }], updatedAt: 'v2' } : {}) } }
    })
    show('/work-orders/t1', '/work-orders/:id', <WorkOrder />)
    expect((await screen.findByRole('radio', { name: /Budi/ })).disabled).toBe(true)
    expect(screen.getByText('SIM Budi kedaluwarsa')).toBeTruthy()
    const save = screen.getByRole('button', { name: 'Simpan kru' })
    expect(save.disabled).toBe(true)
    await userEvent.click(screen.getByRole('radio', { name: /Ali/ }))
    await userEvent.click(screen.getByRole('checkbox', { name: /Cici/ }))
    await userEvent.click(save)
    await waitFor(() => expect(api).toHaveBeenCalledWith('/work-orders/t1/crew', { method: 'PUT', body: { expected_updated_at: 'v1', crew: [{ crew_member_id: 'c1', role: 'driver' }, { crew_member_id: 'c3', role: 'helper' }] } }))
  })

  it('records who is present', async () => {
    const row = (present) => ({ data: [{ crewMemberId: 'c3', name: 'Cici', role: 'helper', hasLogin: false, present, source: present ? 'office' : null, at: null, by: null }], meta: { date: '2026-12-31' } })
    api.mockImplementation(async (path, options) => row(options?.method === 'PUT'))
    show('/attendance', '/attendance', <Attendance />)
    await userEvent.click(await screen.findByRole('button', { name: 'Tandai Cici hadir' }))
    expect(await screen.findByRole('button', { name: 'Tandai Cici tidak hadir' })).toBeTruthy()
    expect(api).toHaveBeenCalledWith('/attendance/c3', { method: 'PUT', body: { present: true } })
  })
})

describe('columns of a table', () => {
  it('hides a column, remembers it, and always keeps the first', async () => {
    const table = <TableColumns id="x"><table><thead><tr><th>Kode</th><th>Nama</th><th>Kota</th></tr></thead></table></TableColumns>
    show('/', '/', table)
    await userEvent.click(screen.getByRole('button', { name: 'Kolom' }))
    expect(screen.queryByRole('checkbox', { name: 'Kode' })).toBeNull()
    await userEvent.click(screen.getByRole('checkbox', { name: 'Kota' }))
    expect(screen.getByRole('table').parentElement.className).toContain('hide-col-3')
    cleanup()
    show('/', '/', table)
    expect(screen.getByRole('button', { name: 'Kolom (2/3)' })).toBeTruthy()
    expect(screen.getByRole('table').parentElement.className).toContain('hide-col-3')
  })
})

describe('guide book', () => {
  it('finds the section of a page and searches the text', async () => {
    expect([guideFor('/work-orders/t1'), guideFor('/requests/history'), guideFor('/requests/r1'), guideFor('/fleet/crew')]).toEqual(['spk', 'riwayat', 'semua-permintaan', 'kendaraan'])
    expect(new Set(GUIDE.map((s) => s.id)).size).toBe(GUIDE.length)
    show('/guide', '/guide', <Guide />)
    await userEvent.type(screen.getByRole('searchbox'), 'karantina')
    expect(screen.getAllByRole('heading', { level: 2 }).map((h) => h.textContent)).toEqual(['Integrasi ERP'])
  })
})
