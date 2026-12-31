import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { listWorkOrders } from '../api/workOrders'
import { useAuth } from '../auth/AuthContext'
import { ErrorState } from '../components/feedback'
import TableColumns from '../components/TableColumns'
import { Alert, Badge, Card, EmptyState, Loading, PageHeader, Pagination, Segmented, StatusBadge } from '../components/ui'
import { formatDate } from '../format'
import { tr } from '../i18n'
import { crewNames, timeOf } from './WorkOrderModel'

const KEYS = ['q', 'from', 'to', 'crew', 'cursor']

/** Work orders (SPK): one per trip of an approved plan; open one to choose its crew or print it. */
export default function WorkOrders() {
  const [params, setParams] = useSearchParams()
  const { can } = useAuth()
  const allowed = can('trip:view')
  const query = new URLSearchParams([...params].filter(([k, v]) => v && KEYS.includes(k))).toString()
  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['work-orders', query], queryFn: () => listWorkOrders(query), enabled: allowed, placeholderData: (previous) => previous,
  })
  const rows = data?.data || []
  const set = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (key !== 'cursor') p.delete('cursor')
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  }, { replace: key !== 'cursor' })

  if (!allowed) return <Alert tone="error">{tr('Anda tidak memiliki akses ke surat perintah kerja.', 'You do not have access to work orders.')}</Alert>

  return (
    <div>
      <PageHeader title={tr('Surat perintah kerja', 'Work orders')} actions={can('fleet:view') && <Link to="/attendance" className="btn btn-secondary">{tr('Kehadiran kru', 'Crew attendance')}</Link>} />
      <Card bodyClassName="">
        <div className="flex flex-wrap items-end gap-3 border-b border-line p-3">
          <label className="block min-w-48 flex-1"><span className="field-label">{tr('Cari', 'Search')}</span>
            <input type="search" className="input" placeholder={tr('Nomor SPK, perjalanan, nomor polisi', 'Work order, trip or plate number')} value={params.get('q') || ''} onChange={(e) => set('q', e.target.value)} /></label>
          <label className="block"><span className="field-label">{tr('Dari tanggal', 'From')}</span>
            <input type="date" className="input" value={params.get('from') || ''} onChange={(e) => set('from', e.target.value)} /></label>
          <label className="block"><span className="field-label">{tr('Sampai', 'To')}</span>
            <input type="date" className="input" min={params.get('from') || undefined} value={params.get('to') || ''} onChange={(e) => set('to', e.target.value)} /></label>
          <Segmented label={tr('Kru', 'Crew')} value={params.get('crew') || ''} onChange={(v) => set('crew', v)}
            options={[['', tr('Semua', 'All')], ['missing', tr('Belum dipilih', 'Not chosen')], ['chosen', tr('Sudah dipilih', 'Chosen')]]} />
        </div>
        {error ? <ErrorState error={error} onRetry={() => refetch()} title={tr('Surat perintah kerja tidak dapat dimuat', 'Work orders could not be loaded')} />
          : isLoading ? <div className="px-4"><Loading /></div>
            : rows.length === 0 ? <EmptyState icon="clipboard" title={tr('Tidak ada surat perintah kerja', 'No work orders')}>{tr('SPK terbit saat rencana distribusi disetujui.', 'They are issued when a distribution plan is approved.')}</EmptyState>
              : (
                <TableColumns id="work-orders">
                  <table className="table">
                    <caption className="sr-only">{tr('Surat perintah kerja', 'Work orders')}</caption>
                    <thead><tr>
                      <th scope="col">{tr('Nomor SPK', 'Work order')}</th><th scope="col">{tr('Tanggal', 'Date')}</th><th scope="col">{tr('Berangkat', 'Departure')}</th><th scope="col">{tr('Kendaraan', 'Vehicle')}</th>
                      <th scope="col">{tr('Sopir', 'Driver')}</th><th scope="col">{tr('Kernet', 'Helpers')}</th><th scope="col">{tr('Rute', 'Route')}</th><th scope="col">{tr('Perjalanan', 'Trip')}</th><th scope="col">{tr('Rencana', 'Plan')}</th><th scope="col">Status</th>
                    </tr></thead>
                    <tbody>
                      {rows.map((w) => (
                        <tr key={w.id}>
                          <td><Link to={`/work-orders/${w.id}`} className="link font-mono whitespace-nowrap">{w.spkNo}</Link></td>
                          <td className="whitespace-nowrap">{formatDate(w.tripDate)}</td>
                          <td>{timeOf(w.departAt)}</td>
                          <td className="whitespace-nowrap">{w.vehicle?.plateNo || '—'}</td>
                          <td>{crewNames(w.crew, true) || (w.status === 'cancelled' ? '—' : <Badge tone="amber">{tr('Belum dipilih', 'Not chosen')}</Badge>)}</td>
                          <td>{crewNames(w.crew, false) || '—'}</td>
                          <td className="max-w-72 truncate" title={w.route.join(' → ')}>{w.route.join(' → ') || '—'}</td>
                          <td className="font-mono whitespace-nowrap">{w.tripCode}</td>
                          <td><Link to={`/plans/${w.plan.id}`} className="link font-mono whitespace-nowrap">{w.plan.code}</Link></td>
                          <td><StatusBadge kind="trip" status={w.status} /></td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </TableColumns>
              )}
        <Pagination meta={data?.meta} onGo={(cursor) => set('cursor', cursor)} />
      </Card>
    </div>
  )
}
