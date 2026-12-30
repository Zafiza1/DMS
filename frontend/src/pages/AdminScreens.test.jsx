// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes, useLocation } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { permsOf } from '../test/roleDefaults'

const auth = { user: null, hasRole: () => false, can: () => false }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/admin', async (orig) => {
  const real = await orig()
  return {
    ...real,
    listUsers: vi.fn(), getUser: vi.fn(), createUser: vi.fn(), updateUser: vi.fn(), changeRoles: vi.fn(),
    listRoleChanges: vi.fn(), confirmChange: vi.fn(), rejectChange: vi.fn(), cancelChange: vi.fn(), listRoles: vi.fn(), setPermissions: vi.fn(),
  }
})
vi.mock('../api/client', async (orig) => ({ ...(await orig()), api: vi.fn() }))
const client = await import('../api/client')
const api = await import('../api/admin')
const { default: AdminUsers } = await import('./AdminUsers')
const { default: AdminUserDetail } = await import('./AdminUserDetail')
const { default: AdminRoleRequests } = await import('./AdminRoleRequests')

const as = (id, roles) => { auth.user = { id, roles, permissions: permsOf(roles) }; auth.hasRole = (r) => roles.includes(r); auth.can = (...p) => p.some((x) => permsOf(roles).includes(x)) }
const renderAt = (path, element, route = path) => {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[path]}><Routes><Route path={route} element={element} /></Routes></MemoryRouter>
    </QueryClientProvider>,
  )
}
const Where = () => { const l = useLocation(); return <p>{l.pathname + l.search}</p> }
const change = (over = {}) => ({
  id: 'c1', status: 'pending', isExpired: false, changeType: 'roles', addRoles: ['manager'], removeRoles: [],
  requestedBy: 1, requestedByName: 'Ani', targetUserId: 2, targetName: 'Doni', reason: 'Promosi', createdAt: '2026-01-01T00:00:00Z', expiresAt: '2026-01-02T00:00:00Z', ...over,
})
const stub = (u) => ({ id: 2, name: 'Doni', email: 'doni@x.id', phone: null, isActive: true, roles: ['supervisor'], linkedCrewMemberId: null, updatedAt: 't', ...u })

beforeEach(() => {
  vi.clearAllMocks()
  api.listUsers.mockResolvedValue({ data: [], meta: {} })
  api.listRoleChanges.mockResolvedValue({ data: [], meta: {} })
  client.api.mockResolvedValue({ data: [] })
})
afterEach(cleanup)

