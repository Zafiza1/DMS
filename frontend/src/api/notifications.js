import { api } from './client'
import { buildQuery } from './admin'

/** In-app notifications of the signed-in user (T-010). Responses are camelCase; the list is paginated. */

export const listNotifications = (params) => api(`/notifications${buildQuery(params)}`)
export const getUnreadCount = () => api('/notifications/unread-count')
export const markNotificationRead = (id) => api(`/notifications/${id}/read`, { method: 'POST' })
export const markAllNotificationsRead = () => api('/notifications/read-all', { method: 'POST' })
