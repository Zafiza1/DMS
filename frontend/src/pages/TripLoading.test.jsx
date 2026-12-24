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
vi.mock('../api/fleet', () => ({ getTripLoading: vi.fn(), recordTripLoading: vi.fn(), buyShortage: vi.fn() }))
vi.mock('../api/locations', () => ({ listLocations: vi.fn(async () => ({ data: [{ id: 's1', name: 'Pemasok A' }] })) }))

const line = (over) => ({ requestItemId: 'i1', requestId: 'r1', requestCode: 'DR-1', description: 'Tabung argon', uom: 'tabung', plannedQty: 25, availableQty: null, loadedQty: null, status: 'unchecked', purchase: null, ...over })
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

  it('buys a shortage from a supplier', async () => {
    api.buyShortage.mockResolvedValue({ data: {} })
    show([line({ availableQty: 18, status: 'short' })])
    expect(await screen.findByText('Kurang 7')).toBeTruthy()
    await screen.findByRole('option', { name: 'Pemasok A' })
    await userEvent.selectOptions(screen.getByLabelText('Supplier'), 's1')
    await userEvent.click(screen.getByRole('button', { name: 'Buat request pembelian' }))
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
    expect(screen.queryByRole('button')).toBeNull()
  })
})
