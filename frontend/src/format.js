import { locale } from './i18n'

/** Date formatting used across screens: "8 Des 2026, 09.05" / "8 Dec 2026, 09:05" (day first, 24-hour clock, browser time zone). */

export function formatDateTime(iso, options = { dateStyle: 'medium', timeStyle: 'short' }) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString(locale(), options)
}

/**
 * Quantity as people read it: the API sends decimals as strings ("10.000"), which in Indonesian reads as ten thousand.
 * "10.000" → "10", "1500.5" → "1.500,5" (ID) / "1,500.5" (EN); at most three decimals; empty → "—".
 */
export function formatQty(value) {
  if (value === null || value === undefined || value === '') return '—'
  const n = Number(value)
  return Number.isFinite(n) ? n.toLocaleString(locale(), { maximumFractionDigits: 3 }) : String(value)
}

export function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString(locale(), { dateStyle: 'medium' })
}
