import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import Icon from '../components/Icon'
import { Badge, Card, EmptyState, PageHeader, Segmented, StatusBadge } from '../components/ui'
import { formatDateTime } from '../format'
import { tr } from '../i18n'
import { PHASES, attentionOf, eventLabel, filterTrips, phaseCounts, progressOf } from './MonitoringModel'

const time = (iso) => (iso ? formatDateTime(iso, { timeStyle: 'short' }) : '—')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/**
 * Trip monitoring: the day's trips with progress from the crew app (no GPS is collected, so "live" is the latest
 * reported state). Refreshes every minute; trips that need attention come first in their own tab.
 */
export default function Monitoring() {
  const [params, setParams] = useSearchParams()
  const date = params.get('date') || todayIso()
  const phase = params.get('phase') || 'all'
  const set = (key, value) => {
    const next = new URLSearchParams(params)
    if (value && !(key === 'phase' && value === 'all')) next.set(key, value)
    else next.delete(key)
    setParams(next, { replace: true })
  }

  const q = useQuery({
    queryKey: ['trips', 'monitor', date],
    queryFn: () => api(`/trips?date=${date}`),
    refetchInterval: 60_000,
  })
  const trips = q.data?.data || []
  const meta = q.data?.meta
  const counts = phaseCounts(meta, trips)
  const rows = filterTrips(trips, phase)

  return (
    <div>
      <PageHeader title={tr('Pemantauan perjalanan', 'Trip monitoring')} description={tr('Pantau perjalanan hari ini: progres titik dan tugas, laporan terakhir dari kru, dan perjalanan yang perlu ditindaklanjuti.', 'Follow today\'s trips: stop and job progress, the crew\'s latest report, and trips that need follow-up.')}
        actions={
          <div className="flex items-center gap-2">
            <label className="sr-only" htmlFor="monitor-date">{tr('Tanggal perjalanan', 'Trip date')}</label>
            <input id="monitor-date" type="date" className="input w-auto" value={date} onChange={(e) => set('date', e.target.value)} />
            <button type="button" className="btn btn-secondary" onClick={() => q.refetch()} disabled={q.isFetching}>
              <Icon name="refresh" className={q.isFetching ? 'size-4 animate-spin' : 'size-4'} />{tr('Muat ulang', 'Refresh')}
            </button>
          </div>
        } />

      <section aria-label={tr('Ringkasan perjalanan', 'Trip summary')} className="mb-3 grid grid-cols-2 gap-3 md:grid-cols-4">
        {[
          [tr('Total perjalanan', 'Total trips'), counts.all, 'bg-slate-400'],
          [tr('Di perjalanan', 'On the road'), counts.onRoad, 'bg-cyan-500'],
          [tr('Belum berangkat', 'Not started'), counts.notStarted, 'bg-blue-500'],
          [tr('Perlu perhatian', 'Needs attention'), counts.attention, 'bg-red-500'],
        ].map(([label, value, dot]) => (
          <div key={label} className="kpi">
            <span className="flex items-center justify-between text-xs font-medium text-slate-500">{label}<span className={`size-2 rounded-full ${dot}`} aria-hidden="true" /></span>
            <span className="mt-0.5 block text-xl font-semibold tracking-tight text-slate-900 tabular-nums">{q.isLoading ? '–' : value ?? 0}</span>
          </div>
        ))}
      </section>

      <Card bodyClassName=""
        title={tr('Daftar perjalanan', 'Trips')}
        description={meta?.generatedAt ? tr(`Diperbarui ${time(meta.generatedAt)} · otomatis tiap menit`, `Updated ${time(meta.generatedAt)} · refreshes every minute`) : undefined}
        actions={<Segmented label={tr('Tahap perjalanan', 'Trip stage')} value={phase} onChange={(v) => set('phase', v)} options={PHASES.map((p) => [p.key, tr(...p.label), counts[p.key]])} />}>
        {q.isError ? (
          <p className="px-4 py-5 text-sm text-red-600">{tr('Gagal memuat perjalanan. Coba muat ulang.', 'Could not load trips. Try refreshing.')}</p>
        ) : rows.length === 0 ? (
          <EmptyState icon="truck" title={q.isLoading ? tr('Memuat…', 'Loading…') : tr('Tidak ada perjalanan', 'No trips')}>
            {q.isLoading ? null : phase === 'attention' ? tr('Semua perjalanan berjalan sesuai jadwal.', 'All trips are on schedule.') : tr('Belum ada perjalanan terjadwal untuk tanggal ini.', 'No trips scheduled for this date.')}
          </EmptyState>
        ) : (
          <ul className="divide-y divide-line">
            {rows.map((t) => <TripRow key={t.id} trip={t} />)}
          </ul>
        )}
        {meta?.truncated && <p className="border-t border-line px-4 py-3 text-xs text-amber-700">{tr(`Menampilkan ${meta.maxTrips} perjalanan pertama.`, `Showing the first ${meta.maxTrips} trips.`)}</p>}
      </Card>
    </div>
  )
}

