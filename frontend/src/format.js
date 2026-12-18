import { locale } from './i18n'

/** Date formatting used across screens: "8 Des 2026, 09.05" / "8 Dec 2026, 09:05" (day first, 24-hour clock, browser time zone). */

export function formatDateTime(iso, options = { dateStyle: 'medium', timeStyle: 'short' }) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString(locale(), options)
}

export function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString(locale(), { dateStyle: 'medium' })
}
