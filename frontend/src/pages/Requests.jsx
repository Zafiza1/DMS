import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Card, EmptyState, Loading, PageHeader, PriorityBadge, StatusBadge } from '../components/ui'
import { formatDateTime } from '../format'

/** The signed-in user's own distribution requests, newest first. */
export default function Requests() {
  const { hasRole } = useAuth()
  const seesAll = hasRole('planner', 'manager', 'admin', 'auditor')
  const canCreate = hasRole('requester', 'approver', 'planner', 'admin', 'manager')
  const { data, isLoading, error } = useQuery({
    queryKey: ['requests', 'mine'],
    queryFn: () => api('/requests?limit=50'),
  })
  const items = data?.data || []

  return (
    <div>
      <PageHeader
        title={seesAll ? 'Requests' : 'My requests'}
        description={seesAll
          ? 'All distribution requests you can see, newest first. Open one to see where it is in the process.'
          : 'Distribution requests you have submitted. Open one to see where it is in the process and what happens next.'}
        actions={canCreate && <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />New request</Link>}
      />

      {error && <Alert tone="error" className="mb-4">Could not load your requests: {error.message}</Alert>}

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading /></div> : error ? null : items.length === 0 ? (
          <EmptyState icon="inbox" title="No requests yet"
            action={canCreate && <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />Create your first request</Link>}>
            When you need goods delivered, picked up or moved, create a request. Your department head approves it, then Distribution plans the trip.
          </EmptyState>
        ) : (
          <div className="relative overflow-x-auto">
            <table className="table">
              <caption className="sr-only">My distribution requests</caption>
              <thead>
                <tr>
                  <th scope="col">Request</th>
                  <th scope="col">Type</th>
                  <th scope="col">Priority</th>
                  <th scope="col">Needed by</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                {items.map((r) => (
                  <tr key={r.id}>
                    <td>
                      <Link to={`/requests/${r.id}`} className="link font-mono">{r.code}</Link>
                      {r.requester?.name && <p className="text-xs text-slate-500">{r.requester.name}</p>}
                    </td>
                    <td className="text-slate-700">{r.type?.name || r.type?.code}</td>
                    <td><PriorityBadge priority={r.priority} emergency={r.isEmergency} /></td>
                    <td className="text-slate-700">{formatDateTime(r.neededBy)}</td>
                    <td><StatusBadge status={r.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>
    </div>
  )
}
