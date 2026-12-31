// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { permsOf } from '../test/roleDefaults'

const auth = { user: null, hasRole: () => false, can: () => false }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/fleet', () => ({
  getVehicle: vi.fn(), getCrewMember: vi.fn(), listCrewLeaves: vi.fn(), revealCrewPii: vi.fn(), getScheduleBoard: vi.fn(),
  listReadinessWarnings: vi.fn(), clearReadinessWarning: vi.fn(), getTripReadiness: vi.fn(), checkInOnBehalf: vi.fn(), recordLoadingCheck: vi.fn(), getTripLoading: vi.fn(), recordTripLoading: vi.fn(), buyShortage: vi.fn(),
}))
const api = await import('../api/fleet')
const { default: FleetCrewDetail } = await import('./FleetCrewDetail')
const { default: FleetVehicleDetail } = await import('./FleetVehicleDetail')
const orders = vi.hoisted(() => ({ listWorkOrders: vi.fn() }))
vi.mock('../api/workOrders', () => orders)
const { hoursLabel } = await import('./scheduleHours')
const { default: ScheduleBoard } = await import('./ScheduleBoard')
const { default: Readiness } = await import('./Readiness')
const { default: ReadinessTrip } = await import('./ReadinessTrip')
const { crewBody } = await import('./FleetCrewForm')
const { addDays, clashByTrip, dayRange, entriesOnDay } = await import('./FleetModel')

const as = (roles) => { auth.user = { id: 1, roles, permissions: permsOf(roles) }; auth.hasRole = (...r) => r.some((x) => roles.includes(x)); auth.can = (...p) => p.some((x) => permsOf(roles).includes(x)) }
const renderAt = (path, element, route = path) => {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[path]}><Routes><Route path={route} element={element} /></Routes></MemoryRouter>
    </QueryClientProvider>,
  )
}
const crew = (over = {}) => ({
  id: 'c1', name: 'Budi Santoso', role: 'driver', isActive: true, hasLogin: false, licenseStatus: 'valid',
  licenseClass: 'B2', licenseExpiresOn: '2027-05-01', phone: '0812', idNumberMasked: '**** **** **** 1234', licenseNoMasked: '**** 5678', ...over,
})

beforeEach(() => {
  vi.clearAllMocks()
  api.listCrewLeaves.mockResolvedValue({ data: [] })
  orders.listWorkOrders.mockResolvedValue({ data: [] })
})
afterEach(cleanup)

