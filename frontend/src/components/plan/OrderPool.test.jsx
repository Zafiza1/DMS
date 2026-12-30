// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { formatDateTime } from '../../format'

vi.mock('../../api/plans', () => ({ fetchPool: vi.fn(), fetchRequestStock: vi.fn(async () => ({ data: { ok: true, status: null, lines: [] } })) }))
vi.mock('../../api/requests', () => ({ listRequestTypes: vi.fn(), listDepartments: vi.fn() }))
const plans = await import('../../api/plans')
const requests = await import('../../api/requests')
const { default: OrderPool } = await import('./OrderPool')

const order = (items) => ({ id: 'r1', code: 'DR-020', priority: 'urgent', source: 'erp', urgentReason: null, items })
const cyl = (qty, over = {}) => ({ id: 'i1', description: 'oksigen', qty, uom: 'tabung', remainingQty: qty, cargoClass: 'pressurized_gas', isCylinder: true, weightKg: 10, ...over })
const trips = [{ key: 'TR-1', label: 'TR-1' }, { key: 'TR-2', label: 'TR-2' }]

function show(rows, props = {}) {
  plans.fetchPool.mockResolvedValue({ data: rows, meta: { shown: rows.length, total: 87, limit: 50 } })
  const onMove = vi.fn().mockResolvedValue(undefined)
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={['/plans/1/edit']}>
        <OrderPool trips={trips} canMove onMove={onMove} onAdd={vi.fn()} {...props} />
      </MemoryRouter>
    </QueryClientProvider>,
  )
  return { onMove }
}

beforeEach(() => {
  vi.clearAllMocks()
  requests.listRequestTypes.mockResolvedValue({ data: [] })
  requests.listDepartments.mockResolvedValue([])
})
afterEach(cleanup)

