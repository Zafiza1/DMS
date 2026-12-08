/** Date formatting used across screens: "8 Dec 2026, 09:05" (day first, 24-hour clock, browser time zone). */

export function formatDateTime(iso, options = { dateStyle: 'medium', timeStyle: 'short' }) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString('en-GB', options)
}

export function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString('en-GB', { dateStyle: 'medium' })
}