describe('Crew detail SCR-13', () => {
  it('shows masked KTP/SIM and reveals one field on demand for a Supervisor', async () => {
    as(['supervisor'])
    api.getCrewMember.mockResolvedValue({ data: crew() })
    api.revealCrewPii.mockResolvedValue({ data: { id: 'c1', field: 'license_no', value: 'B 123456789' } })
    renderAt('/fleet/crew/c1', <FleetCrewDetail />, '/fleet/crew/:id')
    expect(await screen.findByText('**** **** **** 1234')).toBeTruthy()
    expect(screen.getByText('**** 5678')).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: 'Tampilkan nomor SIM' }))
    expect(await screen.findByText('B 123456789')).toBeTruthy()
    expect(api.revealCrewPii).toHaveBeenCalledWith('c1', 'license_no')
    expect(screen.getByText('**** **** **** 1234')).toBeTruthy() // the other field stays masked
    await userEvent.click(screen.getByRole('button', { name: 'Sembunyikan nomor SIM' }))
    expect(screen.queryByText('B 123456789')).toBeNull()
  })

  it('offers no reveal to a Manager', async () => {
    as(['manager'])
    api.getCrewMember.mockResolvedValue({ data: crew({ phone: undefined, idNumberMasked: undefined, licenseNoMasked: undefined }) })
    renderAt('/fleet/crew/c1', <FleetCrewDetail />, '/fleet/crew/:id')
    expect(await screen.findByText('Budi Santoso')).toBeTruthy()
    expect(screen.queryByRole('button', { name: /Tampilkan nomor/ })).toBeNull()
    expect(screen.getByText(/hanya tersedia untuk Supervisor dan Super Admin/)).toBeTruthy()
  })

  it('explains the hourly limit on a 429', async () => {
    as(['super_admin'])
    api.getCrewMember.mockResolvedValue({ data: crew() })
    api.revealCrewPii.mockRejectedValue(Object.assign(new Error('x'), { status: 429 }))
    renderAt('/fleet/crew/c1', <FleetCrewDetail />, '/fleet/crew/:id')
    await userEvent.click(await screen.findByRole('button', { name: 'Tampilkan nomor KTP' }))
    expect(await screen.findByText(/Batas penayangan per jam tercapai/)).toBeTruthy()
  })

  it('crewBody never sends empty PII and sends only changed phone', () => {
    const member = { phone: '0812', licenseClass: 'B2', licenseExpiresOn: '2027-05-01' }
    const form = { name: 'A', role: 'driver', phone: '0812', licenseNo: '', idNumber: '', licenseClass: 'B2', licenseExpiresOn: '2027-05-01', isActive: true }
    expect(crewBody(form, member)).toEqual({ name: 'A', role: 'driver', is_active: true })
    expect(crewBody({ ...form, phone: '0899', licenseNo: 'X1' }, member)).toMatchObject({ phone: '0899', license_no: 'X1' })
  })

  it('crewBody sends the field-app login only when chosen or changed', () => {
    const form = { name: 'A', role: 'driver', phone: '', licenseNo: 'S1', idNumber: '', licenseClass: 'B2', licenseExpiresOn: '', isActive: true }
    expect(crewBody(form, null)).not.toHaveProperty('user_id')
    expect(crewBody({ ...form, userId: 'u1' }, null)).toMatchObject({ user_id: 'u1' })
    const member = { userId: 'u1', licenseClass: 'B2', licenseExpiresOn: '' }
    expect(crewBody({ ...form, userId: 'u1' }, member)).not.toHaveProperty('user_id')
    expect(crewBody({ ...form, userId: 'u2' }, member)).toMatchObject({ user_id: 'u2' })
    expect(crewBody({ ...form, userId: '' }, member)).toMatchObject({ user_id: null })
  })
})

describe('Vehicle detail SCR-12', () => {
  it('groups identity, documents and capacity', async () => {
    as(['manager'])
    api.getVehicle.mockResolvedValue({ data: {
      id: 'v1', plateNo: 'L 1234 AB', type: 'Truk', ownership: 'own', status: 'available', capacityComplete: true, equipment: [], eligibleCargo: [],
      identity: { plateNo: 'L 1234 AB', brand: 'Hino', model: 'Dutro', year: 2020 },
      capacity: { weightKg: 8000, volumeM3: 20, deckAreaM2: 15, dims: {} },
      documents: [{ type: 'stnk', no: 'S1', expiresOn: '2026-12-20', status: 'expiring', daysLeft: 4, attachments: [] }],
      activeBlocks: [{ id: 'b1', type: 'downtime', startsAt: '2026-12-16T00:00:00Z', endsAt: null, reason: 'Rem' }],
      history: { trips: [], statusChanges: [] }, warningWindowDays: 30,
    } })
    renderAt('/fleet/vehicles/v1', <FleetVehicleDetail />, '/fleet/vehicles/:id')
    expect(await screen.findByRole('heading', { name: 'L 1234 AB' })).toBeTruthy()
    for (const t of ['Identitas', 'Dokumen', 'Kapasitas']) expect(screen.getByRole('heading', { name: t })).toBeTruthy()
    expect(screen.getByText('Segera berakhir')).toBeTruthy()
    expect(screen.getByText(/Kerusakan:/)).toBeTruthy()
    expect(screen.queryByRole('link', { name: 'Ubah' })).toBeNull()
  })
})

const entry = (over) => ({ kind: 'trip', tripId: 't1', tripCode: 'TRP-1', planId: 'p1', planCode: 'PLN-1', planStatus: 'approved', tentative: false, from: '2026-12-16T00:00:00+07:00', to: '2026-12-16T23:59:00+07:00', ...over })

