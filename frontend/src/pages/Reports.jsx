import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { Card, PageHeader, Segmented } from '../components/ui'
import { formatDate } from '../format'
import { PRIORITY, REQUEST_STATUS, TRIP_STATUS, VEHICLE_STATUS } from '../labels'
import { PERIODS, SERIES, breakdown, dailyBars, kpiTiles, periodRange } from './ReportsModel'

const labelsOf = (map) => Object.fromEntries(Object.entries(map).map(([k, v]) => [k, v.label]))

/**
 * Reports & analytics (FR-061 first cut, SCR-08): KPI tiles for the period, a daily series and breakdowns.
 * One measure per chart and a single hue, so no legend or second axis is needed; every chart has a table view.
 */
export default function Reports() {
  const [params, setParams] = useSearchParams()
  const days = params.get('days') || '30'
  const [series, setSeries] = useState('requests')
  const { from, to } = periodRange(days)

  const q = useQuery({ queryKey: ['reports', 'kpis', from, to], queryFn: () => api(`/reports/kpis?from=${from}&to=${to}`) })
  const data = q.data?.data
  const bars = dailyBars(data?.daily, series)
  const seriesLabel = SERIES.find((s) => s.value === series)?.label

  return (
    <div>
      <PageHeader title="Reports & analytics" description={`Kinerja distribusi ${formatDate(from)} – ${formatDate(to)}.`}
        actions={<Segmented label="Periode" value={days} onChange={(v) => setParams(v === '30' ? {} : { days: v }, { replace: true })} options={PERIODS.map((p) => [p.value, p.label])} />} />

      {q.isError && <p className="mb-4 text-sm text-red-600">Gagal memuat laporan.</p>}

      <section aria-label="KPI" className="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
        {(data ? kpiTiles(data) : [1, 2, 3, 4].map((k) => ({ key: k, label: 'Memuat…', value: '–' }))).map((k) => (
          <div key={k.key} className="kpi">
            <span className="block text-xs font-medium text-slate-500">{k.label}</span>
            <span className="mt-2 block text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{k.value}</span>
            {k.hint && <span className="mt-1 block text-xs text-slate-500">{k.hint}</span>}
          </div>
        ))}
      </section>

      <div className="grid gap-6 lg:grid-cols-3">
        <Card className="min-w-0 lg:col-span-2" title={`${seriesLabel} per hari`} description={data ? `Total ${bars.total.toLocaleString('id-ID')} dalam periode` : undefined}
          actions={<Segmented label="Metrik" value={series} onChange={setSeries} options={SERIES.map((s) => [s.value, s.label])} />}>
          <DailyChart bars={bars} label={seriesLabel} loading={q.isLoading} />
        </Card>

        <Card title="Request menurut tipe" description={data ? `${data.requests.total} request dibuat` : undefined}>
          <BarList rows={breakdown(data?.requests.byType)} empty={q.isLoading ? 'Memuat…' : 'Belum ada request.'} />
        </Card>

        <Card title="Request menurut prioritas">
          <BarList rows={breakdown(data?.requests.byPriority, labelsOf(PRIORITY))} empty={q.isLoading ? 'Memuat…' : 'Belum ada request.'} />
        </Card>

        <Card title="Request menurut status">
          <BarList rows={breakdown(data?.requests.byStatus, labelsOf(REQUEST_STATUS))} empty={q.isLoading ? 'Memuat…' : 'Belum ada request.'} />
        </Card>

        <Card title="Trip & armada" description={data ? `${data.trips.total} trip dalam periode` : undefined}>
          <h3 className="mb-2 text-xs font-medium uppercase tracking-wide text-slate-500">Trip menurut status</h3>
          <BarList rows={breakdown(data?.trips.byStatus, labelsOf(TRIP_STATUS))} empty={q.isLoading ? 'Memuat…' : 'Belum ada trip.'} />
          <h3 className="mb-2 mt-5 text-xs font-medium uppercase tracking-wide text-slate-500">Kendaraan saat ini</h3>
          <BarList rows={breakdown(data?.fleetNow, labelsOf(VEHICLE_STATUS))} empty={q.isLoading ? 'Memuat…' : 'Belum ada kendaraan.'} />
        </Card>
      </div>
    </div>
  )
}

/** Single-series daily columns with a hover/focus tooltip and a table view. */
function DailyChart({ bars, label, loading }) {
  const [hover, setHover] = useState(null)
  if (loading) return <p className="text-sm text-slate-500">Memuat…</p>
  if (!bars.rows.length) return <p className="text-sm text-slate-500">Tidak ada data.</p>
  const active = hover != null ? bars.rows[hover] : null

  return (
    <div>
      <div className="mb-2 h-5 text-xs text-slate-600" aria-live="polite">
        {active ? <><span className="font-medium text-slate-900">{formatDate(active.date)}</span> · {label}: <span className="font-semibold tabular-nums">{active.value}</span></> : <span className="text-slate-400">Arahkan ke batang untuk melihat nilai · maks {bars.max}</span>}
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
      <div className="mt-1 flex justify-between text-[11px] text-slate-400 tabular-nums">
        <span>{formatDate(bars.rows[0].date)}</span><span>{formatDate(bars.rows[bars.rows.length - 1].date)}</span>
      </div>
      <details className="mt-3 text-sm">
        <summary className="cursor-pointer text-xs font-medium text-blue-600 hover:text-blue-800">Lihat sebagai tabel</summary>
        <div className="mt-2 max-h-56 overflow-y-auto">
          <table className="w-full text-xs">
            <thead><tr className="text-left text-slate-500"><th className="py-1 font-medium">Tanggal</th><th className="py-1 text-right font-medium">{label}</th></tr></thead>
            <tbody>{bars.rows.map((r) => <tr key={r.date} className="border-t border-line"><td className="py-1">{formatDate(r.date)}</td><td className="py-1 text-right tabular-nums">{r.value}</td></tr>)}</tbody>
          </table>
        </div>
      </details>
    </div>
  )
}

/** Horizontal magnitude bars in one hue, value as text beside each bar. */
function BarList({ rows, empty }) {
  if (!rows.length) return <p className="text-sm text-slate-500">{empty}</p>
  return (
    <ul className="space-y-2.5">
      {rows.map((r) => (
        <li key={r.key}>
          <div className="flex items-center justify-between text-sm"><span className="truncate text-slate-600">{r.label}</span><span className="font-semibold text-slate-900 tabular-nums">{r.value}</span></div>
          <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><span className="block h-full rounded-full bg-blue-600" style={{ width: `${r.share * 100}%` }} /></div>
        </li>
      ))}
    </ul>
  )
}
