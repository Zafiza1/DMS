// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { setLanguageForTests } from '../i18n'
import { permsOf } from '../test/roleDefaults'

const auth = { user: null, hasRole: () => false, can: () => false }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/client', () => ({ api: vi.fn(), getToken: () => 't' }))
const { api } = await import('../api/client')
const { default: ErpSync } = await import('./ErpSync')
const { default: ErpConnection } = await import('./ErpConnection')
const { default: ErpBanner } = await import('../components/ErpBanner')

setLanguageForTests('id')
const as = (role) => { const p = permsOf([role]); auth.user = { id: 'u1', roles: [role], permissions: p }; auth.can = (...x) => x.some((c) => p.includes(c)) }
const show = (el) => render(
  <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}><MemoryRouter>{el}</MemoryRouter></QueryClientProvider>,
)

const STATUS = { connected: true, erpDriver: 'mock', mock: true, lastRun: { id: 'r1', status: 'partial', finishedAt: '2026-12-19T02:00:00Z' }, banner: { code: 'ERP_SYNC_FAILED', message: 'Sinkronisasi ERP terakhir gagal atau hanya sebagian berhasil.' }, quarantined: 1, unidentifiedPayloads: 0, nextRunAt: '2026-12-19T03:00:00Z', deliveryUpdates: { enabled: true, pending: 2, refused: 1, refusedOrders: ['SO/9'], lastSentAt: null, error: 'ERP_AUTH_FAILED /delivery-updates: HTTP 403' } }
const RUNS = { data: [{ id: 'r1', trigger: 'manual', triggeredBy: 'Manager', queuedAt: '2026-12-19T01:59:00Z', startedAt: '2026-12-19T02:00:00Z', finishedAt: '2026-12-19T02:00:30Z', status: 'partial', read: 5, created: 3, updated: 0, skipped: 1, failed: 1, warnings: 0, errorCode: null, errorMessage: null }], meta: {} }
const RUN = { data: { ...RUNS.data[0], items: [{ docType: 'SO', docNo: 'SO-9', revision: 2, outcome: 'failed', reasonCode: 'UNMAPPED_DOC_TYPE', fieldNames: null, requestId: null }], itemsTruncated: false } }
const QUAR = { data: [{ id: 'q1', docType: 'SO', docNo: 'SO-7', reasonCode: 'PAYLOAD_INVALID', consecutiveFailures: 3, lastRevision: 1, quarantinedAt: '2026-12-19T01:00:00Z' }], meta: {} }

function route(path, opts) {
  if (path === '/integrations/erp/status') return Promise.resolve({ data: STATUS })
  if (path.startsWith('/integrations/erp/sync-runs/')) return Promise.resolve(RUN)
  if (path.startsWith('/integrations/erp/sync-runs')) return Promise.resolve(RUNS)
  if (path.startsWith('/integrations/erp/quarantine/') && opts?.method === 'POST') return Promise.resolve({ data: { id: 'q1', status: 'retry_scheduled' } })
  if (path.startsWith('/integrations/erp/quarantine')) return Promise.resolve(QUAR)
  if (path === '/integrations/erp/sync') return Promise.resolve({ data: { runId: 'r2', status: 'queued' } })
  if (path === '/integrations/erp/connection' && opts?.method === 'PUT') return Promise.resolve({ data: { ...CONN, baseUrl: opts.body.base_url } })
  if (path === '/integrations/erp/connection') return Promise.resolve({ data: CONN })
  if (path === '/integrations/erp/master-data') return Promise.resolve({ data: opts?.method === 'POST' ? { status: 'queued' } : MASTER })
  if (path === '/integrations/erp/status-key') return Promise.resolve(opts.method === 'POST' ? { data: { key: 'dms_rahasia123' } } : null)
  if (path === '/integrations/erp/connection/test') return Promise.resolve({ data: { ok: false, error: 'ERP_UNREACHABLE' } })
  return Promise.reject(new Error('unexpected ' + path))
}
const COUNTS = { created: 0, linked: 0, updated: 0, unchanged: 0, inactive: 0, failed: 0, error: null }
const MASTER = {
  status: 'partial', startedAt: '2026-12-29T01:00:00Z', finishedAt: '2026-12-29T01:01:00Z', newDepartments: ['Produksi'], employeePhones: 0,
  sections: { customers: { ...COUNTS, created: 7 }, employees: { ...COUNTS, error: 'ERP_AUTH_FAILED /organization/employees: HTTP 403' } },
}
const CONN = { system: 'SAP', baseUrl: 'https://erp.example.com/api', authType: 'api_key', hasSecret: true, secretChangedAt: '2026-12-01T00:00:00Z', isActive: true, intervalMinutes: 15 }

beforeEach(() => { api.mockReset(); api.mockImplementation(route) })
afterEach(cleanup)

