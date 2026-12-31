import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { listRequestHistory } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import { ErrorState } from '../components/feedback'
import TableColumns from '../components/TableColumns'
import { Alert, Card, EmptyState, Loading, PageHeader } from '../components/ui'
import { formatDateTime } from '../format'
import { tr } from '../i18n'
import { HISTORY_ACTIONS, historyAction, historyActor, historyDetail } from './RequestHistoryModel'

const FILTERS = ['q', 'action', 'from', 'to']

/** Log of every step of every request: who did what, and when. */
export default function RequestHistory() {
  const [params, setParams] = useSearchParams()
  const { can } = useAuth()
  const allowed = can('request:view')
  const query = new URLSearchParams([...params].filter(([k, v]) => v && [...FILTERS, 'cursor'].includes(k))).toString()
  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['request-history', query], queryFn: () => listRequestHistory(query), enabled: allowed, placeholderData: (previous) => previous,
  })
  const rows = data?.data || []
  const set = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (key !== 'cursor') p.delete('cursor')
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  }, { replace: key !== 'cursor' })

  if (!allowed) return <Alert tone="error">{tr('Anda tidak memiliki akses ke permintaan.', 'You do not have access to requests.')}</Alert>

  return (
    <div>
      <PageHeader title={tr('Riwayat permintaan', 'Request history')} />
      <Card bodyClassName="">
        <form role="search" aria-label={tr('Filter riwayat', 'History filters')} onSubmit={(e) => e.preventDefault()} className="grid grid-cols-2 gap-2 border-b border-line p-3 lg:grid-cols-4">
          <label className="block"><span className="field-label">{tr('Kode permintaan / referensi', 'Request code / reference')}</span>
            <input type="search" className="input" placeholder="DR-… / SO-…" value={params.get('q') || ''} onChange={(e) => set('q', e.target.value)} /></label>
          <label className="block"><span className="field-label">{tr('Kegiatan', 'Activity')}</span>
            <select className="input" value={params.get('action') || ''} onChange={(e) => set('action', e.target.value)}>
              <option value="">{tr('Semua', 'All')}</option>
              {HISTORY_ACTIONS().map(([code, label]) => <option key={code} value={code}>{label}</option>)}
            </select></label>
          <label className="block"><span className="field-label">{tr('Dari tanggal', 'From')}</span>
            <input type="date" className="input" value={params.get('from') || ''} onChange={(e) => set('from', e.target.value)} /></label>
          <label className="block"><span className="field-label">{tr('Sampai', 'To')}</span>
            <input type="date" className="input" min={params.get('from') || undefined} value={params.get('to') || ''} onChange={(e) => set('to', e.target.value)} /></label>
        </form>
        {error ? <ErrorState error={error} onRetry={() => refetch()} title={tr('Riwayat tidak dapat dimuat', 'The history could not be loaded')} />
          : isLoading ? <div className="px-4"><Loading /></div>
            : rows.length === 0 ? <EmptyState icon="history" title={tr('Tidak ada riwayat yang cocok', 'No matching history')} />
              : (
                <TableColumns id="request-history">
                  <table className="table">
                    <caption className="sr-only">{tr('Riwayat permintaan', 'Request history')}</caption>
                    <thead><tr>
                      <th scope="col">{tr('Waktu', 'Time')}</th><th scope="col">{tr('Permintaan', 'Request')}</th><th scope="col">{tr('Referensi', 'Reference')}</th>
                      <th scope="col">{tr('Kegiatan', 'Activity')}</th><th scope="col">{tr('Oleh', 'By')}</th><th scope="col">{tr('Rincian', 'Details')}</th>
                    </tr></thead>
                    <tbody>
                      {rows.map((h) => (
                        <tr key={h.id}>
                          <td className="whitespace-nowrap text-slate-600">{formatDateTime(h.at)}</td>
                          <td><Link to={`/requests/${h.request.id}`} className="link font-mono whitespace-nowrap">{h.request.code || '—'}</Link></td>
                          <td className="whitespace-nowrap text-slate-600">{h.request.refNo || '—'}</td>
                          <td className="font-medium text-slate-900">{historyAction(h)}</td>
                          <td className="text-slate-700">{historyActor(h)}</td>
                          <td className="text-slate-600">{historyDetail(h) || '—'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </TableColumns>
              )}
        {(params.get('cursor') || data?.meta?.next_cursor) && (
          <div className="flex justify-end gap-2 border-t border-slate-100 px-4 py-3">
            {params.get('cursor') && <button type="button" className="btn btn-secondary btn-sm" onClick={() => set('cursor', '')}>{tr('Terbaru', 'Newest')}</button>}
            <button type="button" className="btn btn-secondary btn-sm" disabled={!data?.meta?.next_cursor} onClick={() => set('cursor', data.meta.next_cursor)}>{tr('Lebih lama', 'Older')}</button>
          </div>
        )}
      </Card>
    </div>
  )
}
