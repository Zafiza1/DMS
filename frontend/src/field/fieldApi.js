import { API_BASE, CLIENT_VERSION } from './constants'

export class FieldApiError extends Error {
  constructor(message, { status = 0, code, body, network = false } = {}) {
    super(message)
    this.status = status
    this.code = code
    this.body = body
    this.network = network
  }
}

/**
 * Field API client (own module: the office client keeps its token in localStorage and redirects to /login).
 * Every request is `cache: 'no-store'`; the token and X-Device-Id come from the session store.
 */
export function createFieldApi({ store, fetchFn = (...a) => globalThis.fetch(...a) }) {
  async function request(path, { method = 'GET', body, session } = {}) {
    const s = session === undefined ? await store.get('session', 'current') : session
    const headers = { Accept: 'application/json', 'X-Client-Version': CLIENT_VERSION }
    if (s?.token) headers.Authorization = `Bearer ${s.token}`
    if (s?.deviceId) headers['X-Device-Id'] = s.deviceId
    if (body !== undefined) headers['Content-Type'] = 'application/json'
    let res
    try {
      res = await fetchFn(`${API_BASE}${path}`, {
        method,
        headers,
        cache: 'no-store',
        body: body === undefined ? undefined : JSON.stringify(body),
      })
    } catch {
      throw new FieldApiError('Tidak ada koneksi', { network: true })
    }
    const data = await res.json().catch(() => ({}))
    if (!res.ok) {
      throw new FieldApiError(data?.error?.message || data?.message || `HTTP ${res.status}`, {
        status: res.status,
        code: data?.error?.code,
        body: data,
      })
    }
    return data
  }
  return {
    login: (payload) => request('/auth/field-login', { method: 'POST', body: payload, session: null }),
    logout: (session) => request('/auth/logout', { method: 'POST', session }),
    postBatch: (events) => request('/field/events/batch', { method: 'POST', body: { sentAt: new Date().toISOString(), events } }),
    postDiscards: (discards) => request('/field/events/discards', { method: 'POST', body: { discards } }),
    getSession: () => request('/field/session'),
    getTrips: (since) => request(`/field/trips${since ? `?since=${encodeURIComponent(since)}` : ''}`),
    getTrip: (id) => request(`/field/trips/${encodeURIComponent(id)}`),
  }
}
