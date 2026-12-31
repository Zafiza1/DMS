import { formatDateTime } from '../format'
import { tr } from '../i18n'

/** Names of the driver (or of everybody else) on a trip. */
export const crewNames = (crew, driver) => crew.filter((c) => (c.role === 'driver') === driver).map((c) => c.name).join(', ')

/** Hours and minutes in the time of the operation. */
export const timeOf = (iso) => (iso ? formatDateTime(iso, { timeStyle: 'short', timeZone: 'Asia/Jakarta' }) : '—')

export const presenceText = (row) => {
  if (row.source === 'app') return tr(`Aplikasi lapangan, ${timeOf(row.at)}`, `Field app, ${timeOf(row.at)}`)
  if (row.source === 'office') return tr(`Dicatat ${row.by || 'kantor'}, ${timeOf(row.at)}`, `Recorded by ${row.by || 'the office'}, ${timeOf(row.at)}`)
  return row.hasLogin ? tr('Belum membuka aplikasi hari ini', 'Has not opened the app today') : tr('Belum punya akun aplikasi', 'Has no app account')
}
