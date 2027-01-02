import { useState } from 'react'
import { useQueries, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import DailyChart from '../components/DailyChart'
import Icon from '../components/Icon'
import { Badge, Card, PageHeader, Segmented, StatusBadge } from '../components/ui'
import { formatDate, formatDateTime } from '../format'
import { locale, tr } from '../i18n'
import { typeName } from '../labels'
import { alertsOf, fleetOf, requestTiles, todoOf, upcomingDates, upcomingOf } from './DashboardModel'
import { attentionOf, filterTrips } from './MonitoringModel'
import { SERIES, dailyBars, kpiTiles, periodRange } from './ReportsModel'

const OPEN = 'submitted,in_review,validated,planned,in_progress,reconciliation'
const list = (path) => () => api(path).then((r) => r?.data || [])

/**
 * Loading, failed and empty states of a dashboard panel (UXR-049): a failed load is never shown as "nothing here".
 * @param {{ queries: Array<{ isLoading: boolean, error: any, refetch: () => void }>, empty: import('react').ReactNode, inset?: boolean }} props
 */
export function PanelNote({ queries, empty, inset = false }) {
  const pad = inset ? 'px-5 py-4' : ''
  const failed = queries.find((q) => q.error)
  if (failed) {
    return (
      <div role="alert" className={`flex flex-wrap items-center gap-x-3 gap-y-2 text-sm ${pad}`}>
        <Icon name="xCircle" className="size-4 shrink-0 text-red-600" />
        <span className="min-w-0 flex-1 text-red-700">
          {tr('Data tidak dapat dimuat.', 'The data could not be loaded.')}{failed.error.message ? ` ${failed.error.message}` : ''}
          {failed.error.correlationId && <span className="block text-xs text-slate-500">{tr('Kode rujukan', 'Reference code')}: {failed.error.correlationId}</span>}
        </span>
        <button type="button" className="btn btn-secondary btn-sm" onClick={() => queries.forEach((q) => q.error && q.refetch())}>
          <Icon name="refresh" className="size-3.5" />{tr('Coba lagi', 'Try again')}
        </button>
      </div>
    )
  }
  if (queries.some((q) => q.isLoading)) return <p role="status" className={`text-sm text-slate-500 ${pad}`}>{tr('Memuat…', 'Loading…')}</p>
  return <div className={`text-sm text-slate-500 ${pad}`}>{empty}</div>
}

/**
 * Dashboard: the headline numbers, what waits for this person, the last 30 days and the trips around today. Every section follows a permission.
 */
export default function Dashboard() {
  const { user, can } = useAuth()
  const seeRequests = can('request:view')
  const seePlans = can('plan:view')
  const seeFleet = can('fleet:view')
  const seeKpi = can('kpi:view')

  const summary = useQuery({ queryKey: ['requests', 'summary', ''], queryFn: () => api('/requests/summary'), enabled: seeRequests })
  const overdue = useQuery({ queryKey: ['requests', 'list', 'dash-overdue'], queryFn: list('/requests?overdue=1&sort=needed_by&limit=6'), enabled: seeRequests })
  const urgent = useQuery({ queryKey: ['requests', 'list', 'dash-urgent'], queryFn: list(`/requests?priority=urgent&status=${OPEN}&sort=needed_by&limit=6`), enabled: seeRequests })
  const plans = useQuery({ queryKey: ['plans', 'list', 'dash'], queryFn: list('/plans?status=draft,pending_approval&limit=100'), enabled: can('plan:build', 'plan:approve') })
  const orders = useQuery({ queryKey: ['work-orders', 'open'], queryFn: list('/work-orders?open=1'), enabled: can('trip:assign') })
  const vehicles = useQuery({ queryKey: ['vehicles', 'dash'], queryFn: list('/vehicles?limit=100'), enabled: seeFleet })
  const trips = useQuery({ queryKey: ['trips', 'monitor', 'dash'], queryFn: () => api('/trips'), enabled: seePlans, refetchInterval: 60_000 })
  const kpiRange = periodRange(30)
  const kpis = useQuery({ queryKey: ['reports', 'kpis', kpiRange.from, kpiRange.to], queryFn: () => api(`/reports/kpis?from=${kpiRange.from}&to=${kpiRange.to}`), enabled: seeKpi })
  const [, ...laterDays] = upcomingDates(3)
  const later = useQueries({ queries: laterDays.map((date) => ({ queryKey: ['trips', 'monitor', 'dash', date], queryFn: () => api(`/trips?date=${date}`), enabled: seePlans, staleTime: 120_000 })) })

  // One list: what is late or on the road first, then what leaves next.
  const active = filterTrips(trips.data?.data, 'all').filter((t) => t.phase === 'onRoad' || t.attention)
    .sort((a, b) => Number(Boolean(b.attention)) - Number(Boolean(a.attention)))
  const shownTrips = [...active, ...upcomingOf([trips.data?.data, ...later.map((q) => q.data?.data)])].slice(0, 8)
  const todo = todoOf({ can, counts: summary.data?.data, plans: plans.data, orders: orders.data, trips: trips.data?.data })
  const fleet = fleetOf(vehicles.data)
  const alerts = alertsOf(overdue.data, urgent.data)
  const today = new Intl.DateTimeFormat(locale(), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())
  const name = (user?.name || '').split(' ')[0]

  return (
    <div>
      <PageHeader title={name ? tr(`Selamat datang, ${name}`, `Welcome, ${name}`) : tr('Selamat datang', 'Welcome')} description={today} actions={<QuickActions can={can} />} />

      {seeRequests && (
        <section aria-label={tr('Ringkasan permintaan', 'Request summary')} className="mb-5 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
          {requestTiles(summary.data?.data).map((t, i) => (
            <Link key={t.key} to={t.to} className={`kpi flex items-center gap-3.5 transition-colors hover:border-blue-200 ${i === 0 ? 'col-span-2 md:col-span-1' : ''}`}>
              <span className={`flex size-11 shrink-0 items-center justify-center rounded-xl ${t.tone}`}><Icon name={t.icon} className="size-5" /></span>
              <span className="min-w-0">
                <span className="block text-2xl leading-tight font-semibold tracking-tight text-slate-900 tabular-nums">{t.value ?? '–'}</span>
                <span className="block text-xs text-slate-500">{t.label}</span>
              </span>
            </Link>
          ))}
        </section>
      )}

      <div className="grid gap-5 lg:grid-cols-3">
        <div className="min-w-0 space-y-5 lg:col-span-2">
          <Card title={tr('Perlu dikerjakan', 'To do')} bodyClassName="">
            {todo.length === 0 ? (
              <PanelNote queries={[summary, plans, orders, trips]} inset empty={<AllDone>{tr('Tidak ada yang menunggu Anda saat ini.', 'Nothing is waiting for you right now.')}</AllDone>} />
            ) : (
              <ul className="divide-y divide-line">
                {todo.map((t) => (
                  <li key={t.key}>
                    <Link to={t.to} className="flex items-center gap-4 px-5 py-3.5 hover:bg-canvas">
                      <Icon name={t.icon} className={`size-5 shrink-0 ${t.urgent ? 'text-red-500' : 'text-slate-400'}`} />
                      <span className="min-w-0 flex-1 text-sm font-medium text-slate-800">{t.label}</span>
                      <span className={`text-lg font-semibold tabular-nums ${t.urgent ? 'text-red-600' : 'text-slate-900'}`}>{t.count}</span>
                      <Icon name="chevronRight" className="size-4 shrink-0 text-slate-300" />
                    </Link>
                  </li>
                ))}
                {[summary, plans, orders, trips].some((q) => q.error) && <li><PanelNote queries={[summary, plans, orders, trips]} inset empty={null} /></li>}
              </ul>
            )}
          </Card>

          {seeKpi && <DailyCard query={kpis} />}

          {seePlans && (
            <Card title={tr('Perjalanan hari ini sampai lusa', 'Trips today and the next two days')} bodyClassName="" actions={<MoreLink to="/monitoring">{tr('Pemantauan perjalanan', 'Trip monitoring')}</MoreLink>}>
              {shownTrips.length === 0 ? <PanelNote queries={[trips, ...later]} inset empty={tr('Belum ada perjalanan terjadwal.', 'No trips scheduled yet.')} /> : (
                <ul className="divide-y divide-line">
                  {shownTrips.map((t) => {
                    const attention = attentionOf(t.attention)
                    return (
                      <li key={t.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3">
                        <div className="min-w-0 flex-1">
                          <Link to={`/plans/${t.planId}`} className="text-sm font-semibold text-slate-900 hover:text-blue-700">{t.vehicle?.plateNo || tr('Kendaraan belum ditentukan', 'No vehicle yet')}</Link>
                          <p className="truncate text-xs text-slate-500">{t.code} · {t.driver?.name || tr('Sopir belum ditentukan', 'No driver yet')}</p>
                        </div>
                        <span className="text-xs text-slate-600 tabular-nums">{t.scheduledDepartAt ? formatDateTime(t.scheduledDepartAt, { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : tr('Jam belum ditentukan', 'No time yet')}</span>
                        {attention ? <Badge tone={attention.tone} dot>{attention.label}</Badge> : <StatusBadge status={t.status} kind="trip" />}
                      </li>
                    )
                  })}
                </ul>
              )}
            </Card>
          )}

          {seeRequests && (alerts.length > 0 || overdue.error || urgent.error) && (
            <Card title={tr('Permintaan terlambat atau mendesak', 'Overdue or urgent requests')} bodyClassName="" actions={<MoreLink to="/requests">{tr('Semua permintaan', 'All requests')}</MoreLink>}>
              {alerts.length === 0 ? <PanelNote queries={[overdue, urgent]} inset empty={null} /> : (
                <ul className="divide-y divide-line">
                  {alerts.map((r) => (
                    <li key={r.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3">
                      <div className="min-w-44 flex-1">
                        <Link to={`/requests/${r.id}`} className="text-sm font-semibold whitespace-nowrap text-slate-900 hover:text-blue-700">{r.code}</Link>
                        <p className="truncate text-xs text-slate-500">{typeName(r.type) || '—'} · {r.requesterName || r.requester?.name || '—'}</p>
                      </div>
                      <span className={`text-xs ${r.alert === 'overdue' ? 'font-medium text-red-600' : 'text-slate-600'}`}>
                        {r.alert === 'overdue' ? tr('Terlambat sejak ', 'Overdue since ') : tr('Dibutuhkan ', 'Needed ')}{r.neededBy ? formatDate(r.neededBy) : '—'}
                      </span>
                      <StatusBadge status={r.status} />
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          )}
        </div>

        <div className="space-y-5">
          {seeFleet && (
            <Card title={tr('Ketersediaan armada', 'Fleet availability')} actions={<MoreLink to="/fleet/vehicles">{tr('Kendaraan', 'Vehicles')}</MoreLink>}>
              {fleet.total === 0 ? <PanelNote queries={[vehicles]} empty={tr('Belum ada kendaraan aktif.', 'No active vehicles yet.')} /> : (
                <FleetChart fleet={fleet} />
              )}
            </Card>
          )}

          {seeKpi && (
            <Card title={tr('Kinerja 30 hari terakhir', 'Last 30 days')} actions={<MoreLink to="/reports">{tr('Laporan', 'Reports')}</MoreLink>}>
              {!kpis.data ? <PanelNote queries={[kpis]} empty={tr('Data KPI tidak tersedia.', 'KPI data not available.')} /> : (
                <dl className="space-y-2.5 text-sm">
                  {kpiTiles(kpis.data.data).map((k) => (
                    <div key={k.key} className="flex items-baseline justify-between gap-3">
                      <dt className="text-slate-600">{k.label}</dt>
                      <dd className="font-semibold text-slate-900 tabular-nums">{k.value}</dd>
                    </div>
                  ))}
                </dl>
              )}
            </Card>
          )}
        </div>
      </div>
    </div>
  )
}

/** Requests or trips per day over the last 30 days, the same chart as on the reports page. */
function DailyCard({ query }) {
  const [series, setSeries] = useState('requests')
  const options = SERIES.filter((s) => s.value !== 'jobsDone')
  const label = tr(...options.find((s) => s.value === series).label)
  const bars = dailyBars(query.data?.data.daily, series)
  return (
    <Card title={tr('30 hari terakhir', 'The last 30 days')} description={query.data ? `${label}: ${bars.total}` : undefined}
      actions={<Segmented label={tr('Metrik', 'Metric')} value={series} onChange={setSeries} options={options.map((s) => [s.value, tr(...s.label)])} />}>
      {query.data ? <DailyChart bars={bars} label={label} /> : <PanelNote queries={[query]} empty={tr('Data KPI tidak tersedia.', 'KPI data not available.')} />}
    </Card>
  )
}

/** The fleet as one bar split by status; the list below names every colour with its number. */
function FleetChart({ fleet }) {
  return (
    <>
      <p className="text-sm text-slate-500"><span className="text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">{fleet.rows[0].value}</span> {tr(`dari ${fleet.total} kendaraan tersedia`, `of ${fleet.total} vehicles available`)}</p>
      <div className="mt-3 flex h-3.5 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
        {fleet.rows.filter((f) => f.value).map((f) => <span key={f.key} title={`${f.label}: ${f.value}`} className={f.color} style={{ width: `${f.share * 100}%` }} />)}
      </div>
      <dl className="mt-4 grid grid-cols-2 gap-x-6 gap-y-2.5 text-sm">
        {fleet.rows.map((f) => (
          <div key={f.key} className="flex items-center gap-2">
            <span className={`size-2.5 rounded-full ${f.color}`} aria-hidden="true" />
            <dt className="flex-1 text-slate-600">{f.label}</dt>
            <dd className="font-semibold text-slate-900 tabular-nums">{f.value}</dd>
          </div>
        ))}
      </dl>
    </>
  )
}

const MoreLink = ({ to, children }) => <Link to={to} className="link text-sm">{children}</Link>
const AllDone = ({ children }) => <span className="flex items-center gap-2"><Icon name="checkCircle" className="size-5 text-emerald-500" />{children}</span>

function QuickActions({ can }) {
  if (!can('request:enter')) return null
  return <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />{tr('Permintaan baru', 'New request')}</Link>
}
