import { api } from './client'

/** Work orders (SPK) of approved trips, the crew chosen on them, and who is present today. */
export const listWorkOrders = (query) => api(`/work-orders?${query}`)
export const getWorkOrder = (id) => api(`/work-orders/${id}`)
export const getCrewOptions = (id) => api(`/work-orders/${id}/crew-options`)
export const saveCrew = (id, body) => api(`/work-orders/${id}/crew`, { method: 'PUT', body })
export const getAttendance = () => api('/attendance')
export const markAttendance = (crewMemberId, present) => api(`/attendance/${crewMemberId}`, { method: 'PUT', body: { present } })
