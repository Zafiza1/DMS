import { afterEach, describe, expect, it, vi } from 'vitest'
import { buildQuery, changeRoles, changePassword, isPendingConfirmation } from './admin'
import { api } from './client'

afterEach(() => vi.unstubAllGlobals())

function stubFetch(status, body) {
  const calls = []
  vi.stubGlobal('localStorage', { getItem: () => 'tok', setItem() {}, removeItem() {} })
  vi.stubGlobal('fetch', async (url, init) => {
    calls.push({ url, init })
    return { ok: status < 400, status, json: async () => body }
  })
  return calls
}

describe('buildQuery', () => {
  it('skips empty values and encodes the rest', () => {
    expect(buildQuery({ q: 'a b', role: '', active: undefined, limit: 25 })).toBe('?q=a+b&limit=25')
    expect(buildQuery({})).toBe('')
  })
})

describe('role administration calls', () => {
  it('posts role changes with add, remove and reason', async () => {
    const calls = stubFetch(202, { changeId: 'c1', status: 'pending_confirmation' })
    const res = await changeRoles('u1', { add: ['manager'], reason: 'pengganti cuti' })
    expect(calls[0].url).toBe('/api/v1/admin/users/u1/roles')
    expect(JSON.parse(calls[0].init.body)).toEqual({ add: ['manager'], remove: [], reason: 'pengganti cuti' })
    expect(isPendingConfirmation(res)).toBe(true)
  })

  it('treats an applied answer as not pending', () => {
    expect(isPendingConfirmation({ status: 'applied' })).toBe(false)
    expect(isPendingConfirmation(undefined)).toBe(false)
  })

  it('sends snake_case password fields', async () => {
    const calls = stubFetch(200, { message: 'ok', user: {} })
    await changePassword({ currentPassword: 'old', password: 'new-long-password' })
    expect(JSON.parse(calls[0].init.body)).toEqual({ current_password: 'old', password: 'new-long-password' })
  })
})

describe('error envelope on the thrown error', () => {
  it('exposes code, issue, correlation id and the Indonesian message', async () => {
    stubFetch(403, { error: { code: 'SOD_OWN_ROLE', message: 'Anda tidak dapat mengubah peran sendiri', details: [{ issue: 'SELF' }], correlationId: 'c-7' } })
    const err = await api('/x').catch((e) => e)
    expect(err.code).toBe('SOD_OWN_ROLE')
    expect(err.issue).toBe('SELF')
    expect(err.correlationId).toBe('c-7')
    expect(err.message).toBe('Anda tidak dapat mengubah peran sendiri')
  })

  it('sends a user who must change the password to the change screen', async () => {
    stubFetch(403, { error: { code: 'PASSWORD_CHANGE_REQUIRED', message: 'Ganti kata sandi dulu' } })
    const loc = { pathname: '/queue', href: '' }
    vi.stubGlobal('window', { location: loc })
    await api('/x').catch(() => {})
    expect(loc.href).toBe('/change-password')
  })
})