describe('OrderPool', () => {
  it('shows the shown/total count', async () => {
    show([order([cyl(10)])])
    expect(await screen.findByText('Menampilkan 1 dari 87 pesanan')).toBeTruthy()
  })

  it('shows on the card that the ERP already received the goods', async () => {
    show([{ ...order([cyl(10)]), erpNotice: 'ERP_PO_RECEIVED' }, { ...order([cyl(5)]), id: 'r2', code: 'DR-021', erpNotice: null }])
    expect(await screen.findAllByText('Barang PO sudah diterima gudang')).toHaveLength(1)
  })

  it('shows how far the ERP warehouses are, and nothing when that is unknown', async () => {
    const at = '2026-12-28T02:00:00Z'
    show([
      { ...order([cyl(10)]), erpPickups: [{ warehouse: 'GUDANG 1', status: 'PREPARED', preparedAt: at, handedOverAt: null }, { warehouse: 'GUDANG 3', status: 'READY', preparedAt: at, readyAt: '2026-12-28T03:15:00Z', handedOverAt: null }, { warehouse: 'GUDANG 5', status: 'HANDED_OVER', preparedAt: at, handedOverAt: at }] },
      { ...order([cyl(5)]), id: 'r2', code: 'DR-021', erpPickups: [] },
      { ...order([cyl(5)]), id: 'r3', code: 'DR-022', erpPickups: null },
    ])
    expect(await screen.findByText('Sudah disiapkan')).toBeTruthy()
    expect(screen.getByText('Siap diambil').closest('li').textContent).toContain(formatDateTime('2026-12-28T03:15:00Z'))
    expect(screen.getByText('Sudah diserahkan')).toBeTruthy()
    expect(screen.getByText(/GUDANG 5/)).toBeTruthy()
    expect(screen.getAllByText('Gudang: belum disiapkan')).toHaveLength(1)
  })

  it('tells ERP and manual orders apart', async () => {
    show([order([cyl(10)]), { ...order([cyl(5)]), id: 'r2', code: 'DR-021', source: 'manual' }])
    expect(await screen.findAllByText('ERP', { selector: 'span' })).toHaveLength(1)
    expect(screen.getAllByText('Manual', { selector: 'span' })).toHaveLength(1)
  })

  it('moves N cylinders with the keyboard-reachable form', async () => {
    const user = userEvent.setup()
    const { onMove } = show([order([cyl(10)])])
    await user.click(await screen.findByRole('button', { name: /DR-020/ }))
    expect(screen.getAllByRole('checkbox', { name: /^t\d+$/ })).toHaveLength(10)
    await user.type(screen.getByLabelText('Jumlah tabung'), '3')
    await user.selectOptions(screen.getByLabelText('Ke perjalanan'), 'TR-2')
    await user.click(screen.getByRole('button', { name: 'Pindahkan' }))
    await waitFor(() => expect(onMove).toHaveBeenCalled())
    expect(onMove.mock.calls[0][0]).toEqual([{ request_item_id: 'i1', to_trip_key: 'TR-2', qty: 3 }])
  })

  it('moves the selected cards', async () => {
    const user = userEvent.setup()
    const { onMove } = show([order([cyl(10)])])
    await user.click(await screen.findByRole('button', { name: /DR-020/ }))
    await user.click(screen.getByLabelText('t1'))
    await user.click(screen.getByLabelText('t2'))
    await user.selectOptions(screen.getByLabelText('Ke perjalanan'), 'TR-1')
    await user.click(screen.getByRole('button', { name: 'Pindahkan terpilih (2)' }))
    await waitFor(() => expect(onMove).toHaveBeenCalled())
    expect(onMove.mock.calls[0][0][0].qty).toBe(2)
  })

  it('renders no cards above 50 units and keeps the form', async () => {
    const user = userEvent.setup()
    show([order([cyl(60)])])
    await user.click(await screen.findByRole('button', { name: /DR-020/ }))
    expect(screen.queryAllByRole('checkbox', { name: /^t\d+$/ })).toHaveLength(0)
    expect(screen.getByText(/tanpa kartu/)).toBeTruthy()
    expect(screen.getByLabelText('Jumlah tabung')).toBeTruthy()
  })

  it('refuses more than the remaining quantity without calling the API', async () => {
    const user = userEvent.setup()
    const { onMove } = show([order([cyl(10, { remainingQty: 2 })])])
    await user.click(await screen.findByRole('button', { name: /DR-020/ }))
    await user.type(screen.getByLabelText('Jumlah tabung'), '5')
    await user.selectOptions(screen.getByLabelText('Ke perjalanan'), 'TR-1')
    await user.click(screen.getByRole('button', { name: 'Pindahkan' }))
    expect((await screen.findByRole('alert')).textContent).toBe('Sisa hanya 2 tabung')
    expect(onMove).not.toHaveBeenCalled()
  })

  it('shows the API refusal sentence inline', async () => {
    const user = userEvent.setup()
    const { onMove } = show([order([cyl(10)])])
    onMove.mockRejectedValue(Object.assign(new Error('x'), { status: 422, body: { error: { details: [{ message: 'Hanya 4 dari 7 tabung yang muat di TR-1' }] } } }))
    await user.click(await screen.findByRole('button', { name: /DR-020/ }))
    await user.type(screen.getByLabelText('Jumlah tabung'), '7')
    await user.selectOptions(screen.getByLabelText('Ke perjalanan'), 'TR-1')
    await user.click(screen.getByRole('button', { name: 'Pindahkan' }))
    expect((await screen.findByRole('alert')).textContent).toBe('Hanya 4 dari 7 tabung yang muat di TR-1')
  })

  it('disables moves with a reason when the draft is unsaved', async () => {
    const user = userEvent.setup()
    show([order([cyl(10)])], { canMove: false, blockedReason: 'Simpan draft dulu.' })
    await user.click(await screen.findByRole('button', { name: /DR-020/ }))
    expect(screen.getByRole('button', { name: 'Pindahkan' }).disabled).toBe(true)
    expect(screen.getByText('Simpan draft dulu.')).toBeTruthy()
  })
})
