// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { api } from '../api/client'
import ErpWarehouses, { ErpCustomers } from './ErpWarehouses'

vi.mock('../api/client', () => ({ api: vi.fn(), getToken: () => 't' }))
const w = (name, status, location = null) => ({ code: name, name, isActive: true, status, location })
const show = () => render(<QueryClientProvider client={new QueryClient()}><MemoryRouter><ErpWarehouses /></MemoryRouter></QueryClientProvider>)

describe('ErpWarehouses', () => {
  afterEach(() => { cleanup(); vi.clearAllMocks() })

  it('asks the ERP only on request and links the chosen warehouses', async () => {
    api.mockResolvedValueOnce({ data: { ok: true, warehouses: [w('GUDANG 1', 'match', { id: 'l1', code: 'GDG-1', name: 'Gudang 1' }), w('ETALASE', 'new')] } })
    show()
    expect(api).not.toHaveBeenCalled()
    await userEvent.click(screen.getByRole('button', { name: 'Ambil daftar gudang' }))
    await userEvent.click(await screen.findByLabelText('GUDANG 1'))
    api.mockResolvedValueOnce({ data: { ok: true, warehouses: [w('GUDANG 1', 'linked', { id: 'l1', code: 'GDG-1', name: 'Gudang 1' }), w('ETALASE', 'new')] } })
    await userEvent.click(screen.getByRole('button', { name: 'Hubungkan yang dipilih' }))
    await waitFor(() => expect(api).toHaveBeenLastCalledWith('/integrations/erp/warehouses', { method: 'POST', body: { codes: ['GUDANG 1'] } }))
    expect(await screen.findByText('Terhubung')).toBeTruthy()
  })

  it('links customers with their address shown', async () => {
    const row = { ...w('PT A', 'new'), address: 'Jl. Contoh 1' }
    api.mockResolvedValue({ data: { ok: true, customers: [row] } })
    render(<QueryClientProvider client={new QueryClient()}><MemoryRouter><ErpCustomers /></MemoryRouter></QueryClientProvider>)
    await userEvent.click(screen.getByRole('button', { name: 'Ambil daftar pelanggan' }))
    expect(await screen.findByText('Jl. Contoh 1')).toBeTruthy()
    await userEvent.click(screen.getByLabelText('PT A'))
    await userEvent.click(screen.getByRole('button', { name: 'Hubungkan yang dipilih' }))
    await waitFor(() => expect(api).toHaveBeenLastCalledWith('/integrations/erp/customers', { method: 'POST', body: { codes: ['PT A'] } }))
  })

  it('explains an ERP failure', async () => {
    api.mockResolvedValueOnce({ data: { ok: false, error: 'ERP_AUTH_FAILED' } })
    show()
    await userEvent.click(screen.getByRole('button', { name: 'Ambil daftar gudang' }))
    expect(await screen.findByText('Autentikasi ke ERP gagal')).toBeTruthy()
  })
})