describe('AdminUsers', () => {
  it('names the created user in the success banner (unwraps the {data} envelope)', async () => {
    as(1, ['super_admin'])
    api.listRoles.mockResolvedValue({ data: [{ code: 'dist_admin', channel: 'web', retired: false, permissions: ['request:view', 'request:enter'] }, { code: 'supervisor', channel: 'web', retired: false, permissions: ['plan:build'] }] })
    api.createUser.mockResolvedValue({ data: { id: 9, name: 'Budi' } })
    const user = userEvent.setup()
    renderAt('/admin/users', <AdminUsers />)
    await user.click(await screen.findByRole('button', { name: '+ Tambah pengguna' }))
    expect(screen.queryByLabelText(/^Email/)).toBeNull()
    await user.type(screen.getAllByLabelText(/^Nama/)[0], 'Budi')
    await user.type(screen.getByLabelText(/^Nama pengguna/), 'Budi.A')
    await user.type(screen.getByLabelText(/^Kata sandi awal/), 'a-long-password-1')
    await user.selectOptions((await screen.findAllByLabelText(/^Peran/)).at(-1), 'dist_admin') // the last one is in the dialog (the first is the list filter)
    // Role defaults are pre-ticked; the admin adds plan:build (an Admin acting as planner) and drops request:enter.
    await user.click(await screen.findByLabelText(/Susun, ubah dan ajukan rencana/))
    await user.click(screen.getByLabelText(/Buat dan ubah permintaan/))
    await user.click(screen.getByRole('button', { name: 'Buat pengguna' }))
    expect(await screen.findByText(/Pengguna Budi dibuat/)).toBeTruthy()
    expect(screen.queryByText(/undefined/)).toBeNull()
    expect(api.createUser).toHaveBeenCalledWith({ name: 'Budi', username: 'budi.a', password: 'a-long-password-1', role: 'dist_admin', permissions: ['request:view', 'plan:build'] })
  })

  const fillDriver = async (user, crew) => {
    as(1, ['super_admin'])
    api.listRoles.mockResolvedValue({ data: [{ code: 'driver', channel: 'field', retired: false, permissions: [] }, { code: 'supervisor', channel: 'web', retired: false, permissions: [] }] })
    client.api.mockResolvedValue({ data: [{ id: 'e1', employeeNo: 'K-07', name: 'Edi Santoso', position: 'Sopir', phone: '0812', crew }] })
    render(
      <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
        <MemoryRouter initialEntries={['/admin/users']}><Routes>
          <Route path="/admin/users" element={<AdminUsers />} />
          <Route path="/fleet/crew/new" element={<Where />} />
        </Routes></MemoryRouter>
      </QueryClientProvider>,
    )
    await user.click(await screen.findByRole('button', { name: '+ Tambah pengguna' }))
    await user.type(screen.getByLabelText(/^Nama pengguna/), 'edi1')
    await user.type(screen.getByLabelText(/^Kata sandi awal/), 'a-long-password-1')
    await user.type(screen.getByRole('combobox', { name: /^Nama karyawan/ }), 'edi')
  }

  it('takes the name, phone and field role from the picked employee', async () => {
    api.createUser.mockResolvedValue({ data: { id: 9, name: 'Edi Santoso', roles: ['driver'], linkedCrewMemberId: 'c1' } })
    const user = userEvent.setup()
    await fillDriver(user, { id: 'c1', role: 'driver', isActive: true })
    await user.click(await screen.findByRole('option', { name: /Edi Santoso/ }))
    await user.click(screen.getByRole('button', { name: 'Buat pengguna' }))
    expect(await screen.findByText(/Akun terhubung ke data kru/)).toBeTruthy()
    expect(api.createUser.mock.calls[0][0]).toMatchObject({ employee_id: 'e1', phone: '0812', role: 'driver' })
    expect(api.createUser.mock.calls[0][0]).not.toHaveProperty('name')
  })

  it('refuses a typed name for a driver and opens the crew form when the licence is missing', async () => {
    api.createUser.mockResolvedValue({ data: { id: 9, name: 'Edi Santoso', roles: ['driver'], linkedCrewMemberId: null } })
    const user = userEvent.setup()
    await fillDriver(user, null)
    await user.selectOptions((await screen.findAllByLabelText(/^Peran/)).at(-1), 'driver')
    const save = screen.getByRole('button', { name: 'Buat pengguna' })
    expect(save.disabled).toBe(true)
    await user.click(screen.getByRole('combobox', { name: /^Nama karyawan/ }))
    await user.click(await screen.findByRole('option', { name: /Edi Santoso/ }))
    await user.click(save)
    expect(await screen.findByText('/fleet/crew/new?employee=e1&role=driver&user=9')).toBeTruthy()
  })

  it('hides the add button from a manager', async () => {
    as(3, ['manager'])
    renderAt('/admin/users', <AdminUsers />)
    await screen.findByText('Tidak ada pengguna yang cocok')
    expect(screen.queryByRole('button', { name: '+ Tambah pengguna' })).toBeNull()
  })

  it('does not flag expired changes as pending', async () => {
    as(1, ['super_admin'])
    api.listUsers.mockResolvedValue({ data: [stub()], meta: {} })
    api.listRoleChanges.mockResolvedValue({ data: [change({ isExpired: true })], meta: {} })
    renderAt('/admin/users', <AdminUsers />)
    await screen.findByText('Doni')
    expect(screen.queryByText('Menunggu konfirmasi')).toBeNull()
  })
})

