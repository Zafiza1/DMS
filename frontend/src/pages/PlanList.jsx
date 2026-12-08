import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Card, EmptyState, Loading, PageHeader, Pagination, Segmented, StatusBadge } from '../components/ui'
import { planStatus } from '../labels'
import { PLAN_STATUSES, VIEWERS, formatWib } from './PlanModel'

/** Distribution plans (T-033): newest first, filter by status, cursor pages; managers start on "awaiting approval". */
export default function PlanList() {
  const [params, setParams] = useSearchParams()
  const { hasRole } = useAuth()
  const allowed = hasRole(...VIEWERS)
  const status = params.has('status') ? params.get('status') : (hasRole('manager') ? 'pending_approval' : '')

  const query = new URLSearchParams({ limit: '25' })
  if (status) query.set('status', status)
  if (params.get('cursor')) query.set('cursor', params.get('cursor'))

  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['plans', query.toString()],
    queryFn: () => api(`/plans?${query}`),
    enabled: allowed,
    placeholderData: (previous) => previous,
    retry: (count, err) => !err?.status && count < 2,
  })
  const rows = data?.data || []

  const setStatus = (value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    p.set('status', value)
    return p
  })
  const goTo = (cursor) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    return p
  })

  if (!allowed) return <Alert tone="error">You do not have access to distribution plans.</Alert>
  const builder = hasRole('planner', 'manager')

  return (
    <div>
      <PageHeader
        title="Distribution plans"
        description={hasRole('manager')
          ? 'A plan groups requests into trips with a vehicle and crew. Plans awaiting approval need a Distribution Manager who did not build them.'
          : 'A plan groups requests into trips with a vehicle and crew. Planners build them from the request queue; a Distribution Manager approves them.'}
        actions={builder && <Link to="/queue?status=validated&inPlan=0" className="btn btn-primary"><Icon name="plus" />New plan from queue</Link>}
      />

      <div className="mb-4">
        <Segmented label="Plan status" value={status} onChange={setStatus}
          options={[['', 'All'], ...PLAN_STATUSES.map((s) => [s, planStatus(s).label])]} />
      </div>

      {error && <Alert tone="error" className="mb-4">Could not load plans: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? 'Loading plans' : `${rows.length} plan(s) shown`}</p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading label="Loading plans…" /></div> : rows.length === 0 ? (
          <EmptyState icon="clipboard" title={status ? `No plans ${planStatus(status).label.toLowerCase()}` : 'No plans yet'}
            action={builder && <Link to="/queue?status=validated&inPlan=0" className="btn btn-secondary">Go to the request queue</Link>}>
            {status === 'pending_approval' ? 'Nothing is waiting for approval right now.' : 'Plans appear here once a planner saves one.'}
          </EmptyState>
        ) : (
          <div className="relative overflow-x-auto">
            <table className="table">
              <caption className="sr-only">Distribution plans</caption>
              <thead>
                <tr>
                  <th scope="col">Plan</th>
                  <th scope="col">Status</th>
                  <th scope="col">Version</th>
                  <th scope="col">Built by</th>
                  <th scope="col">Submitted</th>
                  <th scope="col">Approved</th>
                  <th scope="col"><span className="sr-only">Open</span></th>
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
                    <td className="text-right">
                      <Link to={`/plans/${p.id}`} className="btn btn-ghost btn-sm" aria-label={`Open ${p.code}`}>
                        {p.status === 'pending_approval' && hasRole('manager') ? 'Review' : 'Open'}<Icon name="chevronRight" className="size-3.5" />
                      </Link>
                    </td>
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
