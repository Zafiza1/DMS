import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useRef, useState } from 'react'
import { useParams } from 'react-router-dom'
import { changeRoles, getUser, isPendingConfirmation, listRoles, setPermissions, updateUser } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Dialog, Field, firstError, QueryState } from '../components/feedback'
import { Badge, Card, PageHeader } from '../components/ui'
import {
  describeRoleDiff, diffRoles, FOUR_EYES_REASON_MIN, holdsPrivileged, isPrivilegedRole, needsFourEyes, REASON_MIN, reasonError, ROLES,
  roleName, warningNotices,
} from './AdminModel'
import PermissionPicker from './PermissionPicker'
import { assignableFor } from './PermissionModel'

const PENDING_TEXT = 'Menunggu konfirmasi Super Admin lain atau Manager.'

/** SCR-17 detail: roles, profile and status of one user. Role and status changes of privileged accounts go through SCR-18. */
export default function AdminUserDetail() {
  const { id } = useParams()
  const { user: me, can } = useAuth()
  const queryClient = useQueryClient()
  const query = useQuery({ queryKey: ['admin-user', id], queryFn: () => getUser(id) })
  const [notice, setNotice] = useState(null)
  const refresh = () => {
    queryClient.invalidateQueries({ queryKey: ['admin-user', id] })
    queryClient.invalidateQueries({ queryKey: ['admin-users'] })
    queryClient.invalidateQueries({ queryKey: ['admin-role-changes'] })
  }
  const canWrite = can('admin:users')
  const canPermissions = can('admin:roles')
  const u = query.data?.data ?? query.data

  /** Shows the outcome of a write: 202 four-eyes, or applied; setup-mode warnings are rendered by severity. */
  const outcome = (res, appliedText) => {
    const warnings = warningNotices(res?.warnings)
    setNotice({ tone: isPendingConfirmation(res) ? 'info' : 'success', text: isPendingConfirmation(res) ? PENDING_TEXT : appliedText, warnings })
    refresh()
  }

  return (
    <div>
      <PageHeader title={u?.name || 'Pengguna'} back={{ to: '/admin/users', label: 'Pengguna & peran' }}
        meta={u && <Badge tone={u.isActive ? 'emerald' : 'gray'}>{u.isActive ? 'Aktif' : 'Nonaktif'}</Badge>} />
      {notice && (
        <div className="mb-4 space-y-2">
          <Banner tone={notice.tone} onDismiss={() => setNotice(null)}>{notice.text}</Banner>
          {notice.warnings.map((w) => (
            <Banner key={w.code + w.roles.join()} tone={w.tone} title={w.title}>
              <p>{w.text}</p>
              {w.roles.length > 0 && <p>Peran terdampak: {w.roles.join(', ')}.</p>}
            </Banner>
          ))}
        </div>
      )}
      <QueryState query={query} isEmpty={!u}>
        {u && (
          <div className="space-y-6">
            {u.isPrimarySuperAdmin && <Banner tone="info">Super Admin utama: peran, izin, kredensial dan statusnya terkunci. Kata sandi hanya bisa diganti oleh pemilik akun.</Banner>}
            <RolesCard key={u.roles.join()} user={u} me={me} canWrite={canWrite && !u.isPrimarySuperAdmin} onDone={outcome} />
            <PermissionsCard key={`${u.updatedAt}-${(u.permissions || []).join()}`} user={u} me={me} canWrite={canPermissions && !u.isPrimarySuperAdmin} onDone={outcome} />
            <ProfileCard key={u.updatedAt} user={u} canWrite={canWrite} isSelf={me?.id === u.id} onDone={outcome} />
          </div>
        )}
      </QueryState>
    </div>
  )
}

function RolesCard({ user, me, canWrite, onDone }) {
  const isSelf = me?.id === user.id
  const [selected, setSelected] = useState(user.roles)
  const [asking, setAsking] = useState(false)
  const [awaiting, setAwaiting] = useState(false)
  const diff = diffRoles(user.roles, selected)
  const changed = diff.add.length + diff.remove.length > 0
  const locked = !canWrite || isSelf

  const toggle = (code) => setSelected((s) => (s.includes(code) ? s.filter((c) => c !== code) : [...s, code]))
  const group = (name) => ROLES.filter((r) => r.group === name)

  return (
    <Card title="Peran">
      <form onSubmit={(e) => { e.preventDefault(); if (changed) setAsking(true) }}>
        <fieldset disabled={locked} className="space-y-4">
          <legend className="sr-only">Peran {user.name}</legend>
          <RoleGroup title="Peran web" roles={group('web')} selected={selected} onToggle={toggle} />
          <RoleGroup title="Peran aplikasi lapangan" roles={group('field')} selected={selected} onToggle={toggle}
            hint={user.linkedCrewMemberId ? null : 'Kru harus terhubung ke data kru.'} />
          <p className="text-xs text-slate-500">* butuh konfirmasi Super Admin lain</p>
        </fieldset>
        {isSelf && <p className="mt-3 text-sm text-slate-600">Anda tidak dapat mengubah peran sendiri.</p>}
        {!canWrite && !isSelf && <p className="mt-3 text-sm text-slate-600">Hanya Super Admin yang dapat mengubah peran.</p>}
        {user.roles.length === 0 && <p className="mt-3 text-sm text-amber-700">Tanpa peran. Pertimbangkan menonaktifkan akun ini.</p>}
        <div className="mt-4">
          <button type="submit" className="btn btn-primary" disabled={locked || !changed || awaiting}>Simpan perubahan peran</button>
          {awaiting && <p className="mt-2 text-sm text-slate-600">{PENDING_TEXT}</p>}
        </div>
      </form>
      {asking && (
        <RoleChangeDialog user={user} diff={diff} onClose={() => setAsking(false)}
          onDone={(res) => {
            setAsking(false)
            if (isPendingConfirmation(res)) { setSelected(user.roles); setAwaiting(true) }
            onDone(res, `Peran ${user.name} diubah. ${describeRoleDiff(diff)}.`)
          }} />
      )}
    </Card>
  )
}

