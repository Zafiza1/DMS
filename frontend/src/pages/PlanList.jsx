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
        title={tr('Rencana distribusi', 'Distribution plans')}
        description={tr('Rencana mengelompokkan order menjadi perjalanan dengan kendaraan dan kru. Rencana yang menunggu persetujuan perlu Manager Distribusi yang bukan penyusunnya.', 'A plan groups orders into trips with vehicles and crew. A plan awaiting approval needs a Distribution Manager other than its author.')}
        actions={builder && <Link to="/plans/new" className="btn btn-primary"><Icon name="plus" />{tr('Rencana baru', 'New plan')}</Link>}
      />

      <form role="search" aria-label={tr('Filter rencana', 'Plan filters')} onSubmit={(e) => e.preventDefault()} className="card mb-4 grid gap-3 p-4 text-sm sm:grid-cols-2 xl:grid-cols-3">
        <label className="block"><span className="field-label">Status</span>
          <select value={effective.get('status') || ''} onChange={(e) => setFilter('status', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {PLAN_STATUSES.map((s) => <option key={s} value={s}>{planStatus(s).label}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">{tr('Tanggal perjalanan dari', 'Trip date from')}</span>
          <input type="date" value={params.get('from') || ''} onChange={(e) => setFilter('from', e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">{tr('Tanggal perjalanan sampai', 'Trip date to')}</span>
          <input type="date" value={params.get('to') || ''} onChange={(e) => setFilter('to', e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">{tr('Kendaraan', 'Vehicle')}</span>
          <select value={params.get('vehicle') || ''} onChange={(e) => setFilter('vehicle', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {(vehicles.data?.data || []).map((v) => <option key={v.id} value={v.id}>{v.plateNo}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">{tr('Supir', 'Driver')}</span>
          <select value={params.get('driver') || ''} onChange={(e) => setFilter('driver', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {(crew.data?.data || []).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">{tr('Kode request', 'Request code')}</span>
          <input type="search" value={params.get('request') || ''} onChange={(e) => setFilter('request', e.target.value)} placeholder="DR-…" className="input" /></label>
      </form>

      <div className="mb-3 flex flex-wrap items-center gap-2">
        {chips.length > 0 && <span className="text-sm text-slate-700">{tr('Filter aktif:', 'Active filters:')}</span>}
        {chips.map((c) => (
          <button key={c.key} type="button" onClick={() => setFilter(c.key, '')} aria-label={tr(`Hapus filter ${c.label}`, `Remove filter ${c.label}`)}
            className="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-3 py-1 text-xs text-slate-800">
            {c.label}<Icon name="x" className="size-3" />
          </button>
        ))}
        {chips.length > 0 && <button type="button" onClick={clearAll} className="btn btn-ghost btn-sm">{tr('Hapus filter', 'Clear filters')}</button>}
      </div>

      {error && <Alert tone="error" className="mb-4">{tr('Rencana tidak dapat dimuat', 'Plans could not be loaded')}: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? tr('Memuat rencana', 'Loading plans') : tr(`Menampilkan ${rows.length} rencana`, `Showing ${rows.length} plans`)}</p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading label={tr('Memuat rencana…', 'Loading plans…')} /></div> : rows.length === 0 ? (
          <EmptyState icon="clipboard" title={chips.length ? tr('Tidak ada rencana yang cocok', 'No matching plans') : tr('Belum ada rencana', 'No plans yet')}
            action={builder && <Link to="/plans/new" className="btn btn-secondary">{tr('Buat rencana', 'Create plan')}</Link>}>
            {chips.length ? tr('Ubah atau hapus filter.', 'Change or clear the filters.') : tr('Rencana muncul di sini setelah disimpan.', 'Plans appear here once saved.')}
          </EmptyState>
        ) : (
          <div className="relative overflow-x-auto">
            <table className="table">
              <caption className="sr-only">{tr('Rencana distribusi', 'Distribution plans')}</caption>
              <thead>
                <tr>
                  <th scope="col">{tr('Kode', 'Code')}</th>
                  <th scope="col">Status</th>
                  <th scope="col">{tr('Versi', 'Version')}</th>
                  <th scope="col">{tr('Penyusun', 'Author')}</th>
                  <th scope="col">{tr('Diajukan', 'Submitted')}</th>
                  <th scope="col">{tr('Disetujui', 'Approved')}</th>
                </tr>
              </thead>
              <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
                {rows.map((p) => (
                  <tr key={p.id} data-testid="plan-row">
                    <td><Link to={`/plans/${p.id}`} className="link font-mono">{p.code}</Link></td>
                    <td><StatusBadge kind="plan" status={p.status} /></td>
                    <td className="text-slate-600">v{p.version}</td>
                    <td className="text-slate-700">{p.createdBy || '—'}</td>
                    <td className="text-slate-600">{formatWib(p.submittedAt)}</td>
                    <td className="text-slate-600">{formatWib(p.approvedAt)}</td>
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
