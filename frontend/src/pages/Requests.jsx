import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { EmptyView, ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Badge, Card, PageHeader, Pagination, PriorityBadge, StatusBadge } from '../components/ui'
import { formatDateTime } from '../format'
import { ENTRY_ROLES, cargoGap, originInfo } from './RequestModel'

const STATUS_OPTIONS = [
  ['', 'Semua status'], ['draft', 'Draf'], ['in_review', 'Ditinjau'], ['revision', 'Perlu revisi'], ['validated', 'Siap direncanakan'],
  ['planned', 'Direncanakan'], ['closed', 'Selesai'], ['cancelled', 'Dibatalkan'],
]
const SOURCE_OPTIONS = [['', 'Semua asal'], ['manual', 'Manual'], ['erp', 'ERP']]

/** SCR-02a daftar request: every request the role may see, newest first. Filters live in the URL. */
export default function Requests() {
  const { hasRole } = useAuth()
  const canEnter = hasRole(...ENTRY_ROLES)
  const [params, setParams] = useSearchParams()
  const status = params.get('status') || ''
  const source = params.get('source') || ''
  const cursor = params.get('cursor') || ''

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  })

  const qs = new URLSearchParams({ limit: '25', sort: 'created' })
  if (status) qs.set('status', status)
  if (source) qs.set('source', source)
  if (cursor) qs.set('cursor', cursor)
  const query = useQuery({ queryKey: ['requests', 'list', qs.toString()], queryFn: () => api(`/requests?${qs}`), placeholderData: (p) => p })
  const items = query.data?.data || []
  const filtered = Boolean(status || source)
  const newButton = canEnter && <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />Input request</Link>

  return (
    <div>
      <PageHeader title="Request" description="Semua request distribusi yang dapat Anda lihat, terbaru lebih dulu. Buka satu request untuk melihat statusnya." actions={newButton} />

      <Card className="mb-4" bodyClassName="p-4">
        <section aria-label="Filter" className="flex flex-wrap items-end gap-3">
          <label className="flex min-w-44 flex-col gap-1 text-sm">
            <span className="text-xs font-medium text-slate-500">Status</span>
            <select value={status} onChange={(e) => setFilter('status', e.target.value)} className="border px-3 py-2">
              {STATUS_OPTIONS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </label>
          <label className="flex min-w-36 flex-col gap-1 text-sm">
            <span className="text-xs font-medium text-slate-500">Asal</span>
            <select value={source} onChange={(e) => setFilter('source', e.target.value)} className="border px-3 py-2">
              {SOURCE_OPTIONS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </label>
          {filtered && <button type="button" className="btn btn-ghost btn-sm" onClick={() => setParams(new URLSearchParams())}>Atur ulang filter</button>}
        </section>
      </Card>

      <Card bodyClassName="">
        {query.isLoading ? <div className="px-5"><LoadingState label="Memuat request…" /></div>
          : query.error && !query.data ? <ErrorState error={query.error} onRetry={() => query.refetch()} title="Request tidak dapat dimuat" />
          : items.length === 0 ? (
            <EmptyView icon="inbox" title={filtered ? 'Tidak ada request yang cocok' : 'Belum ada request'}
              action={filtered ? <button type="button" className="btn btn-secondary" onClick={() => setParams(new URLSearchParams())}>Atur ulang filter</button> : newButton}>
              {filtered ? 'Coba status atau asal lain.' : canEnter ? 'Input permintaan pertama dari pemohon untuk memulai.' : 'Request akan muncul di sini setelah Admin Distribusi menginputnya atau ERP menariknya.'}
            </EmptyView>
          ) : (
            <div className="relative overflow-x-auto">
              <table className="table">
                <caption className="sr-only">Request distribusi</caption>
                <thead>
                  <tr>
                    <th scope="col">Request</th><th scope="col">Asal</th><th scope="col">Jenis</th><th scope="col">Prioritas</th><th scope="col">Dibutuhkan</th><th scope="col">Status</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((r) => {
                    const o = originInfo(r.source)
                    const gaps = ['draft', 'revision'].includes(r.status) ? cargoGap(r) : []
                    return (
                      <tr key={r.id}>
                        <td>
                          <Link to={`/requests/${r.id}`} className="link font-mono">{r.code}</Link>
                          {(r.requesterName || r.requester?.name) && <p className="text-xs text-slate-500">{r.requesterName || r.requester.name}</p>}
                          {gaps.length > 0 && <p className="text-xs text-amber-700">Belum lengkap: {gaps.join(', ')}</p>}
                        </td>
                        <td><Badge tone={o.tone} title={o.hint}>{o.label}</Badge></td>
                        <td className="text-slate-700">{r.type?.name || r.type?.code}</td>
                        <td><PriorityBadge priority={r.priority} /></td>
                        <td className="text-slate-700">{formatDateTime(r.neededBy)}</td>
                        <td><StatusBadge status={r.status} /></td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          )}
        <Pagination meta={query.data?.meta} onGo={(c) => setParams((prev) => { const p = new URLSearchParams(prev); if (c) p.set('cursor', c); else p.delete('cursor'); return p })} />
      </Card>
    </div>
  )
}