describe('Schedule board SCR-14', () => {
  it('marks clashes red, amber warnings and tentative drafts, with text labels', async () => {
    as(['supervisor'])
    api.getScheduleBoard.mockResolvedValue({
      data: {
        from: '2026-12-16', to: '2026-12-16', view: 'day', resource: 'both',
        rows: [
          { resourceType: 'vehicle', resourceId: 'v1', label: 'L 1 AB', entries: [entry(), entry({ tripId: 't2', tripCode: 'TRP-2', tentative: true, planStatus: 'draft' }), { kind: 'block', blockType: 'maintenance', from: '2026-12-16T00:00:00+07:00', to: '2026-12-16T23:59:00+07:00' }] },
        ],
        clashes: [
          { resourceType: 'vehicle', resourceId: 'v1', severity: 'error', a: { tripId: 't1', tripCode: 'TRP-1', planId: 'p1' }, b: { tripId: 't3', tripCode: 'TRP-3', planId: 'p3' } },
          { resourceType: 'vehicle', resourceId: 'v1', severity: 'warning', a: { tripId: 't2', tripCode: 'TRP-2', planId: 'p2' }, b: { tripId: 't3', tripCode: 'TRP-3', planId: 'p3' } },
        ],
      },
      meta: { truncated: false, maxRows: 200 },
    })
    renderAt('/schedule?from=2026-12-16&days=1', <ScheduleBoard />, '/schedule')
    const board = await screen.findByTestId('schedule-board')
    const entries = within(board).getAllByTestId('board-entry')
    expect(entries[0].textContent).toContain('Bentrok')
    expect(entries[0].className).toContain('border-red-400')
    expect(entries[1].textContent).toContain('Draf')
    expect(entries[1].className).toContain('border-dashed')
    expect(entries[1].className).toContain('border-amber-400')
    expect(within(board).getByText('Perawatan')).toBeTruthy()
    expect(screen.getByTestId('clash-list').children).toHaveLength(2)
    expect(api.getScheduleBoard).toHaveBeenCalledWith(expect.objectContaining({ from: '2026-12-16', to: '2026-12-16', view: 'day' }))
  })

  it('hides crew without a schedule until asked and names their role', async () => {
    as(['supervisor'])
    api.getScheduleBoard.mockResolvedValue({ data: { rows: [
      { resourceType: 'crew', resourceId: 'c1', label: 'Bagus', crewRole: 'driver', entries: [entry()] },
      { resourceType: 'crew', resourceId: 'c2', label: 'Aan', crewRole: 'helper', entries: [] },
    ], clashes: [] }, meta: {} })
    renderAt('/schedule?from=2026-12-16&days=1', <ScheduleBoard />, '/schedule')
    expect(await screen.findByText('Sopir')).toBeTruthy()
    expect(screen.queryByText('Aan')).toBeNull()
    fireEvent.click(screen.getByRole('button', { name: 'Tampilkan 1 kru tanpa jadwal' }))
    expect(screen.getByText('Aan')).toBeTruthy()
  })

  it('splits the hours of a trip over several days', () => {
    const e = { departAt: '2027-01-01T01:00:00Z', returnAt: '2027-01-03T14:50:00Z' }
    expect(['2027-01-01', '2027-01-02', '2027-01-03'].map((d) => hoursLabel(e, d))).toEqual(['08.00 →', '→', '→ 21.50'])
    expect(hoursLabel({ ...e, returnAt: '2027-01-01T14:50:00Z' }, '2027-01-01')).toBe('08.00–21.50')
  })

  it('model helpers: range, clash severity and day overlap', () => {
    expect(dayRange('2026-12-30', '2027-01-02')).toEqual(['2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02'])
    expect(addDays('2026-12-16', 6)).toBe('2026-12-22')
    expect(clashByTrip([{ severity: 'warning', a: { tripId: 'x' }, b: { tripId: 'y' } }, { severity: 'error', a: { tripId: 'x' }, b: {} }])).toEqual({ x: 'error', y: 'warning' })
    expect(entriesOnDay({ entries: [entry({ from: '2026-12-15T20:00:00+07:00', to: '2026-12-16T04:00:00+07:00' })] }, '2026-12-16')).toHaveLength(1)
  })
})

