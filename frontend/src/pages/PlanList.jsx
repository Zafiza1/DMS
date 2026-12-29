import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { fetchPlans } from '../api/plans'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Card, EmptyState, Loading, PageHeader, Pagination, StatusBadge } from '../components/ui'
import { planStatus } from '../labels'
import { PLAN_STATUSES, BUILDERS, VIEWERS, formatWib } from './PlanModel'
import { planChips, planQuery } from './PlanListModel'
import { tr } from '../i18n'

/** "28 Des 2026", or first – last date of the plan's trips. */
function tripDates(summary) {
  if (!summary?.firstDate) return '—'
  const show = (d) => new Date(`${d}T00:00:00Z`).toLocaleDateString(tr('id-ID', 'en-GB'), { timeZone: 'UTC', day: 'numeric', month: 'short', year: 'numeric' })
  return summary.firstDate === summary.lastDate ? show(summary.firstDate) : `${show(summary.firstDate)} – ${show(summary.lastDate)}`
}

/** Daftar rencana (SCR-09; T-033, T-080): filters in the URL, newest first, cursor pages; managers start on "menunggu persetujuan". */
export default function PlanList() {
  const [params, setParams] = useSearchParams()
  const { can } = useAuth()
  const allowed = can(...VIEWERS)
  const effective = new URLSearchParams(params)
  if (!params.has('status') && can('plan:approve')) effective.set('status', 'pending_approval') // default is a visible, removable chip
  const query = planQuery(effective)

  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['plans', query],
    queryFn: () => fetchPlans(query),
    enabled: allowed,
    placeholderData: (previous) => previous,
    retry: (count, err) => !err?.status && count < 2,
  })
  const vehicles = useQuery({ queryKey: ['vehicles', 'all-100'], queryFn: () => api('/vehicles?limit=100'), enabled: allowed, staleTime: 300000 })
  const crew = useQuery({ queryKey: ['crew', 'driver-100'], queryFn: () => api('/crew?limit=100'), enabled: allowed, staleTime: 300000 })
  const rows = data?.data || []
  const names = {
    ...Object.fromEntries((vehicles.data?.data || []).map((v) => [v.id, v.plateNo])),
    ...Object.fromEntries((crew.data?.data || []).map((c) => [c.id, c.name])),
  }
  const chips = planChips(effective, { statusLabel: (s) => planStatus(s).label, names })
  const shownChips = chips.filter((c) => c.key !== 'status') // the status tabs already show that one

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    if (value || key === 'status') p.set(key, value) // status "" is kept: it switches the manager default off
    else p.delete(key)
    return p
  }, { replace: true })
  const clearAll = () => setParams(new URLSearchParams({ status: '' }), { replace: true })

  const goTo = (cursor) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    return p
  })

  if (!allowed) return <Alert tone="error">{tr('Anda tidak memiliki akses ke rencana distribusi.', 'You do not have access to distribution plans.')}</Alert>
  const builder = can(...BUILDERS)

  return (
    <div>
      <PageHeader
        title={tr('Daftar rencana', 'Plan list')}
        description={tr('Pantau status, setujui, atau buka rencana yang sudah disimpan.', 'Follow, approve or open the plans that were saved.')}
        actions={builder && <Link to="/plans/new" className="btn btn-primary"><Icon name="plus" />{tr('Rencana baru', 'New plan')}</Link>}
      />

      <Card bodyClassName="">
      <div role="group" aria-label={tr('Status rencana', 'Plan status')} className="flex gap-1 overflow-x-auto border-b border-line px-2 [scrollbar-width:none]">
        {['', ...PLAN_STATUSES].map((value) => {
          const current = (effective.get('status') || '') === value
          return (
            <button key={value || 'all'} type="button" aria-pressed={current} onClick={() => setFilter('status', value)}
              className={`-mb-px border-b-2 px-3 py-2.5 text-[13px] font-medium whitespace-nowrap transition-colors ${current ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-600 hover:text-slate-900'}`}>
              {value ? planStatus(value).label : tr('Semua', 'All')}
            </button>
          )
        })}
      </div>

      <form role="search" aria-label={tr('Filter rencana', 'Plan filters')} onSubmit={(e) => e.preventDefault()} className="grid grid-cols-2 gap-2 border-b border-line p-3 sm:grid-cols-3 lg:grid-cols-5">
        <label className="block"><span className="field-label">{tr('Kode rencana / permintaan', 'Plan / request code')}</span>
          <input type="search" value={params.get('request') || ''} onChange={(e) => setFilter('request', e.target.value)} placeholder="DP-… / DR-…" className="input" /></label>
        <label className="block"><span className="field-label">{tr('Tanggal perjalanan dari', 'Trip date from')}</span>
          <input type="date" value={params.get('from') || ''} onChange={(e) => setFilter('from', e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">{tr('Sampai', 'To')}</span>
          <input type="date" value={params.get('to') || ''} onChange={(e) => setFilter('to', e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">{tr('Kendaraan', 'Vehicle')}</span>
          <select value={params.get('vehicle') || ''} onChange={(e) => setFilter('vehicle', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {(vehicles.data?.data || []).map((v) => <option key={v.id} value={v.id}>{v.plateNo}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">{tr('Sopir', 'Driver')}</span>
          <select value={params.get('driver') || ''} onChange={(e) => setFilter('driver', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {(crew.data?.data || []).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </label>
      </form>

      <div className={shownChips.length ? 'flex flex-wrap items-center gap-2 border-b border-line px-3 py-2' : 'hidden'}>
        {shownChips.length > 0 && <span className="text-sm text-slate-700">{tr('Filter aktif:', 'Active filters:')}</span>}
        {shownChips.map((c) => (
          <button key={c.key} type="button" onClick={() => setFilter(c.key, '')} aria-label={tr(`Hapus filter ${c.label}`, `Remove filter ${c.label}`)}
            className="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-3 py-1 text-xs text-slate-800">
            {c.label}<Icon name="x" className="size-3" />
          </button>
        ))}
        {shownChips.length > 0 && <button type="button" onClick={clearAll} className="btn btn-ghost btn-sm">{tr('Hapus filter', 'Clear filters')}</button>}
      </div>

      {error && <Alert tone="error" className="m-3">{tr('Rencana tidak dapat dimuat', 'Plans could not be loaded')}: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? tr('Memuat rencana', 'Loading plans') : tr(`Menampilkan ${rows.length} rencana`, `Showing ${rows.length} plans`)}</p>

        {isLoading ? <div className="px-4"><Loading label={tr('Memuat rencana…', 'Loading plans…')} /></div> : rows.length === 0 ? (
          <EmptyState icon="clipboard" title={chips.length ? tr('Tidak ada rencana yang cocok', 'No matching plans') : tr('Belum ada rencana', 'No plans yet')}
            action={<div className="flex flex-wrap justify-center gap-2">
              {chips.length > 0 && <button type="button" onClick={clearAll} className="btn btn-secondary">{tr('Lihat semua rencana', 'Show all plans')}</button>}
              {builder && <Link to="/plans/new" className="btn btn-secondary">{tr('Buat rencana', 'Create plan')}</Link>}
            </div>}>
            {chips.length ? tr('Ubah atau hapus filter.', 'Change or clear the filters.') : tr('Rencana muncul di sini setelah disimpan.', 'Plans appear here once saved.')}
          </EmptyState>
        ) : (
          <div className="relative overflow-x-auto">
            <table className="table">
              <caption className="sr-only">{tr('Rencana distribusi', 'Distribution plans')}</caption>
              <thead>
                <tr>
                  <th scope="col">{tr('Rencana', 'Plan')}</th>
                  <th scope="col">Status</th>
                  <th scope="col">{tr('Tanggal perjalanan', 'Trip date')}</th>
                  <th scope="col">{tr('Isi rencana', 'Contents')}</th>
                  <th scope="col">{tr('Kendaraan', 'Vehicles')}</th>
                  <th scope="col">{tr('Penyusun', 'Author')}</th>
                  <th scope="col">{tr('Langkah terakhir', 'Latest step')}</th>
                </tr>
              </thead>
              <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
                {rows.map((p) => (
                  <tr key={p.id} data-testid="plan-row">
                    <td><Link to={`/plans/${p.id}`} className="link font-mono whitespace-nowrap">{p.code}</Link> <span className="text-xs text-slate-500">v{p.version}</span></td>
                    <td><StatusBadge kind="plan" status={p.status} /></td>
                    <td className="whitespace-nowrap text-slate-900">{tripDates(p.summary)}</td>
                    <td className="whitespace-nowrap text-slate-600">{p.summary ? tr(`${p.summary.trips} perjalanan · ${p.summary.requests} permintaan`, `${p.summary.trips} trip(s) · ${p.summary.requests} request(s)`) : '—'}</td>
                    <td className="text-slate-600">{p.summary?.vehicles.length ? `${p.summary.vehicles.slice(0, 2).join(', ')}${p.summary.vehicles.length > 2 ? ` +${p.summary.vehicles.length - 2}` : ''}` : '—'}</td>
                    <td className="text-slate-700">{p.createdBy || '—'}</td>
                    <td className="text-xs text-slate-600">{p.approvedAt ? <>{tr('Disetujui', 'Approved')}<br />{formatWib(p.approvedAt)}</> : p.submittedAt ? <>{tr('Diajukan', 'Submitted')}<br />{formatWib(p.submittedAt)}</> : tr('Belum diajukan', 'Not submitted yet')}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination meta={data?.meta} onGo={goTo} />
      </Card>
    </div>
  )
}
