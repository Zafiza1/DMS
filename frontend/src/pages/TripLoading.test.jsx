// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '../api/fleet'
import TripLoading from './TripLoading'

let codes = []
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ can: (...c) => c.some((x) => codes.includes(x)) }) }))
vi.mock('../api/fleet', () => ({ getTripLoading: vi.fn(), recordTripLoading: vi.fn(), buyShortage: vi.fn(), getErpStock: vi.fn() }))
vi.mock('../api/locations', () => ({ listLocations: vi.fn(async () => ({ data: [{ id: 's1', name: 'Pemasok A' }] })) }))

const line = (over) => ({ requestItemId: 'i1', requestId: 'r1', requestCode: 'DR-1', description: 'Tabung argon', uom: 'tabung', plannedQty: 25, availableQty: null, loadedQty: null, status: 'unchecked', purchase: null, warehouseId: 'w1', warehouses: [{ id: 'w1', name: 'Gudang 1' }], ...over })
const show = (lines, over = {}) => {
  api.getTripLoading.mockResolvedValue({ data: { tripId: 't1', planStatus: 'active', departed: false, warehouse: 'Gudang 2', lines, ...over } })
  render(<QueryClientProvider client={new QueryClient()}><MemoryRouter><TripLoading tripId="t1" /></MemoryRouter></QueryClientProvider>)
}

