import { tr } from '../i18n'
import { api, getToken, languageHeader } from './client'
import { openBlob } from './openBlob'

/** Request intake API (API-SPEC 5.1). Bodies are snake_case, responses camelCase. */

export const listRequestTypes = () => api('/request-types')
/** Active departments `{data: [{id, code, name}]}` for the requesting department and the list filter. */
/** Items of the ERP by code or name: `{ok, items[{code, name, uom}]}` or `{ok: false, error}`. */
export const searchErpItems = (words) => api(`/requests/erp-items?search=${encodeURIComponent(words)}`).then((r) => r.data)
export const listDepartments = () => api('/departments').then((r) => r.data)
/** Log of request steps, newest first; `params` = query string (request, q, action, from, to, cursor). */
export const listRequestHistory = (params) => api(`/requests/history?${params}`)
export const getRequest = (id) => api(`/requests/${id}`)
export const createRequest = (body) => api('/requests', { method: 'POST', body })
export const updateRequest = (id, body) => api(`/requests/${id}`, { method: 'PATCH', body })
export const submitRequest = (id) => api(`/requests/${id}/submit`, { method: 'POST' })
/** What was delivered per line and trip, the proof and the follow-up requests. */
export const getRequestDelivery = (id) => api(`/requests/${id}/delivery`)
export const closeRequest = (id, body) => api(`/requests/${id}/close`, { method: 'POST', body })
export const cancelRequest = (id, note) => api(`/requests/${id}/cancel`, { method: 'POST', body: { note } })
/** Supervisor / Manager decision. `cargo` carries the CR-0002 corrections (`cargo_weight_kg`, ...). */
export const validateRequest = (id, body) => api(`/requests/${id}/validate`, { method: 'POST', body })
export const listRequestWarnings = (id) => api(`/requests/${id}/warnings`)
export const dismissWarning = (id, code) => api(`/requests/${id}/warnings/${code}/dismiss`, { method: 'POST' })

/** Evidence or other file on a draft or revision request (PDF/JPEG/PNG/WebP, 10 MB, 5 per request). */
export function uploadAttachment(id, file, purpose = 'evidence') {
  const formData = new FormData()
  formData.append('file', file)
  formData.append('purpose', purpose)
  return api(`/requests/${id}/attachments`, { method: 'POST', formData })
}

/** A photo or signature of a trip, opened like an attachment. */
export const openEvidence = (tripId, id) => openAttachment({ downloadUrl: `/api/v1/trips/${tripId}/evidence/${id}`, fileName: tr('bukti', 'proof') })

/** The download route needs the bearer token, so a plain link would 401: fetch and open the blob. */
export async function openAttachment(attachment) {
  const res = await fetch(attachment.downloadUrl, { headers: { ...languageHeader(), Authorization: `Bearer ${getToken()}` } })
  if (!res.ok) throw new Error(tr('Lampiran tidak dapat diunduh.', 'The attachment could not be downloaded.'))
  openBlob(await res.blob(), attachment.fileName || tr('lampiran', 'attachment'))
}
