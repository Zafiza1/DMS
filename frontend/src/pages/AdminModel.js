/** Pure rules of the role administration screens (SCR-17, SCR-18). The server stays the authority on every one of them. */

export const ROLES = [
  { code: 'super_admin', label: 'Super Admin', group: 'web', privileged: true },
  { code: 'manager', label: 'Manager', group: 'web', privileged: true },
  { code: 'supervisor', label: 'Supervisor', group: 'web', privileged: false },
  { code: 'dist_admin', label: 'Admin', group: 'web', privileged: false },
  { code: 'driver', label: 'Supir', group: 'field', privileged: false },
  { code: 'helper', label: 'Kernet', group: 'field', privileged: false },
]

export const roleName = (code) => ROLES.find((r) => r.code === code)?.label || code
export const isPrivilegedRole = (code) => ROLES.some((r) => r.code === code && r.privileged)
export const holdsPrivileged = (roles = []) => roles.some(isPrivilegedRole)

/** Minimum reason length asked on SCR-18 step 1 (design); the API itself needs 5 (`NOTE_REQUIRED`). */
/** Mirrors the server default `admin.four_eyes` (APR-0018: off, changes apply at once). */
export const FOUR_EYES_ENABLED = false

export const FOUR_EYES_REASON_MIN = 10
export const REASON_MIN = 5

/** Roles to add and to remove to get from `current` to `selected` (order of ROLES). */
export function diffRoles(current = [], selected = []) {
  return {
    add: ROLES.map((r) => r.code).filter((c) => selected.includes(c) && !current.includes(c)),
    remove: ROLES.map((r) => r.code).filter((c) => current.includes(c) && !selected.includes(c)),
  }
}

/** Mirrors the server rule (API-SPEC 5.9): any change on a target who holds or would receive Super Admin or Manager needs a second person. */
export function needsFourEyes(current = [], { add = [], remove = [] } = {}) {
  return holdsPrivileged(current) || holdsPrivileged(add) || holdsPrivileged(remove)
}

const list = (codes) => codes.map(roleName).join(', ')

/** "Tambah: Supervisor. Cabut: Manager." */
export function describeRoleDiff({ add = [], remove = [] }) {
  return [add.length ? `Tambah: ${list(add)}` : null, remove.length ? `Cabut: ${list(remove)}` : null].filter(Boolean).join('. ')
}

/** Short action text of a role-change item: "+ Manager", "Nonaktifkan", ... */
export function describeChange(change) {
  switch (change?.changeType) {
    case 'roles': {
      const parts = [...(change.addRoles || []).map((c) => `+ ${roleName(c)}`), ...(change.removeRoles || []).map((c) => `- ${roleName(c)}`)]
      return parts.join(', ') || 'Ubah peran'
    }
    case 'credentials': {
      const names = { email: 'email', password: 'kata sandi' }
      const f = (change.fields || []).map((x) => names[x] || x)
      return f.length ? `Ubah ${f.join(' dan ')}` : 'Ubah kredensial'
    }
    case 'deactivate': return 'Nonaktifkan pengguna'
    case 'reactivate': return 'Aktifkan kembali pengguna'
    default: return 'Perubahan akun'
  }
}

export const CHANGE_STATUS = {
  pending: { label: 'Menunggu konfirmasi', tone: 'amber' },
  applied: { label: 'Diterapkan', tone: 'emerald' },
  rejected: { label: 'Ditolak', tone: 'red' },
  cancelled: { label: 'Dibatalkan', tone: 'slate' },
  expired: { label: 'Kedaluwarsa', tone: 'gray' },
}

/** Effective status label: a pending change past its expiry shows as "Kedaluwarsa" before the hourly job marks it. */
export function changeStatus(change) {
  if (change?.status === 'pending' && change.isExpired) return { ...CHANGE_STATUS.expired, key: 'expired' }
  return { ...(CHANGE_STATUS[change?.status] || { label: change?.status || '-', tone: 'slate' }), key: change?.status }
}

/**
 * What the current user may do with a change. Hides/disables for the requester and the target (SCR-18); the server
 * answers 403 `CONFIRMATION_SAME_USER` / `SOD_OWN_ROLE` regardless.
 */
export function changeActions(change, me) {
  const pending = change?.status === 'pending' && !change.isExpired
  const privilegedMe = (me?.roles || []).some((r) => r === 'super_admin' || r === 'manager')
  const isRequester = !!me && change?.requestedBy === me.id
  const isTarget = !!me && change?.targetUserId === me.id
  let reason = null
  if (!pending) reason = null
  else if (isRequester) reason = 'Anda yang mengajukan; Super Admin lain harus mengonfirmasi.'
  else if (isTarget) reason = 'Anda tidak dapat mengubah peran sendiri.'
  else if (!privilegedMe) reason = 'Hanya Super Admin atau Manager yang dapat mengonfirmasi.'
  return {
    pending,
    canDecide: pending && reason === null,
    decideBlockedReason: pending ? reason : null,
    canCancel: pending && isRequester,
  }
}

/**
 * Setup-mode warnings of a 200/202 answer (QA INT-02). Rendered by `severity`, never as a block, and with role
 * labels instead of the raw codes the server text carries.
 */
export function warningNotices(warnings = []) {
  return warnings.map((w) => ({
    tone: w.severity === 'error' ? 'error' : 'warning',
    code: w.code,
    roles: (w.roles || []).map(roleName),
    title: w.code === 'LAST_PRIVILEGED_ROLE' ? 'Peringatan: perubahan tetap diproses' : 'Peringatan',
    text: w.code === 'LAST_PRIVILEGED_ROLE'
      ? 'Ini hanya peringatan masa penyiapan, bukan penolakan. Sebelum go-live harus ada minimal 2 Super Admin dan 2 Manager aktif.'
      : w.message,
  }))
}

/** Go-live banner: fewer than two active Managers or two active Super Admins (OQ-11). Counts are of active users. */
export function goLiveShortfalls({ managers, superAdmins }) {
  const out = []
  if (managers < 2) out.push({ role: 'manager', count: managers })
  if (superAdmins < 2) out.push({ role: 'super_admin', count: superAdmins })
  return out
}

export function shortfallText({ role, count }) {
  const n = count === 0 ? 'Tidak ada' : `Hanya ${count}`
  return `${n} akun ${roleName(role)} aktif. Persetujuan rencana dan perubahan peran butuh minimal 2.`
}

/** Client-side check of a typed reason. Returns an Indonesian message or null. */
export function reasonError(reason, min) {
  return (reason || '').trim().length < min ? `Alasan minimal ${min} karakter.` : null
}

/** Password rules the server enforces (12+ chars, different from the current one); the server message wins on submit. */
export function passwordError({ current, next, confirm }) {
  if (!current) return { current_password: 'Isi kata sandi saat ini.' }
  if (next.length < 12) return { password: 'Kata sandi baru minimal 12 karakter.' }
  if (next === current) return { password: 'Kata sandi baru harus berbeda dari yang sekarang.' }
  if (next !== confirm) return { password_confirmation: 'Konfirmasi tidak sama dengan kata sandi baru.' }
  return null
}
