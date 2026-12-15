/** Live-region role of a banner: errors interrupt (alert), everything else waits its turn (status). */
export const bannerRole = (tone) => (tone === 'error' ? 'alert' : 'status')

/** Id of the element holding a field's error, for `aria-describedby`. */
export const errorId = (fieldId) => `${fieldId}-error`

/** First message of a field in a Laravel-style `{field: [messages]}` map. */
export function firstError(errors, field) {
  const v = errors?.[field]
  return Array.isArray(v) ? v[0] : v
}
