import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { getAttendance, markAttendance } from '../api/workOrders'
import { useAuth } from '../auth/AuthContext'
import { ApiError, ErrorState } from '../components/feedback'
import TableColumns from '../components/TableColumns'
import { Badge, Card, EmptyState, Loading, PageHeader } from '../components/ui'
import { formatDate } from '../format'
import { tr } from '../i18n'
import { CREW_ROLES } from './FleetModel'
import { presenceText } from './WorkOrderModel'

/** Drivers and helpers present today; only they can be chosen on a work order. */
export default function Attendance() {
  const qc = useQueryClient()
  const { can } = useAuth()
  const canMark = can('trip:assign')
  const [q, setQ] = useState('')
  const { data, isLoading, error, refetch } = useQuery({ queryKey: ['attendance'], queryFn: getAttendance, refetchInterval: 60_000 })
  const mark = useMutation({
    mutationFn: ({ id, present }) => markAttendance(id, present),
    onSuccess: (answer) => { qc.setQueryData(['attendance'], answer); qc.invalidateQueries({ queryKey: ['crew-options'] }) },
  })
  const all = data?.data || []
  const rows = all.filter((c) => c.name.toLowerCase().includes(q.trim().toLowerCase()))
  const roles = Object.fromEntries(CREW_ROLES)

  return (
    <div>
      <PageHeader title={tr('Kehadiran kru', 'Crew attendance')}
        meta={data && <Badge tone="emerald">{tr(`${all.filter((c) => c.present).length} dari ${all.length} hadir`, `${all.filter((c) => c.present).length} of ${all.length} present`)} · {formatDate(data.meta.date)}</Badge>} />
      <ApiError error={mark.error} />
      <Card bodyClassName="">
        <div className="border-b border-line p-3"><input type="search" aria-label={tr('Cari nama', 'Search by name')} placeholder={tr('Cari nama', 'Search by name')} className="input max-w-xs" value={q} onChange={(e) => setQ(e.target.value)} /></div>
        {error ? <ErrorState error={error} onRetry={() => refetch()} title={tr('Kehadiran tidak dapat dimuat', 'Attendance could not be loaded')} />
          : isLoading ? <div className="px-4"><Loading /></div>
            : rows.length === 0 ? <EmptyState icon="users" title={tr('Tidak ada nama yang cocok', 'No matching names')} />
              : (
                <TableColumns id="attendance">
                  <table className="table">
                    <caption className="sr-only">{tr('Kehadiran kru hari ini', 'Crew attendance today')}</caption>
                    <thead><tr><th scope="col">{tr('Nama', 'Name')}</th><th scope="col">{tr('Peran', 'Role')}</th><th scope="col">{tr('Kehadiran', 'Attendance')}</th><th scope="col">{tr('Sumber', 'Source')}</th>{canMark && <th scope="col">{tr('Catat', 'Record')}</th>}</tr></thead>
                    <tbody>
                      {rows.map((c) => (
                        <tr key={c.crewMemberId}>
                          <td className="font-medium text-slate-900">{c.name}</td>
                          <td>{roles[c.role] || c.role}</td>
                          <td><Badge tone={c.present ? 'emerald' : 'slate'} dot>{c.present ? tr('Hadir', 'Present') : tr('Tidak hadir', 'Not present')}</Badge></td>
                          <td className="text-slate-600">{presenceText(c)}</td>
                          {canMark && (
                            <td><button type="button" className="btn btn-secondary btn-sm" disabled={mark.isPending} aria-label={c.present ? tr(`Tandai ${c.name} tidak hadir`, `Mark ${c.name} as not present`) : tr(`Tandai ${c.name} hadir`, `Mark ${c.name} as present`)}
                              onClick={() => mark.mutate({ id: c.crewMemberId, present: !c.present })}>{c.present ? tr('Tidak hadir', 'Not present') : tr('Hadir', 'Present')}</button></td>
                          )}
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </TableColumns>
              )}
      </Card>
    </div>
  )
}
