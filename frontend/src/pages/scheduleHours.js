import { toLocalInput } from '../components/plan/planModel'
import { tr } from '../i18n'

/** "14.00–15.00" in WIB; without a return time the end stays open, without a departure there is no label. */
export function hoursLabel(entry) {
  const clock = (iso) => toLocalInput(iso).slice(11).replace(':', '.')
  if (!entry.departAt) return entry.shift ? `Shift ${entry.shift}` : tr('Jam belum diisi', 'No time set')
  return `${clock(entry.departAt)}–${entry.returnAt ? clock(entry.returnAt) : '?'}`
}
