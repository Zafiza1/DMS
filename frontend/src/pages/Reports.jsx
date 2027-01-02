import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import DailyChart from '../components/DailyChart'
import { Card, PageHeader, Segmented } from '../components/ui'
import { formatDate } from '../format'
import { tr } from '../i18n'
import { PRIORITY, REQUEST_STATUS, TRIP_STATUS, VEHICLE_STATUS, typeName } from '../labels'
import { PERIODS, SERIES, breakdown, dailyBars, kpiTiles, periodRange } from './ReportsModel'

/** Priorities from most to least urgent, the order a reader scans them in. */
const PRIORITY_ORDER = ['urgent', 'high', 'normal', 'low']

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
  const seriesLabel = tr(...SERIES.find((s) => s.value === series).label)
  // Type names for the by-type breakdown (the report counts by code); codes stay as the fallback.
  const types = useQuery({ queryKey: ['request-types'], queryFn: () => api('/request-types'), staleTime: 300000 })
  const typeNames = Object.fromEntries((Array.isArray(types.data) ? types.data : []).map((t) => [t.code, typeName(t)]))

  return (
    <div>
      <PageHeader title={tr('Laporan & analitik', 'Reports & analytics')} description={tr(`Kinerja distribusi ${formatDate(from)} – ${formatDate(to)}.`, `Distribution performance ${formatDate(from)} – ${formatDate(to)}.`)}
        actions={<Segmented label={tr('Periode', 'Period')} value={days} onChange={(v) => setParams(v === '30' ? {} : { days: v }, { replace: true })} options={PERIODS.map((p) => [p.value, tr(...p.label)])} />} />

      {q.isError && <p className="mb-3 text-sm text-red-600">{tr('Gagal memuat laporan.', 'Could not load the report.')}</p>}

      <section aria-label="KPI" className="mb-3 grid grid-cols-2 gap-3 xl:grid-cols-4">
        {(data ? kpiTiles(data) : [1, 2, 3, 4].map((k) => ({ key: k, label: tr('Memuat…', 'Loading…'), value: '–' }))).map((k) => (
          <div key={k.key} className="kpi">
            <span className="block text-xs font-medium text-slate-500">{k.label}</span>
            <span className="mt-0.5 block text-xl font-semibold tracking-tight text-slate-900 tabular-nums">{k.value}</span>
            {k.hint && <span className="block text-xs text-slate-500">{k.hint}</span>}
          </div>
        ))}
      </section>

      <div className="grid gap-3 lg:grid-cols-3">
        <Card className="min-w-0 lg:col-span-2" title={tr(`${seriesLabel} per hari`, `${seriesLabel} per day`)} description={data ? tr(`Total ${bars.total} dalam periode`, `${bars.total} in the period`) : undefined}
          actions={<Segmented label={tr('Metrik', 'Metric')} value={series} onChange={setSeries} options={SERIES.map((s) => [s.value, tr(...s.label)])} />}>
          <DailyChart bars={bars} label={seriesLabel} loading={q.isLoading} />
        </Card>

        <Card title={tr('Permintaan menurut tipe', 'Requests by type')} description={data ? tr(`${data.requests.total} permintaan dibuat`, `${data.requests.total} requests created`) : undefined}>
          <BarList rows={breakdown(data?.requests.byType, typeNames)}empty={q.isLoading ? tr('Memuat…', 'Loading…') : tr('Belum ada permintaan.', 'No requests yet.')} />
        </Card>

        <Card title={tr('Permintaan menurut prioritas', 'Requests by priority')}>
          <BarList rows={breakdown(data?.requests.byPriority, labelsOf(PRIORITY), PRIORITY_ORDER)} empty={q.isLoading ? tr('Memuat…', 'Loading…') : tr('Belum ada permintaan.', 'No requests yet.')} />
        </Card>

        <Card title={tr('Permintaan menurut status', 'Requests by status')}>
          <BarList rows={breakdown(data?.requests.byStatus, labelsOf(REQUEST_STATUS))} empty={q.isLoading ? tr('Memuat…', 'Loading…') : tr('Belum ada permintaan.', 'No requests yet.')} />
        </Card>

        <Card title={tr('Perjalanan & armada', 'Trips & fleet')} description={data ? tr(`${data.trips.total} perjalanan dalam periode`, `${data.trips.total} trips in the period`) : undefined}>
          <h3 className="mb-2 text-xs font-medium uppercase tracking-wide text-slate-500">{tr('Perjalanan menurut status', 'Trips by status')}</h3>
          <BarList rows={breakdown(data?.trips.byStatus, labelsOf(TRIP_STATUS))} empty={q.isLoading ? tr('Memuat…', 'Loading…') : tr('Belum ada perjalanan.', 'No trips yet.')} />
          <h3 className="mb-2 mt-3 text-xs font-medium uppercase tracking-wide text-slate-500">{tr('Kendaraan saat ini', 'Vehicles now')}</h3>
          <BarList rows={breakdown(data?.fleetNow, labelsOf(VEHICLE_STATUS))} empty={q.isLoading ? tr('Memuat…', 'Loading…') : tr('Belum ada kendaraan.', 'No vehicles yet.')} />
        </Card>
      </div>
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