describe('ERP sync screen (SCR-15)', () => {
  it('shows how the delivery steps reach the ERP', async () => {
    as('manager')
    show(<ErpSync />)
    expect(await screen.findByText(/2 menunggu/)).toBeTruthy()
    expect(screen.getByText(/delivery-updates: HTTP 403/)).toBeTruthy()
    expect(screen.getByText(/SO\/9/)).toBeTruthy()
  })

  it('shows status, mock badge, banner and the run log; Manager can sync now', async () => {
    as('manager')
    show(<ErpSync />)
    expect(await screen.findByText('Data contoh')).toBeTruthy()
    expect(screen.getByRole('alert').textContent).toMatch(/sebagian berhasil/)
    expect(await screen.findByText('5 dibaca · 3 dibuat · 1 dilewati · 1 gagal')).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: /Sinkronkan sekarang/ }))
    await waitFor(() => expect(api).toHaveBeenCalledWith('/integrations/erp/sync', { method: 'POST' }))
  })

  it('opens a run to list its documents with readable reasons', async () => {
    as('manager')
    show(<ErpSync />)
    await userEvent.click(await screen.findByRole('button', { expanded: false }))
    expect(await screen.findByText('Jenis dokumen ERP belum dipetakan ke jenis permintaan')).toBeTruthy()
  })

  it('hides Sync now for a Supervisor and retry for Admin Distribusi', async () => {
    as('supervisor')
    show(<ErpSync />)
    await screen.findByText('Data contoh')
    expect(screen.queryByRole('button', { name: /Sinkronkan sekarang/ })).toBeNull()
    cleanup()
    as('dist_admin')
    show(<ErpSync />)
    await userEvent.click(await screen.findByRole('button', { name: /Karantina/ }))
    expect(await screen.findByText('Data dari ERP tidak valid')).toBeTruthy()
    expect(screen.queryByRole('button', { name: /Coba lagi/ })).toBeNull()
  })

  it('lets a Manager retry a quarantined document', async () => {
    as('manager')
    show(<ErpSync />)
    await userEvent.click(await screen.findByRole('button', { name: /Karantina/ }))
    await userEvent.click(await screen.findByRole('button', { name: /Coba lagi/ }))
    await waitFor(() => expect(api).toHaveBeenCalledWith('/integrations/erp/quarantine/q1/retry', { method: 'POST' }))
  })
})

describe('ERP banner', () => {
  it('shows the server banner with the sample-data note', async () => {
    as('dist_admin')
    show(<ErpBanner />)
    expect((await screen.findByRole('alert')).textContent).toMatch(/sebagian berhasil.*\(data contoh\)/)
  })
})

describe('ERP connection screen (SCR-19)', () => {
  it('requires a new secret when the host changes and never sends an empty one', async () => {
    as('super_admin')
    show(<ErpConnection />)
    const url = await screen.findByLabelText(/Alamat dasar/)
    expect(screen.getByLabelText(/Kunci rahasia \(kosongkan/)).toBeTruthy()
    await userEvent.clear(url)
    await userEvent.type(url, 'https://erp2.example.com/api')
    expect(screen.getByLabelText(/Kunci rahasia baru \*/)).toHaveProperty('required', true)
    await userEvent.type(screen.getByLabelText(/Kunci rahasia baru/), 'rahasia-baru-123')
    await userEvent.click(screen.getByRole('button', { name: /Simpan koneksi/ }))
    await waitFor(() => expect(api).toHaveBeenCalledWith('/integrations/erp/connection', { method: 'PUT', body: { base_url: 'https://erp2.example.com/api', auth_type: 'api_key', is_active: true, interval_minutes: 15, secret: 'rahasia-baru-123' } }))
  })

  it('makes the key for the ERP and shows it once', async () => {
    as('super_admin')
    show(<ErpConnection />)
    await userEvent.click(await screen.findByRole('button', { name: 'Buat kunci' }))
    expect(await screen.findByText('dms_rahasia123')).toBeTruthy()
    expect(api).toHaveBeenCalledWith('/integrations/erp/status-key', { method: 'POST' })
  })

  it('asks before it replaces or revokes a key in use', async () => {
    as('super_admin')
    api.mockImplementation((path, opts) => (path === '/integrations/erp/connection' ? Promise.resolve({ data: { ...CONN, statusKey: { prefix: 'dms_abcd', issuedAt: '2026-12-28T01:00:00Z', lastUsedAt: null } } }) : route(path, opts)))
    const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false)
    show(<ErpConnection />)
    await userEvent.click(await screen.findByRole('button', { name: 'Ganti kunci' }))
    await userEvent.click(screen.getByRole('button', { name: 'Cabut kunci' }))
    expect(confirm).toHaveBeenCalledTimes(2)
    expect(api.mock.calls.some((c) => c[0] === '/integrations/erp/status-key')).toBe(false)
    confirm.mockReturnValue(true)
    await userEvent.click(screen.getByRole('button', { name: 'Cabut kunci' }))
    expect(api).toHaveBeenCalledWith('/integrations/erp/status-key', { method: 'DELETE' })
    confirm.mockRestore()
  })

  it('reports a failed connection test in plain language', async () => {
    as('super_admin')
    show(<ErpConnection />)
    await userEvent.click(await screen.findByRole('button', { name: /Uji koneksi/ }))
    expect(await screen.findByText('ERP tidak dapat dihubungi')).toBeTruthy()
  })

  it('takes all master data and shows how each list went', async () => {
    as('super_admin')
    show(<ErpConnection />)
    expect(await screen.findByText(/7 baru/)).toBeTruthy()
    expect(screen.getByText(/HTTP 403/)).toBeTruthy()
    expect(screen.getByText(/Produksi/)).toBeTruthy()
    expect(screen.getByText(/ERP tidak mengirim nomor HP/)).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: 'Tarik semua data induk' }))
    expect(api).toHaveBeenCalledWith('/integrations/erp/master-data', { method: 'POST' })
  })

  it('names the rights the ERP key lacks when the connection itself works', async () => {
    as('super_admin')
    api.mockImplementation((path, opts) => (path === '/integrations/erp/connection/test' ? Promise.resolve({ data: { ok: true, missingRights: ['sales_orders.read'] } }) : route(path, opts)))
    show(<ErpConnection />)
    await userEvent.click(await screen.findByRole('button', { name: /Uji koneksi/ }))
    expect((await screen.findByText(/API key belum punya hak/)).textContent).toContain('sales_orders.read')
    expect(screen.queryByText('Koneksi berhasil.')).toBeNull()
  })
})