describe('Readiness SCR-16', () => {
  const warning = (over = {}) => ({ id: 'w1', tripId: 't1', tripCode: 'TRP-1', tripDate: '2026-12-17', resourceType: 'vehicle', resourceName: 'L 1 AB', code: 'CHECKLIST_NONCRITICAL_FAILED', document: 'checklist', expiresOn: null, resolvedAt: null, ...over })

  it('lets the Supervisor clear a checklist warning with a note of at least 10 characters', async () => {
    as(['supervisor'])
    api.listReadinessWarnings.mockResolvedValue({ data: [warning()], meta: {} })
    api.clearReadinessWarning.mockResolvedValue({ data: { id: 'w1' } })
    renderAt('/readiness', <Readiness />)
    await userEvent.click(await screen.findByRole('button', { name: 'Tutup peringatan' }))
    const submit = screen.getByRole('form', { name: 'Tutup peringatan kesiapan' }).querySelector('button[type=submit]')
    expect(submit.disabled).toBe(true)
    await userEvent.type(screen.getByRole('textbox'), 'Lampu sudah diganti')
    await userEvent.click(submit)
    await waitFor(() => expect(api.clearReadinessWarning).toHaveBeenCalledWith('w1', 'Lampu sudah diganti'))
  })

  it('shows what each trip still misses before it can depart', async () => {
    as(['supervisor'])
    api.listReadinessWarnings.mockResolvedValue({ data: [], meta: {} })
    const order = (over) => ({ id: 't1', spkNo: 'SPK-000001', tripCode: 'TRIP-1', tripDate: '2027-01-01', departAt: '2027-01-01T01:00:00Z', vehicle: { plateNo: 'L 1 AB' }, plan: { id: 'p1' }, crew: [], blockers: ['CHECKLIST_INCOMPLETE', 'CREW_NOT_CHECKED_IN'], ...over })
    orders.listWorkOrders.mockResolvedValue({ data: [order(), order({ id: 't2', crew: [{ role: 'driver', name: 'Bagus' }], blockers: [] })] })
    renderAt('/readiness', <Readiness />)
    const [first, second] = await screen.findAllByTestId('departure-row')
    expect(within(first).getByText('Belum punya sopir')).toBeTruthy()
    expect(within(first).queryByText('Belum semua kru lapor hadir')).toBeNull()
    expect(within(first).getByRole('link', { name: 'Pilih sopir' }).getAttribute('href')).toBe('/work-orders/t1')
    expect(within(second).getByText('Siap berangkat')).toBeTruthy()
  })

  it('shows warnings read-only to a Manager and blocks other roles', async () => {
    as(['manager'])
    api.listReadinessWarnings.mockResolvedValue({ data: [warning()], meta: {} })
    renderAt('/readiness', <Readiness />)
    expect(await screen.findByText('Butir pemeriksaan tidak kritis gagal')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Tutup peringatan' })).toBeNull()
    cleanup()
    as(['driver']) // no readiness:view (APR-0018: the page follows the permission, not the role)
    renderAt('/readiness', <Readiness />)
    expect(await screen.findByText(/tidak memiliki akses/)).toBeTruthy()
    expect(api.listReadinessWarnings).toHaveBeenCalledTimes(1)
  })

  it('records the loading check for the Supervisor from the trip view', async () => {
    as(['supervisor'])
    api.getTripReadiness.mockResolvedValue({ data: {
      tripId: 't1', tripCode: 'TRP-1', startable: false, reasons: ['LOADING_CHECK_MISSING'], warnings: [], checklist: null,
      checkIns: [{ crewMemberId: 'c1', name: 'Budi', role: 'driver', checkedIn: false }], loadingCheckRequired: true, loadingCheck: null, blocks: [],
    } })
    api.recordLoadingCheck.mockResolvedValue({ data: {} })
    renderAt('/readiness/trips/t1?plan=p1', <ReadinessTrip />, '/readiness/trips/:tripId')
    expect(await screen.findByText('Belum siap')).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Catat kehadiran' })).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: 'Simpan pengecekan' }))
    await waitFor(() => expect(api.recordLoadingCheck).toHaveBeenCalledWith('p1', { trip_id: 't1', result: 'ok', note: null }))
  })

  it('hides the loading check form from a Manager', async () => {
    as(['manager'])
    api.getTripReadiness.mockResolvedValue({ data: { tripId: 't1', tripCode: 'TRP-1', startable: true, reasons: [], warnings: [], checklist: null, checkIns: [], loadingCheckRequired: true, loadingCheck: null, blocks: [] } })
    renderAt('/readiness/trips/t1?plan=p1', <ReadinessTrip />, '/readiness/trips/:tripId')
    expect(await screen.findByText('Menunggu pengecekan oleh Supervisor.')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Simpan pengecekan' })).toBeNull()
  })
})
