import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { createUser, listRoleChanges, listUsers } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Dialog, EmptyView, Field, firstError, QueryState } from '../components/feedback'
import { Badge, Card, PageHeader, Pagination } from '../components/ui'
import { goLiveShortfalls, ROLES, roleName, shortfallText } from './AdminModel'

const ACTIVE_FILTER = [['true', 'Aktif'], ['false', 'Nonaktif'], ['', 'Semua']]

/** SCR-17: users and their roles. */
export default function AdminUsers() {
  const queryClient = useQueryClient()
  const { hasRole } = useAuth()
  const [q, setQ] = useState('')
  const [applied, setApplied] = useState({ q: '', role: '', active: 'true' })
  const [role, setRole] = useState('')
  const [active, setActive] = useState('true')
  const [cursor, setCursor] = useState(undefined)
  const [creating, setCreating] = useState(false)
  const [notice, setNotice] = useState(null)

  const users = useQuery({ queryKey: ['admin-users', applied, cursor], queryFn: () => listUsers({ ...applied, cursor, limit: 25 }) })
  const pending = useQuery({ queryKey: ['admin-role-changes', 'pending'], queryFn: () => listRoleChanges({ status: 'pending', limit: 100 }) })
  const managers = useQuery({ queryKey: ['admin-users', 'count', 'manager'], queryFn: () => listUsers({ role: 'manager', active: true, limit: 100 }) })
  const superAdmins = useQuery({ queryKey: ['admin-users', 'count', 'super_admin'], queryFn: () => listUsers({ role: 'super_admin', active: true, limit: 100 }) })

  const pendingByUser = new Map((pending.data?.data || []).filter((c) => !c.isExpired).map((c) => [c.targetUserId, c]))
  const shortfalls = managers.data && superAdmins.data
    ? goLiveShortfalls({ managers: managers.data.data.length, superAdmins: superAdmins.data.data.length })
    : []

  const apply = (e) => {
    e.preventDefault()
    setCursor(undefined)
    setApplied({ q: q.trim(), role, active })
  }

  const rows = users.data?.data || []

  return (
    <div>
      <PageHeader title="Pengguna & peran" description="Kelola akun dan peran. Perubahan Manager dan Super Admin butuh konfirmasi Super Admin lain."
        actions={hasRole('super_admin') && <button type="button" className="btn btn-primary" onClick={() => setCreating(true)}>+ Tambah pengguna</button>} />

      {notice && <Banner tone={notice.tone} onDismiss={() => setNotice(null)} className="mb-4">{notice.text}</Banner>}
      {shortfalls.map((s) => <Banner key={s.role} tone="warning" className="mb-4">{shortfallText(s)}</Banner>)}

      <Card bodyClassName="p-0">
        <form onSubmit={apply} className="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4" role="search" aria-label="Saring pengguna">
          <Field label="Cari (nama atau email)" id="user-q">{(p) => <input {...p} type="search" maxLength={100} value={q} onChange={(e) => setQ(e.target.value)} className="input w-64" />}</Field>
          <Field label="Peran" id="user-role">{(p) => (
            <select {...p} value={role} onChange={(e) => setRole(e.target.value)} className="input">
              <option value="">Semua peran</option>
              {ROLES.map((r) => <option key={r.code} value={r.code}>{r.label}</option>)}
            </select>
          )}</Field>
          <Field label="Status" id="user-active">{(p) => (
            <select {...p} value={active} onChange={(e) => setActive(e.target.value)} className="input">
              {ACTIVE_FILTER.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          )}</Field>
          <button type="submit" className="btn btn-secondary">Terapkan</button>
        </form>

        <QueryState query={users} isEmpty={rows.length === 0}
          empty={<EmptyView icon="users" title="Tidak ada pengguna yang cocok">Ubah kata kunci atau saringan, atau tambahkan pengguna baru.</EmptyView>}>
          <div className="overflow-x-auto">
            <table className="table">
              <caption className="sr-only">Daftar pengguna dan perannya</caption>
              <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Status</th></tr></thead>
              <tbody>
                {rows.map((u) => {
                  const change = pendingByUser.get(u.id)
                  return (
                    <tr key={u.id}>
                      <td><Link to={`/admin/users/${u.id}`} className="link">{u.name}</Link></td>
                      <td>{u.email}</td>
                      <td>
                        <span className="flex flex-wrap items-center gap-1">
                          {u.roles.length === 0 && <Badge tone="orange">Tanpa peran{u.isActive ? ' (nonaktifkan?)' : ''}</Badge>}
                          {u.roles.map((r) => <Badge key={r} tone={r === 'manager' || r === 'super_admin' ? 'indigo' : 'slate'}>{roleName(r)}</Badge>)}
                          {change && <Badge tone="amber" title="Perubahan menunggu konfirmasi Super Admin lain atau Manager">Menunggu konfirmasi</Badge>}
                        </span>
                      </td>
                      <td>{u.isActive ? 'Aktif' : 'Nonaktif'}</td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
          <Pagination meta={users.data?.meta} onGo={setCursor} summary={`${rows.length} pengguna di halaman ini`} />
        </QueryState>
      </Card>

      {creating && (
        <CreateUserDialog onClose={() => setCreating(false)}
          onCreated={(u) => {
            setCreating(false)
            setNotice({ tone: 'success', text: `Pengguna ${u.name} dibuat. Pengguna wajib mengganti kata sandi saat masuk pertama kali.` })
            queryClient.invalidateQueries({ queryKey: ['admin-users'] })
          }} />
      )}
    </div>
  )
}

function CreateUserDialog({ onClose, onCreated }) {
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '' })
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      const body = { name: form.name.trim(), email: form.email.trim(), password: form.password }
      if (form.phone.trim()) body.phone = form.phone.trim()
      const res = await createUser(body)
      onCreated(res?.data ?? res)
    } catch (err) {
      setError(err)
      setBusy(false)
    }
  }
  const fe = error?.errors

  return (
    <Dialog title="Tambah pengguna" onClose={onClose} busy={busy} dirty={Object.values(form).some((v) => v !== '')}>
      <form onSubmit={submit} className="space-y-4" noValidate>
        <ApiError error={error} focus />
        <Field label="Nama" required error={firstError(fe, 'name')}>{(p) => <input {...p} value={form.name} onChange={set('name')} maxLength={120} className="input" autoComplete="off" />}</Field>
        <Field label="Email" required error={firstError(fe, 'email')}>{(p) => <input {...p} type="email" value={form.email} onChange={set('email')} maxLength={190} className="input" autoComplete="off" />}</Field>
        <Field label="Telepon" error={firstError(fe, 'phone')}>{(p) => <input {...p} type="tel" value={form.phone} onChange={set('phone')} maxLength={30} className="input" />}</Field>
        <Field label="Kata sandi awal" required hint="Minimal 12 karakter. Pengguna wajib menggantinya saat masuk pertama kali." error={firstError(fe, 'password')}>
          {(p) => <input {...p} type="password" value={form.password} onChange={set('password')} className="input" autoComplete="new-password" />}
        </Field>
        <p className="text-xs text-slate-500">Peran diberikan setelah pengguna dibuat, dari halaman detail pengguna.</p>
        <div className="flex justify-end gap-2">
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={busy}>Batal</button>
          <button type="submit" className="btn btn-primary" disabled={busy}>{busy ? 'Menyimpan…' : 'Buat pengguna'}</button>
        </div>
      </form>
    </Dialog>
  )
}
