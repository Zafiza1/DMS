import { useQueries, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import SourceBadge from '../components/SourceBadge'
import { Card, PageHeader, PriorityBadge, StatusBadge } from '../components/ui'
import { formatDate, formatDateTime } from '../format'
import { locale, tr } from '../i18n'
import { typeName } from '../labels'
import { alertsOf, fleetOf, focusOf, pipelineOf, upcomingDates, upcomingOf } from './DashboardModel'
import { attentionOf, filterTrips, progressOf } from './MonitoringModel'
import { kpiTiles, periodRange } from './ReportsModel'
import { KPI_LEAD, summaryCards } from './RequestListModel'

const OPEN = 'submitted,in_review,validated,planned,in_progress,reconciliation'
const list = (path) => () => api(path).then((r) => r?.data || [])

/**
 * Operational dashboard. Every section is gated by a permission, so each role sees its own focus:
 * Admin their drafts, Supervisor the queue and alerts, Manager KPIs and plans to approve, fleet users the fleet.
 */
/**
 * Loading, failed and empty states of a dashboard panel (UXR-049): a failed load is never shown as "nothing here".
 * @param {{ queries: Array<{ isLoading: boolean, error: any, refetch: () => void }>, empty: import('react').ReactNode, inset?: boolean }} props
 */
export function PanelNote({ queries, empty, inset = false }) {
  const pad = inset ? 'px-4 py-3' : ''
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
export default function Dashboard() {
  const { user, can } = useAuth()
  const seeRequests = can('request:view')
  const seePlans = can('plan:view')
  const seeFleet = can('fleet:view')
  const focus = focusOf(can)

  const summary = useQuery({ queryKey: ['requests', 'summary', ''], queryFn: () => api('/requests/summary'), enabled: seeRequests })
  const overdue = useQuery({ queryKey: ['requests', 'list', 'dash-overdue'], queryFn: list('/requests?overdue=1&sort=needed_by&limit=6'), enabled: seeRequests })
  const urgent = useQuery({ queryKey: ['requests', 'list', 'dash-urgent'], queryFn: list(`/requests?priority=urgent&status=${OPEN}&sort=needed_by&limit=6`), enabled: seeRequests })
  const mine = useQuery({ queryKey: ['requests', 'list', 'dash-drafts'], queryFn: list('/requests?status=draft,revision&sort=created&limit=5'), enabled: can('request:enter') })
  // Planners also see their drafts: a request sitting in a draft has left the order pool, so it must be findable here.
  const build = can('plan:build')
  const plans = useQuery({ queryKey: ['plans', 'list', 'dash', build], queryFn: list(`/plans?status=${build ? 'draft,' : ''}pending_approval,active&limit=6`), enabled: seePlans })
  const vehicles = useQuery({ queryKey: ['vehicles', 'dash'], queryFn: list('/vehicles?limit=100'), enabled: seeFleet })
  const trips = useQuery({ queryKey: ['trips', 'monitor', 'dash'], queryFn: () => api('/trips'), enabled: seePlans, refetchInterval: 60_000 })
  const seeKpi = can('kpi:view')
  const kpiRange = periodRange(30)
  const kpis = useQuery({ queryKey: ['reports', 'kpis', kpiRange.from, kpiRange.to], queryFn: () => api(`/reports/kpis?from=${kpiRange.from}&to=${kpiRange.to}`), enabled: seeKpi })
  const [, ...laterDays] = upcomingDates(3)
  const later = useQueries({ queries: laterDays.map((date) => ({ queryKey: ['trips', 'monitor', 'dash', date], queryFn: () => api(`/trips?date=${date}`), enabled: seePlans, staleTime: 120_000 })) })
  // Trips still to leave go to Upcoming deliveries, unless they are already late.
  const activeTrips = filterTrips(trips.data?.data, 'all').filter((t) => t.phase === 'onRoad' || t.attention)
    .sort((a, b) => Number(Boolean(b.attention)) - Number(Boolean(a.attention))).slice(0, 6)
  const upcoming = upcomingOf([trips.data?.data, ...later.map((q) => q.data?.data)])

  const counts = summary.data?.data
  const pipeline = pipelineOf(counts)
  const fleet = fleetOf(vehicles.data)
  const alerts = alertsOf(overdue.data, urgent.data)
  const today = new Intl.DateTimeFormat(locale(), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())

  return (
    <div>
      <PageHeader title={tr(`Selamat datang, ${(user?.name || '').split(' ')[0] || 'pengguna'}`, `Welcome, ${(user?.name || '').split(' ')[0] || 'there'}`)} description={`${today} · ${focus.text}`}
        actions={<QuickActions can={can} />} />

      {seeRequests && (
        <section aria-label="KPI" className="mb-3 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
          {summaryCards(counts).map((c, i) => (
            <Link key={c.key} to={c.tab === 'all' ? '/requests' : `/requests?tab=${c.tab}`} className={`kpi block transition-colors hover:border-blue-200 ${i === 0 ? KPI_LEAD : ''}`}>
              <span className="flex items-center justify-between text-xs font-medium text-slate-500">{c.label}<span className={`size-2 rounded-full ${c.dot}`} aria-hidden="true" /></span>
              <span className="mt-0.5 block text-xl font-semibold tracking-tight text-slate-900 tabular-nums">{c.value ?? '–'}</span>
              {c.hint && <span className={`block text-xs ${c.hintTone}`}>{c.hint}</span>}
            </Link>
          ))}
        </section>
      )}

      <div className="grid gap-3 lg:grid-cols-3">
        <div className="min-w-0 space-y-3 lg:col-span-2">
          {seeRequests && (
            <Card title={tr('Alur permintaan', 'Request pipeline')} description={tr('Sebaran permintaan menurut tahap proses.', 'Requests by process stage.')}
              actions={<Link to="/requests" className="text-sm font-medium text-blue-600 hover:text-blue-800">{tr('Semua permintaan', 'All requests')}</Link>}>
              {pipeline.total === 0 ? <PanelNote queries={[summary]} empty={tr('Belum ada permintaan.', 'No requests yet.')} /> : (
                <>
                  <div className="flex h-3 overflow-hidden rounded-full bg-slate-100" role="img" aria-label={pipeline.stages.map((s) => `${s.label} ${s.value}`).join(', ')}>
                    {pipeline.stages.filter((s) => s.value).map((s) => <span key={s.key} className={s.color} style={{ width: `${s.share * 100}%` }} />)}
                  </div>
                  <ul className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    {pipeline.stages.map((s) => (
                      <li key={s.key}>
                        <Link to={`/requests?tab=${s.key}`} className="-m-1 block rounded-lg p-1 hover:bg-canvas">
                          <span className="flex items-start gap-1.5 text-xs leading-tight text-slate-500 sm:min-h-8"><span className={`mt-1 size-2 shrink-0 rounded-full ${s.color}`} aria-hidden="true" />{s.label}</span>
                          <span className="mt-0.5 block text-lg font-semibold text-slate-900 tabular-nums">{s.value}</span>
                        </Link>
                      </li>
                    ))}
                  </ul>
                </>
              )}
            </Card>
          )}

          {seeRequests && (
            <Card title={tr('Peringatan prioritas', 'Priority alerts')} description={tr('Permintaan terlambat atau mendesak yang belum selesai.', 'Overdue or urgent requests that are still open.')} bodyClassName="">
              {alerts.length === 0 ? (
                <PanelNote queries={[overdue, urgent]} inset empty={<span className="flex items-center gap-2"><Icon name="checkCircle" className="size-4 text-emerald-500" />{tr('Tidak ada permintaan terlambat atau mendesak.', 'No overdue or urgent requests.')}</span>} />
              ) : (
                <ul className="divide-y divide-line">
                  {alerts.map((r) => (
                    <li key={r.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2">
                      <span className={`flex size-8 shrink-0 items-center justify-center rounded-full ${r.alert === 'overdue' ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600'}`}>
                        <Icon name={r.alert === 'overdue' ? 'clock' : 'zap'} className="size-4" />
                      </span>
                      <div className="min-w-44 flex-1">
                        <span className="flex items-center gap-2"><Link to={`/requests/${r.id}`} className="whitespace-nowrap font-mono text-sm font-semibold text-slate-900 hover:text-blue-700">{r.code}</Link><SourceBadge source={r.source} /></span>
                        <p className="truncate text-xs text-slate-500">{typeName(r.type) || '—'} · {r.requesterName || r.requester?.name || '—'}</p>
                      </div>
                      <span className={`text-xs font-medium ${r.alert === 'overdue' ? 'text-red-600' : 'text-slate-600'}`}>
                        {r.alert === 'overdue' ? tr('Terlambat sejak ', 'Overdue since ') : tr('Dibutuhkan ', 'Needed ')}{r.neededBy ? formatDate(r.neededBy) : '—'}
                      </span>
                      <PriorityBadge priority={r.priority} />
                      <StatusBadge status={r.status} />
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          )}

          {seePlans && (
            <Card title={tr('Perjalanan aktif', 'Active trips')} description={trips.data?.meta ? tr(`${trips.data.meta.counts.onRoad} di perjalanan · ${trips.data.meta.counts.attention} perlu perhatian hari ini`, `${trips.data.meta.counts.onRoad} on the road · ${trips.data.meta.counts.attention} need attention today`) : tr('Perjalanan hari ini.', 'Today\'s trips.')} bodyClassName=""
              actions={<Link to="/monitoring" className="text-sm font-medium text-blue-600 hover:text-blue-800">{tr('Pemantauan perjalanan', 'Trip monitoring')}</Link>}>
              {activeTrips.length === 0 ? <PanelNote queries={[trips]} inset empty={tr('Tidak ada perjalanan aktif hari ini.', 'No active trips today.')} /> : (
                <ul className="divide-y divide-line">
                  {activeTrips.map((t) => {
                    const progress = Math.round(progressOf(t) * 100)
                    const attention = attentionOf(t.attention)
                    return (
                      <li key={t.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2">
                        <Icon name="truck" className={`size-4 ${attention ? 'text-red-500' : 'text-slate-400'}`} />
                        <div className="min-w-0 flex-1">
                          <span className="font-mono text-sm font-semibold text-slate-900">{t.code}</span>
                          <p className="truncate text-xs text-slate-500">{t.vehicle?.plateNo || '—'} · {attention ? <span className="text-red-600">{attention.label}</span> : t.nextStop ? tr(`Berikutnya ${t.nextStop.label}`, `Next ${t.nextStop.label}`) : tr('Titik terakhir', 'Last stop')}</p>
                        </div>
                        <span className="w-24"><span className="block h-1.5 overflow-hidden rounded-full bg-slate-100"><span className="block h-full rounded-full bg-blue-600" style={{ width: `${progress}%` }} /></span></span>
                        <span className="w-9 text-right text-xs font-medium text-slate-700 tabular-nums">{progress}%</span>
                        <StatusBadge status={t.status} kind="trip" />
                      </li>
                    )
                  })}
                </ul>
              )}
            </Card>
          )}

          {seePlans && (
            <Card title={tr('Pengiriman mendatang', 'Upcoming deliveries')} description={tr('Perjalanan yang belum berangkat, hari ini sampai lusa.', 'Trips yet to leave, today to the day after tomorrow.')} bodyClassName=""
              actions={<Link to="/schedule" className="text-sm font-medium text-blue-600 hover:text-blue-800">{tr('Perjalanan & jadwal', 'Trips & schedule')}</Link>}>
              {upcoming.length === 0 ? <PanelNote queries={[trips, ...later]} inset empty={tr('Tidak ada perjalanan terjadwal dalam 3 hari ke depan.', 'No trips scheduled in the next 3 days.')} /> : (
                <ul className="divide-y divide-line">
                  {upcoming.map((t) => (
                    <li key={t.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2">
                      <Icon name="calendar" className="size-4 text-slate-400" />
                      <div className="min-w-0 flex-1">
                        <Link to={`/plans/${t.planId}`} className="font-mono text-sm font-semibold text-slate-900 hover:text-blue-700">{t.code}</Link>
                        <p className="truncate text-xs text-slate-500">
                          {t.vehicle?.plateNo || tr('Kendaraan belum ditentukan', 'No vehicle yet')} · {t.driver?.name || tr('Sopir belum ditentukan', 'No driver yet')} · {tr(`${t.stops?.total ?? 0} titik`, `${t.stops?.total ?? 0} stop${t.stops?.total === 1 ? '' : 's'}`)}
                        </p>
                      </div>
                      <span className="text-xs font-medium text-slate-700 tabular-nums">{t.scheduledDepartAt ? formatDateTime(t.scheduledDepartAt, { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : tr('Jam belum ditentukan', 'No time set')}</span>
                      <StatusBadge status={t.status} kind="trip" />
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          )}

          {seePlans && (
            <Card title={can('plan:approve') || build ? tr('Rencana distribusi', 'Distribution plans') : tr('Rencana aktif', 'Active plans')}
              description={build ? tr('Draf yang sedang disusun, rencana yang menunggu persetujuan, dan yang sedang berjalan.', 'Drafts in progress, plans awaiting approval and plans in progress.') : tr('Rencana yang menunggu persetujuan dan yang sedang berjalan.', 'Plans awaiting approval and plans in progress.')} bodyClassName=""
              actions={<Link to="/plans" className="text-sm font-medium text-blue-600 hover:text-blue-800">{tr('Semua rencana', 'All plans')}</Link>}>
              {(plans.data || []).length === 0 ? <PanelNote queries={[plans]} inset empty={build ? tr('Belum ada draf, rencana menunggu, atau rencana aktif.', 'No drafts, waiting or active plans.') : tr('Belum ada rencana yang menunggu atau aktif.', 'No plans waiting or active.')} /> : (
                <ul className="divide-y divide-line">
                  {plans.data.map((p) => (
                    <li key={p.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2">
                      <Icon name="clipboard" className="size-4 text-slate-400" />
                      <Link to={`/plans/${p.id}`} className="font-mono text-sm font-semibold text-slate-900 hover:text-blue-700">{p.code}</Link>
                      <span className="flex-1 truncate text-xs text-slate-500">{p.createdBy ? tr(`oleh ${p.createdBy}`, `by ${p.createdBy}`) : ''}{p.submittedAt ? tr(` · diajukan ${formatDate(p.submittedAt)}`, ` · submitted ${formatDate(p.submittedAt)}`) : ''}</span>
                      <StatusBadge status={p.status} kind="plan" />
                      {p.status === 'draft' && build && <Link to={`/plans/${p.id}/edit`} className="btn btn-secondary btn-sm">{tr('Lanjutkan', 'Continue')}</Link>}
                      {p.status === 'pending_approval' && can('plan:approve') && <Link to={`/plans/${p.id}`} className="btn btn-secondary btn-sm">{tr('Tinjau', 'Review')}</Link>}
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          )}
        </div>

        <div className="space-y-3">
          {can('request:enter') && (
            <Card title={tr('Perlu dilengkapi', 'To complete')} description={tr('Draf dan permintaan yang dikembalikan untuk revisi.', 'Drafts and requests returned for revision.')} bodyClassName="">
              {(mine.data || []).length === 0 ? <PanelNote queries={[mine]} inset empty={tr('Tidak ada draf atau revisi.', 'No drafts or revisions.')} /> : (
                <ul className="divide-y divide-line">
                  {mine.data.map((r) => (
                    <li key={r.id} className="flex items-center gap-3 px-4 py-2">
                      <div className="min-w-0 flex-1">
                        <span className="flex items-center gap-2"><Link to={`/requests/${r.id}`} className="font-mono text-sm font-semibold text-slate-900 hover:text-blue-700">{r.code}</Link><SourceBadge source={r.source} /></span>
                        <p className="truncate text-xs text-slate-500">{typeName(r.type) || '—'}</p>
                      </div>
                      <StatusBadge status={r.status} />
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          )}

          {seeFleet && (
            <Card title={tr('Ketersediaan armada', 'Fleet availability')} description={fleet.total ? tr(`${Math.round(fleet.availableShare * 100)}% kendaraan tersedia`, `${Math.round(fleet.availableShare * 100)}% of vehicles available`) : tr('Status kendaraan saat ini.', 'Current vehicle status.')}
              actions={<Link to="/fleet/vehicles" className="text-sm font-medium text-blue-600 hover:text-blue-800">{tr('Kendaraan', 'Vehicles')}</Link>}>
              {fleet.total === 0 ? <PanelNote queries={[vehicles]} empty={tr('Belum ada kendaraan aktif.', 'No active vehicles yet.')} /> : (
                <ul className="space-y-3">
                  {fleet.rows.map((f) => (
                    <li key={f.key}>
                      <div className="flex items-center justify-between text-sm">
                        <span className="text-slate-600">{f.label}</span>
                        <span className="font-semibold text-slate-900 tabular-nums">{f.value}<span className="font-normal text-slate-500"> / {fleet.total}</span></span>
                      </div>
                      <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><span className={`block h-full ${f.color}`} style={{ width: `${f.share * 100}%` }} /></div>
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          )}

          {seeKpi && (
            <Card title={tr('Kinerja pengiriman', 'Delivery performance')} description={tr('30 hari terakhir.', 'Last 30 days.')}
              actions={<Link to="/reports" className="text-sm font-medium text-blue-600 hover:text-blue-800">{tr('Laporan', 'Reports')}</Link>}>
              {!kpis.data ? <PanelNote queries={[kpis]} empty={tr('Data KPI tidak tersedia.', 'KPI data not available.')} /> : (
                <dl className="grid grid-cols-2 gap-3">
                  {kpiTiles(kpis.data.data).map((k) => (
                    <div key={k.key}>
                      <dt className="text-xs text-slate-500">{k.label}</dt>
                      <dd className="mt-0.5 text-xl font-semibold text-slate-900 tabular-nums">{k.value}</dd>
                    </div>
                  ))}
                </dl>
              )}
            </Card>
          )}

          <Card title={tr('Akses cepat', 'Quick access')} bodyClassName="p-2">
            <ul>
              {[
                can('request:validate') && ['/requests?tab=pending', 'queue', tr('Menunggu tinjauan', 'Pending review'), tr('Tinjau dan validasi permintaan', 'Review and validate requests')],
                can('plan:build') && ['/plans/new', 'clipboard', tr('Susun rencana', 'Build a plan'), tr('Buat rencana distribusi baru', 'Create a new distribution plan')],
                can('request:view') && ['/schedule', 'calendar', tr('Perjalanan & jadwal', 'Trips & schedule'), tr('Jadwal armada dan kru', 'Fleet and crew schedule')],
                can('plan:view') && ['/monitoring', 'activity', tr('Pemantauan perjalanan', 'Trip monitoring'), tr('Pantau perjalanan hari ini', 'Follow today\'s trips')],
                can('readiness:view') && ['/readiness', 'checkCircle', tr('Kesiapan perjalanan', 'Trip readiness'), tr('Kesiapan perjalanan hari ini', 'Today\'s trip readiness')],
              ].filter(Boolean).map(([to, icon, label, hint]) => (
                <li key={to}>
                  <Link to={to} className="flex items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-canvas">
                    <span className="flex size-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><Icon name={icon} className="size-4" /></span>
                    <span className="min-w-0 flex-1"><span className="block text-sm font-medium text-slate-900">{label}</span><span className="block text-xs text-slate-500">{hint}</span></span>
                    <Icon name="chevronRight" className="size-4 text-slate-300" />
                  </Link>
                </li>
              ))}
            </ul>
          </Card>
        </div>
      </div>
    </div>
  )
}

function QuickActions({ can }) {
  if (!can('request:enter')) return null
  return <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />{tr('Permintaan baru', 'New request')}</Link>
}
