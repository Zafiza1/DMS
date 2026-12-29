import { tr } from '../i18n'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useRef, useState } from 'react'
import { useParams } from 'react-router-dom'
import { changeRoles, getUser, isPendingConfirmation, listRoles, setPermissions, updateUser } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Dialog, Field, firstError, QueryState } from '../components/feedback'
import { Badge, Card, PageHeader } from '../components/ui'
import {
  describeRoleDiff, diffRoles, FOUR_EYES_ENABLED, FOUR_EYES_REASON_MIN, holdsPrivileged, needsFourEyes, REASON_MIN, reasonError, ROLES,
  roleName, warningNotices,
} from './AdminModel'
import PermissionPicker from './PermissionPicker'
import { assignableFor } from './PermissionModel'

const pendingText = () => tr('Menunggu konfirmasi Super Admin lain atau Manajer.', 'Awaiting confirmation by another Super Admin or a Manager.')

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
    setNotice({ tone: isPendingConfirmation(res) ? 'info' : 'success', text: isPendingConfirmation(res) ? pendingText() : appliedText, warnings })
    refresh()
  }

  return (
    <div>
      <PageHeader title={u?.name || tr('Pengguna', 'User')} back={{ to: '/admin/users', label: tr('Pengguna & peran', 'Users & roles') }}
        meta={u && <Badge tone={u.isActive ? 'emerald' : 'gray'}>{u.isActive ? tr('Aktif', 'Active') : tr('Nonaktif', 'Inactive')}</Badge>} />
      {notice && (
        <div className="mb-3 space-y-2">
          <Banner tone={notice.tone} onDismiss={() => setNotice(null)}>{notice.text}</Banner>
          {notice.warnings.map((w) => (
            <Banner key={w.code + w.roles.join()} tone={w.tone} title={w.title}>
              <p>{w.text}</p>
              {w.roles.length > 0 && <p>{tr('Peran terdampak', 'Affected roles')}: {w.roles.join(', ')}.</p>}
            </Banner>
          ))}
        </div>
      )}
      <QueryState query={query} isEmpty={!u}>
        {u && (
          <div className="space-y-3">
            {u.isPrimarySuperAdmin && <Banner tone="info">{tr('Super Admin utama: peran, izin, kredensial dan statusnya terkunci. Kata sandi hanya bisa diganti oleh pemilik akun.', 'Primary Super Admin: role, permissions, credentials and status are locked. Only the account owner can change the password.')}</Banner>}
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
    <Card title={tr('Peran', 'Role')}>
      <form onSubmit={(e) => { e.preventDefault(); if (changed) setAsking(true) }}>
        <fieldset disabled={locked} className="space-y-3">
          <legend className="sr-only">{tr('Peran', 'Roles of')} {user.name}</legend>
          <RoleGroup title={tr('Peran web', 'Web roles')} roles={group('web')} selected={selected} onToggle={toggle} />
          <RoleGroup title={tr('Peran aplikasi lapangan', 'Field app roles')} roles={group('field')} selected={selected} onToggle={toggle}
            hint={user.linkedCrewMemberId ? null : tr('Kru harus terhubung ke data kru.', 'Crew must be linked to a crew record.')} />
        </fieldset>
        {isSelf && <p className="mt-3 text-sm text-slate-600">{tr('Anda tidak dapat mengubah peran sendiri.', 'You cannot change your own role.')}</p>}
        {!canWrite && !isSelf && <p className="mt-3 text-sm text-slate-600">{tr('Hanya Super Admin yang dapat mengubah peran.', 'Only a Super Admin can change roles.')}</p>}
        {user.roles.length === 0 && <p className="mt-3 text-sm text-amber-700">{tr('Tanpa peran. Pertimbangkan menonaktifkan akun ini.', 'No role. Consider deactivating this account.')}</p>}
        <div className="mt-4">
          <button type="submit" className="btn btn-primary" disabled={locked || !changed || awaiting}>{tr('Simpan perubahan peran', 'Save role changes')}</button>
          {awaiting && <p className="mt-2 text-sm text-slate-600">{pendingText()}</p>}
        </div>
      </form>
      {asking && (
        <RoleChangeDialog user={user} diff={diff} onClose={() => setAsking(false)}
          onDone={(res) => {
            setAsking(false)
            if (isPendingConfirmation(res)) { setSelected(user.roles); setAwaiting(true) }
            onDone(res, tr(`Peran ${user.name} diubah. ${describeRoleDiff(diff)}.`, `${user.name}'s roles changed. ${describeRoleDiff(diff)}.`))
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
            {r.label}
          </label>
        ))}
      </div>
      {hint && <p className="field-hint">{hint}</p>}
    </div>
  )
}

/** SCR-18 step 1 for privileged changes, the plain confirmation dialog for the rest. */
function RoleChangeDialog({ user, diff, onClose, onDone }) {
  const fourEyes = FOUR_EYES_ENABLED && needsFourEyes(user.roles, diff)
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
    <Dialog title={fourEyes ? tr('Minta konfirmasi perubahan peran', 'Ask to confirm the role change') : tr(`Ubah peran ${user.name}?`, `Change ${user.name}'s roles?`)} onClose={onClose} busy={busy} dirty={reason.trim() !== ''} initialFocus={input}>
      <form onSubmit={submit} className="space-y-3" noValidate>
        <ApiError error={error} focus />
        <p><strong>{tr('Pengguna:', 'User:')}</strong> {user.name}. <strong>{tr('Perubahan:', 'Changes:')}</strong> {describeRoleDiff(diff)}.</p>
        <Field label={tr('Alasan', 'Reason')} required id="role-reason" hint={tr(`Minimal ${min} karakter.`, `At least ${min} characters.`)} error={touched ? problem : null}>
          {(p) => <textarea {...p} ref={input} rows={3} maxLength={255} value={reason} onChange={(e) => setReason(e.target.value)} className="input" />}
        </Field>
        {fourEyes
          ? <p>{tr('Perubahan ini baru berlaku setelah Super Admin lain atau Manajer mengonfirmasi. Anda tidak dapat mengonfirmasinya sendiri.', 'This change applies only after another Super Admin or a Manager confirms it. You cannot confirm it yourself.')}</p>
          : <p>{tr('Perubahan dicatat di catatan audit dan Manajer serta semua Super Admin diberi tahu.', 'The change is recorded in the audit log and the Manager and every Super Admin are notified.')}</p>}
        <div className="flex justify-end gap-2">
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={busy}>{tr('Batal', 'Cancel')}</button>
          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? tr('Mengirim…', 'Sending…') : fourEyes ? tr('Kirim untuk konfirmasi', 'Send for confirmation') : tr('Ubah peran', 'Change role')}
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
  const privileged = FOUR_EYES_ENABLED && holdsPrivileged(user.roles)

  const save = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      const body = {}
      if (form.name !== user.name) body.name = form.name.trim()
      if (form.phone !== (user.phone || '')) body.phone = form.phone.trim() || null
      onDone(await updateUser(user.id, body), tr('Data pengguna disimpan.', 'User data saved.'))
    } catch (err) {
      setError(err)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Card title={tr('Data akun', 'Account data')} footer={canWrite && !isSelf && !user.isPrimarySuperAdmin ? (
      <button type="button" className={user.isActive ? 'btn btn-danger-outline' : 'btn btn-secondary'} onClick={() => setToggling(true)}>
        {user.isActive ? tr('Nonaktifkan pengguna', 'Deactivate user') : tr('Aktifkan kembali pengguna', 'Reactivate user')}
      </button>
    ) : null}>
      <form onSubmit={save} className="max-w-md space-y-3" noValidate>
        <ApiError error={error} focus />
        <fieldset disabled={!canWrite} className="space-y-3">
          <legend className="sr-only">{tr('Data akun', 'Account data of')} {user.name}</legend>
          <Field label={tr('Nama', 'Name')} required error={firstError(fe, 'name')}>{(p) => <input {...p} value={form.name} onChange={set('name')} maxLength={120} className="input" />}</Field>
          <Field label={tr('Nama pengguna', 'Username')} hint={tr('Dipakai untuk masuk; tidak dapat diubah.', 'Used to sign in; cannot be changed.')}>{(p) => <input {...p} value={user.username || ''} readOnly className="input bg-slate-50" />}</Field>
          <Field label={tr('Telepon', 'Phone')} error={firstError(fe, 'phone')}>{(p) => <input {...p} type="tel" value={form.phone} onChange={set('phone')} maxLength={30} className="input" />}</Field>
        </fieldset>
        {canWrite && <button type="submit" className="btn btn-primary" disabled={busy || !dirty}>{busy ? tr('Menyimpan…', 'Saving…') : tr('Simpan data', 'Save data')}</button>}
      </form>
      {toggling && (
        <StatusDialog user={user} privileged={privileged} onClose={() => setToggling(false)}
          onDone={(res) => {
            setToggling(false)
            onDone(res, user.isActive ? tr(`${user.name} dinonaktifkan.`, `${user.name} deactivated.`) : tr(`${user.name} diaktifkan kembali.`, `${user.name} reactivated.`))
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
    <Dialog title={deactivate ? `${tr('Nonaktifkan', 'Deactivate')} ${user.name}${privileged ? ` (${roles})` : ''}?` : tr(`Aktifkan kembali ${user.name}?`, `Reactivate ${user.name}?`)} onClose={onClose} busy={busy}>
      <form onSubmit={submit} className="space-y-3">
        <ApiError error={error} focus />
        <p>{deactivate ? tr('Pengguna tidak bisa masuk; sesi aktif dicabut.', 'The user cannot sign in; active sessions are revoked.') : tr('Pengguna dapat masuk kembali.', 'The user can sign in again.')}</p>
        {privileged && <p>{tr('Akun ini memegang peran Manajer atau Super Admin, jadi perubahan baru berlaku setelah Super Admin lain mengonfirmasi.', 'This account holds a Manager or Super Admin role, so the change applies only after another Super Admin confirms it.')}</p>}
        <Field label={tr('Alasan (opsional)', 'Reason (optional)')} id="status-reason">{(p) => <input {...p} maxLength={255} value={reason} onChange={(e) => setReason(e.target.value)} className="input" />}</Field>
        <div className="flex justify-end gap-2">
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={busy}>{tr('Batal', 'Cancel')}</button>
          <button type="submit" className={deactivate ? 'btn btn-danger' : 'btn btn-primary'} disabled={busy}>
            {busy ? tr('Memproses…', 'Processing…') : deactivate ? tr('Nonaktifkan', 'Deactivate') : tr('Aktifkan kembali', 'Reactivate')}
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
      onDone(await setPermissions(user.id, value), tr(`Izin ${user.name} disimpan.`, `${user.name}'s permissions saved.`))
    } catch (err) {
      setError(err)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Card title={tr('Izin', 'Permissions')}>
      <ApiError error={error} focus />
      {held.length === 0 && !roles.isLoading && <p className="text-sm text-slate-600">{tr('Berikan peran dulu; izin mengikuti peran.', 'Give a role first; permissions follow the role.')}</p>}
      {held.length > 0 && <PermissionPicker assignable={assignable} defaults={defaults} value={value} onChange={setValue} disabled={locked || busy} idPrefix={`perm-${user.id}`} />}
      {isSelf && <p className="mt-3 text-sm text-slate-600">{tr('Anda tidak dapat mengubah izin sendiri.', 'You cannot change your own permissions.')}</p>}
      {!canWrite && !isSelf && !user.isPrimarySuperAdmin && <p className="mt-3 text-sm text-slate-600">{tr('Hanya Super Admin yang dapat mengubah izin.', 'Only a Super Admin can change permissions.')}</p>}
      {!locked && held.length > 0 && (
        <div className="mt-4">
          <button type="button" className="btn btn-primary" disabled={busy || !dirty} onClick={save}>{busy ? tr('Menyimpan…', 'Saving…') : tr('Simpan izin', 'Save permissions')}</button>
        </div>
      )}
    </Card>
  )
}
