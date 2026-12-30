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
  async function request(path, { method = 'GET', body, form, session } = {}) {
    const s = session === undefined ? await store.get('session', 'current') : session
    const headers = { Accept: 'application/json', 'X-Client-Version': CLIENT_VERSION }
    if (s?.token) headers.Authorization = `Bearer ${s.token}`
    if (s?.deviceId) headers['X-Device-Id'] = s.deviceId
    if (body !== undefined) headers['Content-Type'] = 'application/json' // a FormData body sets its own multipart boundary
    let res
    try {
      res = await fetchFn(`${API_BASE}${path}`, {
        method,
        headers,
        cache: 'no-store',
        body: form ?? (body === undefined ? undefined : JSON.stringify(body)),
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
    changePassword: (payload) => request('/field/change-password', { method: 'POST', body: payload }),
    postBatch: (events) => request('/field/events/batch', { method: 'POST', body: { sentAt: new Date().toISOString(), events } }),
    postDiscards: (discards) => request('/field/events/discards', { method: 'POST', body: { discards } }),
    getSession: () => request('/field/session'),
    getTrips: (since) => request(`/field/trips${since ? `?since=${encodeURIComponent(since)}` : ''}`),
    getTrip: (id) => request(`/field/trips/${encodeURIComponent(id)}`),
    // Review of events a Supervisor uploaded for the caller (PC-10), decided at the next login.
    getReviews: () => request('/field/event-reviews?status=pending'),
    confirmReview: (id) => request(`/field/event-reviews/${encodeURIComponent(id)}/confirm`, { method: 'POST', body: {} }),
    disputeReview: (id, reason) => request(`/field/event-reviews/${encodeURIComponent(id)}/dispute`, { method: 'POST', body: { reason } }),
    // Supervisor assist on a shared phone (ADR-0006 D10). `assist` is `{token, deviceId}` of the assist session.
    assistIssue: (payload) => request('/auth/field-assist', { method: 'POST', body: payload, session: null }),
    assistUpload: (assist, body) => request('/field/assist/upload-queue', { method: 'POST', body: { sentAt: new Date().toISOString(), ...body }, session: assist }),
    assistWipe: (assist, body) => request('/field/assist/wipe-confirmation', { method: 'POST', body, session: assist }),
    /** Photo or signature (ADR-0006 D7); idempotent by `clientUploadId`. Answers `{uploadId, size}`. */
    upload: ({ clientUploadId, tripId, stopId, kind, capturedAt, bytes, type }) => {
      const form = new FormData()
      form.append('client_upload_id', clientUploadId)
      form.append('trip_id', tripId)
      form.append('stop_id', stopId)
      form.append('kind', kind)
      if (capturedAt) form.append('captured_at', capturedAt)
      form.append('file', new Blob([bytes], { type }), kind === 'signature' ? 'tanda-tangan.png' : 'foto.jpg')
      return request('/field/uploads', { method: 'POST', form })
    },
  }
}
