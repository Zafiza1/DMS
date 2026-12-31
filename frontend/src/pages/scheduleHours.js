import { toLocalInput } from '../components/plan/planModel'
import { tr } from '../i18n'

/** WIB calendar date of a moment. */
const dateOf = (iso) => toLocalInput(iso).slice(0, 10)

/** On a trip over several `day`s each day shows its own part: "08.00 →", "→", "→ 21.50". "14.00–15.00" in WIB; without a return time the end stays open, without a departure there is no label. */
export function hoursLabel(entry, day) {
  const clock = (iso) => toLocalInput(iso).slice(11).replace(':', '.')
  if (!entry.departAt) return tr('Jam belum diisi', 'No time set')
  if (day && entry.returnAt && dateOf(entry.departAt) !== dateOf(entry.returnAt)) {
    if (day === dateOf(entry.departAt)) return `${clock(entry.departAt)} →`
    return day === dateOf(entry.returnAt) ? `→ ${clock(entry.returnAt)}` : '→'
  }
  return `${clock(entry.departAt)}–${entry.returnAt ? clock(entry.returnAt) : '?'}`
}
