import { useState } from 'react'
import { formatDate } from '../format'
import { tr } from '../i18n'

/** Single-series daily columns with a hover/focus tooltip and a table view. */
export default function DailyChart({ bars, label, loading }) {
  const [hover, setHover] = useState(null)
  if (loading) return <p className="text-sm text-slate-500">{tr('Memuat…', 'Loading…')}</p>
  if (!bars.rows.length) return <p className="text-sm text-slate-500">{tr('Tidak ada data.', 'No data.')}</p>
  const active = hover != null ? bars.rows[hover] : null

  return (
    <div>
      <div className="mb-2 h-5 text-xs text-slate-600" aria-live="polite">
        {active ? <><span className="font-medium text-slate-900">{formatDate(active.date)}</span> · {label}: <span className="font-semibold tabular-nums">{active.value}</span></> : <span className="text-slate-500">{tr(`Arahkan ke batang untuk melihat nilai · maks ${bars.max}`, `Hover a bar to see its value · max ${bars.max}`)}</span>}
      </div>
      <div className="relative h-44 border-b border-line" onMouseLeave={() => setHover(null)}>
        <div className="flex h-full items-end gap-[2px]">
          {bars.rows.map((r, i) => (
            <button key={r.date} type="button" className="group flex h-full min-w-0 flex-1 items-end focus:outline-none"
              aria-label={`${formatDate(r.date)}: ${r.value}`} onMouseEnter={() => setHover(i)} onFocus={() => setHover(i)} onBlur={() => setHover(null)}>
              <span className={`block w-full rounded-t-[4px] ${hover === i ? 'bg-blue-800' : 'bg-blue-600'} group-focus-visible:ring-2 group-focus-visible:ring-blue-300`}
                style={{ height: r.value ? `max(${r.share * 100}%, 2px)` : '0' }} />
            </button>
          ))}
        </div>
      </div>
      <div className="mt-1 flex justify-between text-xs text-slate-500 tabular-nums">
        <span>{formatDate(bars.rows[0].date)}</span><span>{formatDate(bars.rows[bars.rows.length - 1].date)}</span>
      </div>
      <details className="mt-3 text-sm">
        <summary className="cursor-pointer text-xs font-medium text-blue-600 hover:text-blue-800">{tr('Lihat sebagai tabel', 'View as table')}</summary>
        <div className="mt-2 max-h-56 overflow-y-auto">
          <table className="w-full text-xs">
            <thead><tr className="text-left text-slate-500"><th className="py-1 font-medium">{tr('Tanggal', 'Date')}</th><th className="py-1 text-right font-medium">{label}</th></tr></thead>
            <tbody>{bars.rows.map((r) => <tr key={r.date} className="border-t border-line"><td className="py-1">{formatDate(r.date)}</td><td className="py-1 text-right tabular-nums">{r.value}</td></tr>)}</tbody>
          </table>
        </div>
      </details>
    </div>
  )
}
