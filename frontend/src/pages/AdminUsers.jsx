import { useKeptState } from '../keptFilters'
import { tr } from '../i18n'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { createUser, listRoleChanges, listRoles, listUsers } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import EmployeeInput from '../components/EmployeeInput'
import { ApiError, Banner, Dialog, EmptyView, Field, firstError, QueryState } from '../components/feedback'
import { Badge, Card, PageHeader, Pagination } from '../components/ui'
import { ROLES, roleName } from './AdminModel'
import PermissionPicker from './PermissionPicker'
import { assignableFor } from './PermissionModel'

const option = (value, id, en) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) })
const ACTIVE_FILTER = [option('true', 'Aktif', 'Active'), option('false', 'Nonaktif', 'Inactive'), option('', 'Semua', 'All')]

/** SCR-17: users and their roles. */
export default function AdminUsers() {
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const { can, user: me } = useAuth()
  const [applied, setApplied] = useKeptState(me?.id, 'admin-users', { q: '', role: '', active: 'true' })
  const [q, setQ] = useState(applied.q)
  const [role, setRole] = useState(applied.role)
  const [active, setActive] = useState(applied.active)
  const [cursor, setCursor] = useState(undefined)
  const [creating, setCreating] = useState(false)
  const [notice, setNotice] = useState(null)

  const users = useQuery({ queryKey: ['admin-users', applied, cursor], queryFn: () => listUsers({ ...applied, cursor, limit: 25 }) })
  const pending = useQuery({ queryKey: ['admin-role-changes', 'pending'], queryFn: () => listRoleChanges({ status: 'pending', limit: 100 }) })

  const pendingByUser = new Map((pending.data?.data || []).filter((c) => !c.isExpired).map((c) => [c.targetUserId, c]))

  const apply = (e) => {
    e.preventDefault()
    setCursor(undefined)
    setApplied({ q: q.trim(), role, active })
  }

  const rows = users.data?.data || []

  return (
    <div>
      <PageHeader title={tr('Pengguna & peran', 'Users & roles')} description={tr('Kelola akun, peran dan izin. Perubahan langsung berlaku dan tercatat di catatan audit.', 'Manage accounts, roles and permissions. Changes apply at once and are recorded in the audit log.')}
        actions={can('admin:users') && <button type="button" className="btn btn-primary" onClick={() => setCreating(true)}>{tr('+ Tambah pengguna', '+ Add user')}</button>} />

      {notice && <Banner tone={notice.tone} onDismiss={() => setNotice(null)} className="mb-3">{notice.text}</Banner>}

      <Card bodyClassName="p-0">
        <form onSubmit={apply} className="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4" role="search" aria-label={tr('Saring pengguna', 'Filter users')}>
          <Field label={tr('Cari (nama atau nama pengguna)', 'Search (name or username)')} id="user-q">{(p) => <input {...p} type="search" maxLength={100} value={q} onChange={(e) => setQ(e.target.value)} className="input w-64" />}</Field>
          <Field label={tr('Peran', 'Role')} id="user-role">{(p) => (
            <select {...p} value={role} onChange={(e) => setRole(e.target.value)} className="input">
              <option value="">{tr('Semua peran', 'All roles')}</option>
              {ROLES.map((r) => <option key={r.code} value={r.code}>{r.label}</option>)}
            </select>
          )}</Field>
          <Field label="Status" id="user-active">{(p) => (
            <select {...p} value={active} onChange={(e) => setActive(e.target.value)} className="input">
              {ACTIVE_FILTER.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          )}</Field>
          <button type="submit" className="btn btn-secondary">{tr('Terapkan', 'Apply')}</button>
        </form>

        <QueryState query={users} isEmpty={rows.length === 0}
          empty={<EmptyView icon="users" title={tr('Tidak ada pengguna yang cocok', 'No matching users')}>{tr('Ubah kata kunci atau saringan, atau tambahkan pengguna baru.', 'Change the keyword or filters, or add a new user.')}</EmptyView>}>
          <TableColumns id="users">
            <table className="table">
              <caption className="sr-only">{tr('Daftar pengguna dan perannya', 'Users and their roles')}</caption>
              <thead><tr><th scope="col">{tr('Nama', 'Name')}</th><th scope="col">{tr('Nama pengguna', 'Username')}</th><th scope="col">{tr('Peran', 'Role')}</th><th scope="col">Status</th></tr></thead>
              <tbody>
                {rows.map((u) => {
                  const change = pendingByUser.get(u.id)
                  return (
                    <tr key={u.id}>
                      <td><Link to={`/admin/users/${u.id}`} className="link">{u.name}</Link></td>
                      <td>{u.username}</td>
                      <td>
                        <span className="flex flex-wrap items-center gap-1">
                          {u.roles.length === 0 && <Badge tone="orange">{tr('Tanpa peran', 'No role')}{u.isActive ? tr(' (nonaktifkan?)', ' (deactivate?)') : ''}</Badge>}
                          {u.roles.map((r) => <Badge key={r} tone={r === 'manager' || r === 'super_admin' ? 'indigo' : 'slate'}>{roleName(r)}</Badge>)}
                          {u.isPrimarySuperAdmin && <Badge tone="indigo" title={tr('Super Admin pertama: terkunci', 'First Super Admin: locked')}>{tr('Utama', 'Primary')}</Badge>}
                          {change && <Badge tone="amber" title={tr('Perubahan menunggu konfirmasi Super Admin lain atau Manajer', 'Change awaiting confirmation by another Super Admin or a Manager')}>{tr('Menunggu konfirmasi', 'Awaiting confirmation')}</Badge>}
                        </span>
                      </td>
                      <td>{u.isActive ? tr('Aktif', 'Active') : tr('Nonaktif', 'Inactive')}</td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </TableColumns>
          <Pagination meta={users.data?.meta} onGo={setCursor} summary={tr(`${rows.length} pengguna di halaman ini`, `${rows.length} users on this page`)} />
        </QueryState>
      </Card>

      {creating && (
        <CreateUserDialog onClose={() => setCreating(false)}
          onCreated={(u, employee) => {
            setCreating(false)
            const linked = u.linkedCrewMemberId ? tr(' Akun terhubung ke data kru dan bisa masuk aplikasi lapangan.', ' The login is connected to the crew record and can use the field app.') : ''
            setNotice({ tone: 'success', text: tr(`Pengguna ${u.name} dibuat.${linked} Pengguna wajib mengganti kata sandi saat masuk pertama kali.`, `User ${u.name} created.${linked} They must change the password at first sign-in.`) })
            queryClient.invalidateQueries({ queryKey: ['admin-users'] })
            queryClient.invalidateQueries({ queryKey: ['employees'] })
            // A new driver has no licence yet: finish on the crew form, with this login already chosen.
            if (employee && u.roles.includes('driver') && !u.linkedCrewMemberId) navigate(`/fleet/crew/new?employee=${employee.id}&role=driver&user=${u.id}`)
          }} />
      )}
    </div>
  )
}

/** APR-0018: the Super Admin picks the role, then the permissions (the role defaults, editable). No e-mail. */
function CreateUserDialog({ onClose, onCreated }) {
  const [form, setForm] = useState({ name: '', username: '', phone: '', password: '', role: '' })
  const [employee, setEmployee] = useState(null)
  const [permissions, setPermissions] = useState([])
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))
  const roles = useQuery({ queryKey: ['admin-roles'], queryFn: listRoles, staleTime: 60_000 })
  const roleRows = roles.data?.data || []
  const allCodes = [...new Set(roleRows.flatMap((r) => r.permissions))]
  const chosen = roleRows.find((r) => r.code === form.role)
  const defaults = chosen?.permissions || []
  const assignable = chosen ? assignableFor(chosen.channel, allCodes) : []

  const pickRole = (code) => {
    setForm((f) => ({ ...f, role: code }))
    setPermissions(roleRows.find((r) => r.code === code)?.permissions || [])
  }

  // The role follows the crew record of the employee, so the login fits it.
  const pickEmployee = (e) => {
    setEmployee(e)
    setForm((f) => ({ ...f, name: e.name, phone: e.phone || f.phone }))
    if (['driver', 'helper'].includes(e.crew?.role)) pickRole(e.crew.role)
  }
  const fieldRole = ['driver', 'helper'].includes(form.role)

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      const body = { ...(employee ? { employee_id: employee.id } : { name: form.name.trim() }), username: form.username.trim().toLowerCase(), password: form.password, role: form.role, permissions }
      if (form.phone.trim()) body.phone = form.phone.trim()
      const res = await createUser(body)
      onCreated(res?.data ?? res, employee)
    } catch (err) {
      setError(err)
      setBusy(false)
    }
  }
  const fe = error?.errors

  return (
    <Dialog title={tr('Tambah pengguna', 'Add user')} onClose={onClose} busy={busy} dirty={Object.values(form).some((v) => v !== '')}>
      <form onSubmit={submit} className="space-y-3" noValidate>
        <ApiError error={error} focus />
        <Field label={tr('Nama karyawan', 'Employee name')} required error={firstError(fe, 'employee_id') || firstError(fe, 'name')}
          hint={employee
            ? tr(`Diambil dari data karyawan ${employee.employeeNo}.`, `Taken from employee ${employee.employeeNo}.`)
            : fieldRole
              ? tr('Pilih dari daftar karyawan. Akun sopir dan kernet harus terhubung ke data karyawan.', 'Choose from the employee list. Driver and helper logins must be connected to an employee.')
              : tr('Pilih dari daftar karyawan. Kalau orangnya tidak ada di daftar, ketik namanya.', 'Choose from the employee list. If the person is not listed, type the name.')}>
          {(p) => <EmployeeInput {...p} value={form.name} onPick={pickEmployee} onChange={(name) => { setEmployee(null); setForm((f) => ({ ...f, name })) }} />}
        </Field>
        <Field label={tr('Nama pengguna', 'Username')} required hint={tr('Untuk masuk. Huruf kecil, angka, titik, garis bawah atau tanda hubung; minimal 3 karakter.', 'Used to sign in. Lowercase letters, digits, dots, underscores or hyphens; at least 3 characters.')} error={firstError(fe, 'username')}>
          {(p) => <input {...p} value={form.username} onChange={set('username')} maxLength={60} className="input" autoComplete="off" autoCapitalize="none" spellCheck={false} />}
        </Field>
        <Field label={tr('Telepon', 'Phone')} error={firstError(fe, 'phone')}>{(p) => <input {...p} type="tel" value={form.phone} onChange={set('phone')} maxLength={30} className="input" />}</Field>
        <Field label={tr('Kata sandi awal', 'Initial password')} required hint={tr('Minimal 8 karakter. Pengguna wajib menggantinya saat masuk pertama kali.', 'At least 8 characters. The user must change it at first sign-in.')} error={firstError(fe, 'password')}>
          {(p) => <input {...p} type="password" value={form.password} onChange={set('password')} className="input" autoComplete="new-password" />}
        </Field>
        <Field label={tr('Peran', 'Role')} required error={firstError(fe, 'role')}>{(p) => (
          <select {...p} value={form.role} onChange={(e) => pickRole(e.target.value)} className="input" disabled={roles.isLoading}>
            <option value="">{tr('Pilih peran…', 'Choose a role…')}</option>
            {ROLES.map((r) => <option key={r.code} value={r.code}>{r.label}</option>)}
          </select>
        )}</Field>
        {roles.error && <ApiError error={roles.error} />}
        {chosen && (
          <div>
            <p className="field-label">{tr('Izin', 'Permissions')}</p>
            <p className="mb-2 text-xs text-slate-500">{tr('Bawaan peran sudah dicentang. Ubah sesuai tugas pengguna ini, misalnya Admin yang bertugas sebagai perencana.', 'The role defaults are ticked. Adjust them to this user\'s duties, for example an Admin who also plans.')}</p>
            {firstError(fe, 'permissions') && <p className="mb-2 text-sm text-red-600">{firstError(fe, 'permissions')}</p>}
            <PermissionPicker assignable={assignable} defaults={defaults} value={permissions} onChange={setPermissions} idPrefix="new-perm" />
          </div>
        )}
        <div className="flex justify-end gap-2">
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={busy}>{tr('Batal', 'Cancel')}</button>
          <button type="submit" className="btn btn-primary" disabled={busy || !form.role || (fieldRole && !employee)}>{busy ? tr('Menyimpan…', 'Saving…') : tr('Buat pengguna', 'Create user')}</button>
        </div>
      </form>
    </Dialog>
  )
}
