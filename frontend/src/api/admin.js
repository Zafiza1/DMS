import { api } from './client'

/** Role administration API (API-SPEC 5.9) and the password change it forces (APR-0012). */

/** Query string without empty values. */
export function buildQuery(params = {}) {
  const q = new URLSearchParams()
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') q.set(k, String(v))
  })
  const s = q.toString()
  return s ? `?${s}` : ''
}

/** The 202 answer of a change that needs a second person (four-eyes) instead of being applied. */
export const isPendingConfirmation = (res) => res?.status === 'pending_confirmation'

export const listUsers = (params) => api(`/admin/users${buildQuery(params)}`)
export const getUser = (id) => api(`/admin/users/${id}`)
export const createUser = (body) => api('/admin/users', { method: 'POST', body })
export const updateUser = (id, body) => api(`/admin/users/${id}`, { method: 'PATCH', body })
export const listRoles = () => api('/admin/roles')
/** APR-0018: the full permission list the user should hold (applies at once). */
export const setPermissions = (id, permissions) => api(`/admin/users/${id}/permissions`, { method: 'PUT', body: { permissions } })
export const changeRoles = (id, { add = [], remove = [], reason }) => api(`/admin/users/${id}/roles`, { method: 'POST', body: { add, remove, reason } })
export const listRoleChanges = (params) => api(`/admin/role-changes${buildQuery(params)}`)
export const confirmChange = (id) => api(`/admin/role-changes/${id}/confirm`, { method: 'POST' })
export const rejectChange = (id) => api(`/admin/role-changes/${id}/reject`, { method: 'POST' })
export const cancelChange = (id) => api(`/admin/role-changes/${id}/cancel`, { method: 'POST' })
export const changePassword = ({ currentPassword, password }) => api('/auth/change-password', { method: 'POST', body: { current_password: currentPassword, password } })
