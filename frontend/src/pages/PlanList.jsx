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

/** Daftar rencana (SCR-09; T-033, T-080): filters in the URL, newest first, cursor pages; managers start on "menunggu persetujuan". */
export default function PlanList() {
  const [params, setParams] = useSearchParams()
  const { hasRole } = useAuth()
  const allowed = hasRole(...VIEWERS)
  const effective = new URLSearchParams(params)
  if (!params.has('status') && hasRole('manager')) effective.set('status', 'pending_approval') // default is a visible, removable chip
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

  if (!allowed) return <Alert tone="error">Anda tidak memiliki akses ke rencana distribusi.</Alert>
  const builder = hasRole(...BUILDERS)

  return (
    <div>
      <PageHeader
        title="Rencana distribusi"
        description="Rencana mengelompokkan order menjadi perjalanan dengan kendaraan dan kru. Rencana yang menunggu persetujuan perlu Manager Distribusi yang bukan penyusunnya."
        actions={builder && <Link to="/plans/new" className="btn btn-primary"><Icon name="plus" />Rencana baru</Link>}
      />

      <form role="search" aria-label="Filter rencana" onSubmit={(e) => e.preventDefault()} className="card mb-4 grid gap-3 p-4 text-sm sm:grid-cols-2 xl:grid-cols-3">
        <label className="block"><span className="field-label">Status</span>
          <select value={effective.get('status') || ''} onChange={(e) => setFilter('status', e.target.value)} className="input">
            <option value="">Semua</option>
            {PLAN_STATUSES.map((s) => <option key={s} value={s}>{planStatus(s).label}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">Tanggal perjalanan dari</span>
          <input type="date" value={params.get('from') || ''} onChange={(e) => setFilter('from', e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">Tanggal perjalanan sampai</span>
          <input type="date" value={params.get('to') || ''} onChange={(e) => setFilter('to', e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">Kendaraan</span>
          <select value={params.get('vehicle') || ''} onChange={(e) => setFilter('vehicle', e.target.value)} className="input">
            <option value="">Semua</option>
            {(vehicles.data?.data || []).map((v) => <option key={v.id} value={v.id}>{v.plateNo}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">Supir</span>
          <select value={params.get('driver') || ''} onChange={(e) => setFilter('driver', e.target.value)} className="input">
            <option value="">Semua</option>
            {(crew.data?.data || []).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </label>
        <label className="block"><span className="field-label">Kode request</span>
          <input type="search" value={params.get('request') || ''} onChange={(e) => setFilter('request', e.target.value)} placeholder="DR-…" className="input" /></label>
      </form>

      <div className="mb-3 flex flex-wrap items-center gap-2">
        {chips.length > 0 && <span className="text-sm text-slate-700">Filter aktif:</span>}
        {chips.map((c) => (
          <button key={c.key} type="button" onClick={() => setFilter(c.key, '')} aria-label={`Hapus filter ${c.label}`}
            className="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-3 py-1 text-xs text-slate-800">
            {c.label}<Icon name="x" className="size-3" />
          </button>
        ))}
        {chips.length > 0 && <button type="button" onClick={clearAll} className="btn btn-ghost btn-sm">Hapus filter</button>}
      </div>

      {error && <Alert tone="error" className="mb-4">Rencana tidak dapat dimuat: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? 'Memuat rencana' : `Menampilkan ${rows.length} rencana`}</p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading label="Memuat rencana…" /></div> : rows.length === 0 ? (
          <EmptyState icon="clipboard" title={chips.length ? 'Tidak ada rencana yang cocok' : 'Belum ada rencana'}
            action={builder && <Link to="/plans/new" className="btn btn-secondary">Buat rencana</Link>}>
            {chips.length ? 'Ubah atau hapus filter.' : 'Rencana muncul di sini setelah disimpan.'}
          </EmptyState>
        ) : (
          <div className="relative overflow-x-auto">
            <table className="table">
              <caption className="sr-only">Rencana distribusi</caption>
              <thead>
                <tr>
                  <th scope="col">Kode</th>
                  <th scope="col">Status</th>
                  <th scope="col">Versi</th>
                  <th scope="col">Penyusun</th>
                  <th scope="col">Diajukan</th>
                  <th scope="col">Disetujui</th>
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