function RoleGroup({ title, roles, selected, onToggle, hint }) {
  return (
    <div>
      <p className="mb-1 text-sm font-medium text-slate-700">{title}</p>
      <div className="flex flex-wrap gap-x-6 gap-y-2">
        {roles.map((r) => (
          <label key={r.code} className="flex items-center gap-2 text-sm text-slate-800">
            <input type="checkbox" checked={selected.includes(r.code)} onChange={() => onToggle(r.code)} />
            {r.label}{isPrivilegedRole(r.code) && <span aria-hidden="true">*</span>}
            {isPrivilegedRole(r.code) && <span className="sr-only">(butuh konfirmasi Super Admin lain)</span>}
          </label>
        ))}
      </div>
      {hint && <p className="field-hint">{hint}</p>}
    </div>
  )
}

/** SCR-18 step 1 for privileged changes, the plain confirmation dialog for the rest. */
function RoleChangeDialog({ user, diff, onClose, onDone }) {
  const fourEyes = needsFourEyes(user.roles, diff)
  const min = fourEyes ? FOUR_EYES_REASON_MIN : REASON_MIN
  const [reason, setReason] = useState('')
  const [touched, setTouched] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const input = useRef(null)
  const problem = reasonError(reason, min)

  const submit = async (e) => {
    e.preventDefault()
    setTouched(true)
    if (problem) { input.current?.focus(); return }
    setBusy(true)
    setError(null)
    try {
      onDone(await changeRoles(user.id, { ...diff, reason: reason.trim() }))
    } catch (err) {
      setError(err)
      setBusy(false)
    }
  }

  return (
    <Dialog title={fourEyes ? 'Minta konfirmasi perubahan peran' : `Ubah peran ${user.name}?`} onClose={onClose} busy={busy} dirty={reason.trim() !== ''} initialFocus={input}>
      <form onSubmit={submit} className="space-y-4" noValidate>
        <ApiError error={error} focus />
        <p><strong>Pengguna:</strong> {user.name}. <strong>Perubahan:</strong> {describeRoleDiff(diff)}.</p>
        <Field label="Alasan" required id="role-reason" hint={`Minimal ${min} karakter.`} error={touched ? problem : null}>
          {(p) => <textarea {...p} ref={input} rows={3} maxLength={255} value={reason} onChange={(e) => setReason(e.target.value)} className="input" />}
        </Field>
        {fourEyes
          ? <p>Perubahan ini baru berlaku setelah Super Admin lain atau Manager mengonfirmasi. Anda tidak dapat mengonfirmasinya sendiri.</p>
          : <p>Perubahan dicatat di log audit dan Manager serta semua Super Admin diberi tahu.</p>}
        <div className="flex justify-end gap-2">
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={busy}>Batal</button>
          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? 'Mengirim…' : fourEyes ? 'Kirim untuk konfirmasi' : 'Ubah peran'}
          </button>
        </div>
      </form>
    </Dialog>
  )
}

function ProfileCard({ user, canWrite, isSelf, onDone }) {
  const [form, setForm] = useState({ name: user.name, phone: user.phone || '' })
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const [toggling, setToggling] = useState(false)
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))
  const dirty = form.name !== user.name || form.phone !== (user.phone || '')
  const fe = error?.errors
  const privileged = holdsPrivileged(user.roles)

  const save = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      const body = {}
      if (form.name !== user.name) body.name = form.name.trim()
      if (form.phone !== (user.phone || '')) body.phone = form.phone.trim() || null
      onDone(await updateUser(user.id, body), 'Data pengguna disimpan.')
    } catch (err) {
      setError(err)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Card title="Data akun" footer={canWrite && !isSelf && !user.isPrimarySuperAdmin ? (
      <button type="button" className={user.isActive ? 'btn btn-danger-outline' : 'btn btn-secondary'} onClick={() => setToggling(true)}>
        {user.isActive ? 'Nonaktifkan pengguna' : 'Aktifkan kembali pengguna'}
      </button>
    ) : null}>
      <form onSubmit={save} className="max-w-md space-y-4" noValidate>
        <ApiError error={error} focus />
        <fieldset disabled={!canWrite} className="space-y-4">
          <legend className="sr-only">Data akun {user.name}</legend>
          <Field label="Nama" required error={firstError(fe, 'name')}>{(p) => <input {...p} value={form.name} onChange={set('name')} maxLength={120} className="input" />}</Field>
          <Field label="Nama pengguna" hint="Dipakai untuk masuk; tidak dapat diubah.">{(p) => <input {...p} value={user.username || ''} readOnly className="input bg-slate-50" />}</Field>
          <Field label="Telepon" error={firstError(fe, 'phone')}>{(p) => <input {...p} type="tel" value={form.phone} onChange={set('phone')} maxLength={30} className="input" />}</Field>
        </fieldset>
        {canWrite && <button type="submit" className="btn btn-primary" disabled={busy || !dirty}>{busy ? 'Menyimpan…' : 'Simpan data'}</button>}
      </form>
      {toggling && (
        <StatusDialog user={user} privileged={privileged} onClose={() => setToggling(false)}
          onDone={(res) => {
            setToggling(false)
            onDone(res, user.isActive ? `${user.name} dinonaktifkan.` : `${user.name} diaktifkan kembali.`)
          }} />
      )}
    </Card>
  )
}

