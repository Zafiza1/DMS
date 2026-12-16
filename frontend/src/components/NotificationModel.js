/** Where a notification leads (T-010). Returns null when the entity has no screen. */
export function notificationLink(n) {
  if (!n?.entityId) return null
  switch (n.entityType) {
    case 'request': return `/requests/${n.entityId}`
    case 'plan': return `/plans/${n.entityId}`
    case 'plan_change': return n.data?.plan_id ? `/plans/${n.data.plan_id}` : null
    default: return null
  }
}

/** Badge text: nothing for zero, "99+" above 99. */
export function badgeText(count) {
  if (!count || count < 1) return ''
  return count > 99 ? '99+' : String(count)
}
