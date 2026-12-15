import { describe, expect, it } from 'vitest'
import {
  changeActions, changeStatus, describeChange, describeRoleDiff, diffRoles, goLiveShortfalls, needsFourEyes, passwordError, reasonError,
  roleName, shortfallText, warningNotices,
} from './AdminModel'

describe('role diff and four-eyes', () => {
  it('computes add and remove in role order', () => {
    expect(diffRoles(['supervisor', 'manager'], ['supervisor', 'dist_admin', 'driver'])).toEqual({ add: ['dist_admin', 'driver'], remove: ['manager'] })
  })

  it('needs a second person for any change touching Manager or Super Admin, in either direction', () => {
    expect(needsFourEyes(['supervisor'], { add: ['manager'] })).toBe(true)
    expect(needsFourEyes(['super_admin'], { remove: ['super_admin'] })).toBe(true)
    expect(needsFourEyes(['manager'], { add: ['supervisor'] })).toBe(true) // target already holds a privileged role
    expect(needsFourEyes(['supervisor'], { add: ['dist_admin'], remove: ['supervisor'] })).toBe(false)
  })

  it('labels roles for people, not codes', () => {
    expect(roleName('dist_admin')).toBe('Admin')
    expect(describeRoleDiff({ add: ['supervisor'], remove: ['manager'] })).toBe('Tambah: Supervisor. Cabut: Manager')
  })
})

describe('describeChange', () => {
  it('names each change type, including reactivation', () => {
    expect(describeChange({ changeType: 'roles', addRoles: ['manager'], removeRoles: [] })).toBe('+ Manager')
    expect(describeChange({ changeType: 'credentials', fields: ['email', 'password'] })).toBe('Ubah email dan kata sandi')
    expect(describeChange({ changeType: 'deactivate' })).toBe('Nonaktifkan pengguna')
    expect(describeChange({ changeType: 'reactivate' })).toBe('Aktifkan kembali pengguna')
  })
})

describe('changeActions (separation of duties in the UI)', () => {
  const base = { status: 'pending', isExpired: false, requestedBy: 'a', targetUserId: 't' }
  const sa = (id) => ({ id, roles: ['super_admin'] })

  it('lets another Super Admin or a Manager decide', () => {
    expect(changeActions(base, sa('b')).canDecide).toBe(true)
    expect(changeActions(base, { id: 'm', roles: ['manager'] }).canDecide).toBe(true)
  })

  it('blocks the requester, with the reason, but lets them cancel', () => {
    const r = changeActions(base, sa('a'))
    expect(r.canDecide).toBe(false)
    expect(r.decideBlockedReason).toBe('Anda yang mengajukan; Super Admin lain harus mengonfirmasi.')
    expect(r.canCancel).toBe(true)
  })

  it('blocks the target of the change', () => {
    const r = changeActions(base, sa('t'))
    expect(r.canDecide).toBe(false)
    expect(r.decideBlockedReason).toBe('Anda tidak dapat mengubah peran sendiri.')
  })

  it('blocks users without a privileged role and offers nothing on a finished or expired change', () => {
    expect(changeActions(base, { id: 'x', roles: ['supervisor'] }).canDecide).toBe(false)
    expect(changeActions({ ...base, status: 'applied' }, sa('b')).pending).toBe(false)
    expect(changeActions({ ...base, isExpired: true }, sa('b')).canDecide).toBe(false)
  })

  it('shows a pending change past its expiry as expired', () => {
    expect(changeStatus({ status: 'pending', isExpired: true }).label).toBe('Kedaluwarsa')
    expect(changeStatus({ status: 'pending' }).label).toBe('Menunggu konfirmasi')
  })
})

describe('setup-mode warnings (INT-02)', () => {
  it('renders by severity with role labels, not raw codes, and says it is not a block', () => {
    const [n] = warningNotices([{ code: 'LAST_PRIVILEGED_ROLE', severity: 'warning', message: 'x (peran: manager, super_admin)', roles: ['manager', 'super_admin'] }])
    expect(n.tone).toBe('warning')
    expect(n.roles).toEqual(['Manager', 'Super Admin'])
    expect(n.text).not.toContain('manager,')
    expect(n.title).toContain('tetap diproses')
  })

  it('keeps the server text for other warnings', () => {
    expect(warningNotices([{ code: 'OTHER', severity: 'warning', message: 'Teks server' }])[0].text).toBe('Teks server')
    expect(warningNotices(undefined)).toEqual([])
  })
})

describe('go-live banner', () => {
  it('flags fewer than two Managers or Super Admins', () => {
    expect(goLiveShortfalls({ managers: 1, superAdmins: 2 })).toEqual([{ role: 'manager', count: 1 }])
    expect(goLiveShortfalls({ managers: 2, superAdmins: 2 })).toEqual([])
    expect(shortfallText({ role: 'manager', count: 1 })).toBe('Hanya 1 akun Manager aktif. Persetujuan rencana dan perubahan peran butuh minimal 2.')
    expect(shortfallText({ role: 'super_admin', count: 0 })).toContain('Tidak ada akun Super Admin')
  })
})

describe('form checks', () => {
  it('asks for a reason of the right length', () => {
    expect(reasonError('  abc ', 5)).toBe('Alasan minimal 5 karakter.')
    expect(reasonError('alasan panjang', 10)).toBeNull()
  })

  it('checks the new password before sending', () => {
    expect(passwordError({ current: '', next: 'x', confirm: 'x' })).toHaveProperty('current_password')
    expect(passwordError({ current: 'a', next: 'short', confirm: 'short' })).toHaveProperty('password')
    expect(passwordError({ current: 'samesamesame', next: 'samesamesame', confirm: 'samesamesame' })).toHaveProperty('password')
    expect(passwordError({ current: 'a', next: 'longenoughpassword', confirm: 'different' })).toHaveProperty('password_confirmation')
    expect(passwordError({ current: 'a', next: 'longenoughpassword', confirm: 'longenoughpassword' })).toBeNull()
  })
})