describe('TripLoading', () => {
  beforeEach(() => { codes = ['trip:loading', 'request:enter'] })
  afterEach(() => { cleanup(); vi.clearAllMocks() })

  it('saves only what was typed', async () => {
    api.recordTripLoading.mockResolvedValue({ data: {} })
    show([line()])
    await userEvent.type(await screen.findByLabelText('Tersedia Tabung argon'), '25')
    await userEvent.click(screen.getByRole('button', { name: 'Simpan jumlah' }))
    await waitFor(() => expect(api.recordTripLoading).toHaveBeenCalledWith('t1', [{ request_item_id: 'i1', available_qty: 25 }]))
  })

  it('shows the ERP stock and copies it only on request', async () => {
    api.getErpStock.mockResolvedValue({ data: { ok: true, lines: [
      { requestItemId: 'i1', reason: null, warehouses: [{ warehouseId: 'w1', reason: null, onHand: 65, reserved: 1, available: 64, uom: 'PCS', sameUnit: true }] },
      { requestItemId: 'i2', reason: null, warehouses: [{ warehouseId: 'w1', reason: null, onHand: 3, reserved: 2, available: 1, uom: 'PCS', sameUnit: false }] },
    ] } })
    show([line({ uom: 'PCS' }), line({ requestItemId: 'i2', description: 'Regulator', uom: 'BOX' })])
    await userEvent.click(await screen.findByRole('button', { name: 'Ambil stok ERP' }))
    expect(await screen.findByText(/Satuan berbeda dengan permintaan \(BOX\)/)).toBeTruthy()
    expect(screen.getByLabelText('Tersedia Tabung argon').value).toBe('')
    await userEvent.click(screen.getByRole('button', { name: 'Pakai' }))
    expect(screen.getByLabelText('Tersedia Tabung argon').value).toBe('64')
  })

  it('copies the ERP stock converted to the unit of the request', async () => {
    const box = (over) => ({ warehouseId: 'w1', reason: null, onHand: 64, reserved: 0, available: 64, uom: 'PCS', sameUnit: false, unitsFailed: false, converted: null, ...over })
    api.getErpStock.mockResolvedValue({ data: { ok: true, lines: [
      { requestItemId: 'i1', reason: null, warehouses: [box({ converted: { available: 5.333, factor: 1 / 12 } })] },
      { requestItemId: 'i2', reason: null, warehouses: [box({ unitsFailed: true })] },
    ] } })
    show([line({ uom: 'BOX' }), line({ requestItemId: 'i2', description: 'Regulator', uom: 'BOX' })])
    await userEvent.click(await screen.findByRole('button', { name: 'Ambil stok ERP' }))
    expect(await screen.findByText(/= 5,333 BOX \(1 BOX = 12 PCS\)/)).toBeTruthy()
    expect(screen.getByText(/konversinya tidak bisa dibaca dari ERP/)).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: 'Pakai' }))
    expect(screen.getByLabelText('Tersedia Tabung argon').value).toBe('5.333')
  })

  it('takes the goods from the warehouse whose ERP stock is used', async () => {
    const warehouses = [{ id: 'w1', name: 'Gudang 1' }, { id: 'w3', name: 'Gudang 3' }]
    api.recordTripLoading.mockResolvedValue({ data: {} })
    api.getErpStock.mockResolvedValue({ data: { ok: true, lines: [{ requestItemId: 'i1', reason: null, warehouses: [
      { warehouseId: 'w1', reason: 'NOT_IN_ERP' },
      { warehouseId: 'w3', reason: null, onHand: 40, reserved: 0, available: 40, uom: 'tabung', sameUnit: true },
    ] }] } })
    show([line({ warehouses })])
    const choice = await screen.findByLabelText('Gudang Tabung argon')
    expect(choice.value).toBe('w1')
    await userEvent.click(screen.getByRole('button', { name: 'Ambil stok ERP' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Pakai' }))
    expect(choice.value).toBe('w3')
    await userEvent.click(screen.getByRole('button', { name: 'Simpan jumlah' }))
    await waitFor(() => expect(api.recordTripLoading).toHaveBeenCalledWith('t1', [{ request_item_id: 'i1', location_id: 'w3', available_qty: 40 }]))
  })

  it('empties the figures when another warehouse is chosen', async () => {
    show([line({ availableQty: 25, loadedQty: 25, status: 'loaded', warehouses: [{ id: 'w1', name: 'Gudang 1' }, { id: 'w3', name: 'Gudang 3' }] })])
    await userEvent.selectOptions(await screen.findByLabelText('Gudang Tabung argon'), 'w3')
    expect(screen.getByLabelText('Tersedia Tabung argon').value).toBe('')
    expect(screen.getByLabelText('Dimuat Tabung argon').value).toBe('')
  })

  it('says why the ERP stock is missing', async () => {
    api.getErpStock.mockResolvedValue({ data: { ok: false, error: 'ERP_UNREACHABLE' } })
    show([line()])
    await userEvent.click(await screen.findByRole('button', { name: 'Ambil stok ERP' }))
    expect(await screen.findByText('ERP tidak dapat dihubungi')).toBeTruthy()
  })

  it('buys a shortage from a supplier', async () => {
    api.buyShortage.mockResolvedValue({ data: {} })
    show([line({ availableQty: 18, status: 'short' })])
    expect(await screen.findByText('Kurang 7')).toBeTruthy()
    await screen.findByRole('option', { name: 'Pemasok A' })
    await userEvent.selectOptions(screen.getByLabelText('Pemasok'), 's1')
    await userEvent.click(screen.getByRole('button', { name: 'Buat permintaan pembelian' }))
    await waitFor(() => expect(api.buyShortage).toHaveBeenCalledWith('t1', { supplier_location_id: 's1', request_item_ids: ['i1'] }))
  })

  it('keeps loading closed until approval and is read-only without the permission', async () => {
    show([line({ availableQty: 25, status: 'available' })], { planStatus: 'draft' })
    expect(await screen.findByText(/setelah rencana disetujui/)).toBeTruthy()
    expect(screen.queryByLabelText('Dimuat Tabung argon')).toBeNull()
    cleanup()
    codes = []
    show([line({ availableQty: 18, status: 'short' })])
    expect(await screen.findByText('Kurang 7')).toBeTruthy()
    expect(screen.getAllByRole('button').map((b) => b.textContent)).toEqual(['Kolom'])
  })
})
