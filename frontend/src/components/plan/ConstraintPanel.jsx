import { violationTitle } from '../../labels'
import { capacityLines } from './cylinderModel'
import Icon from '../Icon'
import { Badge } from '../ui'
import { tr } from '../../i18n'

/**
 * SCR-03 constraint check (FR-013/014, D-02). Shows the server's findings for the saved draft —
 * the authority — and says plainly when the screen has changes the check has not seen yet.
 */
export default function ConstraintPanel({ validation, dirty, saved, checking, onRecheck, previews }) {
  const errors = validation?.errors ?? 0
  const warnings = validation?.warnings ?? 0

  return (
    <section aria-labelledby="constraints-heading" className="card p-5 text-sm">
      <div className="mb-1 flex items-center justify-between gap-2">
        <h2 id="constraints-heading" className="font-semibold text-slate-900">{tr('Pengecekan rencana', 'Plan check')}</h2>
        {saved && (
          <button type="button" onClick={onRecheck} disabled={dirty || checking} className="btn btn-ghost btn-sm">
            <Icon name="refresh" className="size-3.5" />{checking ? tr('Memeriksa…', 'Checking…') : tr('Cek ulang', 'Re-check')}
          </button>
        )}
      </div>
      <p className="mb-3 text-xs text-slate-500">{tr('Kapasitas, muatan, kru, jadwal, dan jumlah dicek setiap kali Anda menyimpan.', 'Capacity, cargo, crew, schedule and quantities are checked each time you save.')}</p>

      <div aria-live="polite" className="mb-3">
        {!saved && <p className="rounded-lg bg-slate-50 px-3 py-2 text-slate-600">{tr('Simpan draf untuk menjalankan pengecekan.', 'Save the draft to run the check.')}</p>}
        {saved && dirty && <p className="rounded-lg bg-amber-50 px-3 py-2 text-amber-800">{tr('Ada perubahan belum disimpan — simpan draf untuk mengeceknya.', 'You have unsaved changes — save the draft to check them.')}</p>}
        {saved && !dirty && validation && (
          errors === 0 && warnings === 0
            ? <p className="flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 font-medium text-emerald-800"><Icon name="checkCircle" />{tr('Semua aman — tidak ditemukan masalah', 'All clear — no problems found')}</p>
            : <p className="flex flex-wrap gap-1.5">{errors > 0 && <Badge tone="red">{tr(`${errors} error — wajib diperbaiki`, `${errors} error(s) — must fix`)}</Badge>}{warnings > 0 && <Badge tone="amber">{tr(`${warnings} peringatan — tinjau`, `${warnings} warning(s) — review`)}</Badge>}</p>
        )}
      </div>

      {validation && <ViolationList violations={validation.violations} />}

      {previews?.length > 0 && (
        <div className="mt-4 border-t border-slate-100 pt-3">
          <h3 className="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">{tr('Perkiraan muatan (berat)', 'Estimated load (weight)')}</h3>
          <ul className="space-y-2.5">
            {previews.map((p) => {
              const pct = p.capacityKg ? Math.round((p.kg / p.capacityKg) * 100) : null
              const over = pct != null && pct > 100
              return (
                <li key={p.key} className="text-xs">
                  <div className="mb-1 flex justify-between gap-2">
                    <span className="font-medium text-slate-700">{p.label}</span>
                    <span className={over ? 'font-semibold text-red-700' : 'text-slate-500'}>
                      {p.capacityKg ? `${p.kg} / ${p.capacityKg} kg` : tr(`${p.kg} kg · belum ada kendaraan`, `${p.kg} kg · no vehicle yet`)}
                    </span>
                  </div>
                  {pct != null && (
                    <div className="h-1.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label={tr(`${pct}% dari kapasitas`, `${pct}% of capacity`)}>
                      <div className={`h-full rounded-full ${over ? 'bg-red-500' : pct > 85 ? 'bg-amber-500' : 'bg-emerald-500'}`} style={{ width: `${Math.min(pct, 100)}%` }} />
                    </div>
                  )}
                  {p.weightUnknown && <p className="mt-0.5 text-amber-700">{tr('Sebagian berat tidak diketahui', 'Some weights are unknown')}</p>}
                </li>
              )
            })}
          </ul>
          <p className="mt-2 text-xs text-slate-500">{tr('Perkiraan dari baris request. Berat, volume, dan luas dek dicek server; hasil pengecekan tersimpan yang berlaku.', 'Estimated from the request lines. Weight, volume and deck area are checked by the server; the saved check result is what counts.')}</p>
        </div>
      )}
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