function TripRow({ trip: t }) {
  const attention = attentionOf(t.attention)
  const progress = Math.round(progressOf(t) * 100)

  return (
    <li className="grid gap-3 px-4 py-4 md:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1.2fr)] md:items-center">
      <div className="min-w-0">
        <div className="flex flex-wrap items-center gap-2">
          <Link to={`/plans/${t.planId}`} className="font-mono text-sm font-semibold text-slate-900 hover:text-blue-700">{t.code}</Link>
          <StatusBadge status={t.status} kind="trip" />
          {attention && <Badge tone={attention.tone}><Icon name={attention.icon} className="size-3" />{attention.label}</Badge>}
        </div>
        <p className="mt-1 truncate text-xs text-slate-500">
          <Icon name="truck" className="mr-1 inline size-3.5 align-[-2px] text-slate-400" />{t.vehicle?.plateNo || '—'}
          <span className="mx-1.5 text-slate-300">·</span>{t.driver?.name || tr('Sopir belum ditetapkan', 'No driver assigned')}
        </p>
      </div>

      <div>
        <div className="flex items-center justify-between text-xs text-slate-500">
          <span>{tr('Titik', 'Stop')} {t.stops.arrived}/{t.stops.total} · {tr('Tugas', 'Job')} {t.jobs.done}/{t.jobs.total}{t.jobs.problem ? <span className="text-red-600"> · {t.jobs.problem} {tr('bermasalah', 'with problems')}</span> : null}</span>
          <span className="font-medium text-slate-700 tabular-nums">{progress}%</span>
        </div>
        <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow={progress} aria-valuemin={0} aria-valuemax={100} aria-label={tr(`Progres ${t.code}`, `Progress ${t.code}`)}>
          <span className={`block h-full rounded-full ${t.jobs.problem ? 'bg-amber-500' : 'bg-blue-600'}`} style={{ width: `${progress}%` }} />
        </div>
      </div>

      <dl className="grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
        <dt className="text-slate-500">{tr('Berangkat', 'Departure')}</dt><dd className="text-right text-slate-700 tabular-nums">{time(t.scheduledDepartAt)}</dd>
        <dt className="text-slate-500">{tr('Titik berikutnya', 'Next stop')}</dt>
        <dd className="truncate text-right text-slate-700" title={t.nextStop?.label}>{t.nextStop ? `${t.nextStop.label} · ${time(t.nextStop.plannedArrivalAt)}` : '—'}</dd>
        <dt className="text-slate-500">{tr('Laporan terakhir', 'Latest report')}</dt>
        <dd className="truncate text-right text-slate-700">{t.lastEvent ? `${eventLabel(t.lastEvent.type)} · ${time(t.lastEvent.at)}` : tr('Belum ada', 'None yet')}</dd>
      </dl>
    </li>
  )
}