/** Deactivate / reactivate with the consequences spelled out. Privileged targets answer 202 (four-eyes). */
function StatusDialog({ user, privileged, onClose, onDone }) {
  const deactivate = user.isActive
  const [reason, setReason] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      const body = { is_active: !deactivate }
      if (reason.trim()) body.reason = reason.trim()
      onDone(await updateUser(user.id, body))
    } catch (err) {
      setError(err)
      setBusy(false)
    }
  }
  const roles = user.roles.map(roleName).join(', ')
  return (
    <Dialog title={deactivate ? `Nonaktifkan ${user.name}${privileged ? ` (${roles})` : ''}?` : `Aktifkan kembali ${user.name}?`} onClose={onClose} busy={busy}>
      <form onSubmit={submit} className="space-y-4">
        <ApiError error={error} focus />
        <p>{deactivate ? 'Pengguna tidak bisa masuk; sesi aktif dicabut.' : 'Pengguna dapat masuk kembali.'}</p>
        {privileged && <p>Akun ini memegang peran Manager atau Super Admin, jadi perubahan baru berlaku setelah Super Admin lain mengonfirmasi.</p>}
        <Field label="Alasan (opsional)" id="status-reason">{(p) => <input {...p} maxLength={255} value={reason} onChange={(e) => setReason(e.target.value)} className="input" />}</Field>
        <div className="flex justify-end gap-2">
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={busy}>Batal</button>
          <button type="submit" className={deactivate ? 'btn btn-danger' : 'btn btn-primary'} disabled={busy}>
            {busy ? 'Memproses…' : deactivate ? 'Nonaktifkan' : 'Aktifkan kembali'}
          </button>
        </div>
      </form>
    </Dialog>
  )
}

/** APR-0018: the permissions this user holds; applies at once and is audited (no four-eyes). */
function PermissionsCard({ user, me, canWrite, onDone }) {
  const isSelf = me?.id === user.id
  const roles = useQuery({ queryKey: ['admin-roles'], queryFn: listRoles, staleTime: 60_000 })
  const current = user.permissions || []
  const [value, setValue] = useState(current)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const roleRows = roles.data?.data || []
  const held = roleRows.filter((r) => user.roles.includes(r.code) && !r.retired)
  const allCodes = [...new Set(roleRows.flatMap((r) => r.permissions))]
  const channels = [...new Set(held.map((r) => (r.channel === 'field' ? 'field' : 'web')))]
  const assignable = [...new Set(channels.flatMap((c) => assignableFor(c, allCodes)))]
  const defaults = [...new Set(held.flatMap((r) => r.permissions))].filter((c) => assignable.includes(c))
  const locked = !canWrite || isSelf
  const dirty = value.length !== current.length || value.some((c) => !current.includes(c))

  const save = async () => {
    setBusy(true)
    setError(null)
    try {
      onDone(await setPermissions(user.id, value), `Izin ${user.name} disimpan.`)
    } catch (err) {
      setError(err)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Card title="Izin">
      <ApiError error={error} focus />
      {held.length === 0 && !roles.isLoading && <p className="text-sm text-slate-600">Berikan peran dulu; izin mengikuti peran.</p>}
      {held.length > 0 && <PermissionPicker assignable={assignable} defaults={defaults} value={value} onChange={setValue} disabled={locked || busy} idPrefix={`perm-${user.id}`} />}
      {isSelf && <p className="mt-3 text-sm text-slate-600">Anda tidak dapat mengubah izin sendiri.</p>}
      {!canWrite && !isSelf && !user.isPrimarySuperAdmin && <p className="mt-3 text-sm text-slate-600">Hanya Super Admin yang dapat mengubah izin.</p>}
      {!locked && held.length > 0 && (
        <div className="mt-4">
          <button type="button" className="btn btn-primary" disabled={busy || !dirty} onClick={save}>{busy ? 'Menyimpan…' : 'Simpan izin'}</button>
        </div>
      )}
    </Card>
  )
}