describe('AdminUserDetail', () => {
  const detail = () => renderAt('/admin/users/2', <AdminUserDetail />, '/admin/users/:id')

  it('shows roles read-only to a manager', async () => {
    as(3, ['manager'])
    api.getUser.mockResolvedValue({ data: stub() })
    detail()
    await screen.findByText('Hanya Super Admin yang dapat mengubah peran.')
    expect(screen.queryByRole('button', { name: 'Simpan perubahan peran' })?.disabled ?? true).toBe(true)
    expect(screen.getByLabelText('Supervisor').closest('fieldset').disabled).toBe(true)
  })

  it('locks the save button after a 202 so the request cannot be sent twice, and the backdrop keeps a typed reason', async () => {
    as(1, ['super_admin'])
    api.getUser.mockResolvedValue({ data: stub() })
    api.changeRoles.mockResolvedValue({ status: 'pending_confirmation', change: change(), warnings: [] })
    const user = userEvent.setup()
    detail()
    await user.click(await screen.findByLabelText(/^Manajer/))
    const save = screen.getByRole('button', { name: 'Simpan perubahan peran' })
    await user.click(save)
    const dialog = await screen.findByRole('dialog')
    await user.type(within(dialog).getByLabelText(/^Alasan/), 'butuh akses')
    // Backdrop click with typed input: the dialog stays.
    await user.click(dialog.previousSibling)
    expect(screen.queryByRole('dialog')).not.toBeNull()
    await user.type(within(dialog).getByLabelText(/^Alasan/), ' laporan')
    await user.click(within(dialog).getByRole('button', { name: 'Ubah peran' }))
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    expect(api.changeRoles).toHaveBeenCalledTimes(1)
    expect(screen.getAllByText('Menunggu konfirmasi Super Admin lain atau Manajer.').length).toBeGreaterThan(0)
    expect(screen.getByRole('button', { name: 'Simpan perubahan peran' }).disabled).toBe(true)
    expect(screen.getByLabelText(/^Manajer/).checked).toBe(false)
  })
})

describe('AdminRoleRequests', () => {
  it('disables confirm for the requester and explains why', async () => {
    as(1, ['super_admin'])
    api.listRoleChanges.mockResolvedValue({ data: [change()], meta: {} })
    renderAt('/admin/role-requests', <AdminRoleRequests />)
    const confirm = await screen.findByRole('button', { name: 'Konfirmasi perubahan' })
    expect(confirm.disabled).toBe(true)
    expect(screen.getByText(/Anda yang mengajukan/)).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Batalkan permintaan' }).disabled).toBe(false)
  })

  it('refreshes the list on ROLE_CHANGE_STALE', async () => {
    as(5, ['super_admin'])
    api.listRoleChanges.mockResolvedValue({ data: [change()], meta: {} })
    api.confirmChange.mockRejectedValue(Object.assign(new Error('Kedaluwarsa'), { code: 'ROLE_CHANGE_STALE' }))
    const user = userEvent.setup()
    renderAt('/admin/role-requests', <AdminRoleRequests />)
    await user.click(await screen.findByRole('button', { name: 'Konfirmasi perubahan' }))
    const dialog = await screen.findByRole('dialog')
    const calls = api.listRoleChanges.mock.calls.length
    await user.click(within(dialog).getByRole('button', { name: 'Konfirmasi perubahan' }))
    await waitFor(() => expect(api.listRoleChanges.mock.calls.length).toBeGreaterThan(calls))
    expect(await within(screen.getByRole('dialog')).findByText('Kedaluwarsa')).toBeTruthy()
  })

  it('moves focus to the outcome message after a confirm removes the item', async () => {
    as(5, ['super_admin'])
    api.listRoleChanges.mockResolvedValueOnce({ data: [change()], meta: {} }).mockResolvedValue({ data: [], meta: {} })
    api.confirmChange.mockResolvedValue({})
    const user = userEvent.setup()
    renderAt('/admin/role-requests', <AdminRoleRequests />)
    await user.click(await screen.findByRole('button', { name: 'Konfirmasi perubahan' }))
    await user.click(within(await screen.findByRole('dialog')).getByRole('button', { name: 'Konfirmasi perubahan' }))
    const msg = await screen.findByText('Perubahan dikonfirmasi dan diterapkan.')
    await waitFor(() => expect(document.activeElement).toBe(msg.closest('[tabindex="-1"]')))
  })
})
