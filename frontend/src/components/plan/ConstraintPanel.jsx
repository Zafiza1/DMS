import { violationTitle } from '../../labels'
import { capacityLines } from './cylinderModel'
import Icon from '../Icon'
import { Badge } from '../ui'
import { tr } from '../../i18n'

/**
 * SCR-03 constraint check (FR-013/014, D-02). Shows the server's findings for the saved draft —
 * the authority — and says plainly when the screen has changes the check has not seen yet.
 */
export default function ConstraintPanel({ validation, dirty, saved, checking, onRecheck }) {
  const errors = validation?.errors ?? 0
  const warnings = validation?.warnings ?? 0

  return (
    <section aria-labelledby="constraints-heading" className="card p-3 text-[13px]">
      <div className="mb-1 flex items-center justify-between gap-2">
        <h2 id="constraints-heading" className="font-semibold text-slate-900">{tr('Pengecekan rencana', 'Plan check')}</h2>
        {saved && (
          <button type="button" onClick={onRecheck} disabled={dirty || checking} className="btn btn-ghost btn-sm">
            <Icon name="refresh" className="size-3.5" />{checking ? tr('Memeriksa…', 'Checking…') : tr('Cek ulang', 'Re-check')}
          </button>
        )}
      </div>
      <div aria-live="polite" className="mb-2 last:mb-0">
        {!saved && <p className="rounded-lg bg-slate-50 px-3 py-2 text-slate-600">{tr('Kapasitas dan jadwal dicek saat Anda menyimpan draf.', 'Capacity and schedule are checked when you save the draft.')}</p>}
        {saved && dirty && <p className="rounded-lg bg-amber-50 px-3 py-2 text-amber-800">{tr('Ada perubahan belum disimpan — simpan draf untuk mengeceknya.', 'You have unsaved changes — save the draft to check them.')}</p>}
        {saved && !dirty && validation && (
          errors === 0 && warnings === 0
            ? <p className="flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 font-medium text-emerald-800"><Icon name="checkCircle" />{tr('Semua aman — tidak ditemukan masalah', 'All clear — no problems found')}</p>
            : <p className="flex flex-wrap gap-1.5">{errors > 0 && <Badge tone="red">{tr(`${errors} kesalahan — wajib diperbaiki`, `${errors} error(s) — must fix`)}</Badge>}{warnings > 0 && <Badge tone="amber">{tr(`${warnings} peringatan — tinjau`, `${warnings} warning(s) — review`)}</Badge>}</p>
        )}
      </div>

      {validation && <ViolationList violations={validation.violations} />}

    </section>
  )
}

/** Findings as a list with a readable title; `compact` for inline use next to a trip or shipment. */
export function ViolationList({ violations, compact = false }) {
  if (!violations?.length) return null
  // The engine can report the same finding from two angles (e.g. both bookings); show it once.
  const seen = new Set()
  const unique = violations.filter((v) => {
    const key = `${v.code}|${v.entity?.code}|${v.message}`
    if (seen.has(key)) return false
    seen.add(key)
    return true
  })
  return (
    <ul className={compact ? 'mt-1 space-y-1' : 'space-y-2'}>
      {unique.map((v, i) => {
        const error = v.severity === 'error'
        return (
          <li key={`${v.code}-${v.entity?.code}-${i}`}
            className={`flex gap-2 rounded-lg px-3 py-2 text-xs ${error ? 'bg-red-50 text-red-900' : 'bg-amber-50 text-amber-900'}`}>
            <Icon name={error ? 'xCircle' : 'alert'} className={`mt-px size-3.5 ${error ? 'text-red-500' : 'text-amber-500'}`} />
            <span>
              <span className="font-semibold">{violationTitle(v.code)}</span>
              {!compact && v.entity?.code && <span className="font-mono text-slate-500"> · {v.entity.code}</span>}
              <span className="block opacity-90">{v.message}</span>
              {capacityLines(v).length > 0 && <span className="block font-medium">{capacityLines(v).join(' · ')}</span>}
            </span>
          </li>
        )
      })}
    </ul>
  )
}
