import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { PLAN_STATUSES, PLAN_STATUS_STYLES, VIEWERS, formatWib, humanStatus } from './PlanModel'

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

  if (!allowed) return <p role="alert" className="text-red-700">You do not have access to distribution plans.</p>

  return (
    <div>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-bold">Distribution plans</h1>
        {hasRole('planner', 'manager') && (
          <Link to="/queue?status=validated&inPlan=0" className="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">+ New plan from queue</Link>
        )}
      </div>

      <section aria-label="Filters" className="mb-4 flex flex-wrap gap-3 rounded-lg border bg-white p-3 text-sm">
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Status</span>
          <select value={status} onChange={(e) => setStatus(e.target.value)} className="rounded border px-2 py-1">
            <option value="">All statuses</option>
            {PLAN_STATUSES.map((s) => <option key={s} value={s}>{s === 'pending_approval' ? 'Awaiting approval' : humanStatus(s)}</option>)}
          </select>
        </label>
      </section>

      {error && <p role="alert" className="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-700">Could not load plans: {error.message}</p>}
      <p aria-live="polite" className="sr-only">{isLoading ? 'Loading plans' : `${rows.length} plan(s) shown`}</p>

      <div className="overflow-x-auto rounded-lg border bg-white">
        <table className="w-full text-sm">
          <caption className="sr-only">Distribution plans</caption>
          <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
            <tr>
              <th scope="col" className="px-3 py-2">Plan</th>
              <th scope="col" className="px-3 py-2">Status</th>
              <th scope="col" className="px-3 py-2">Version</th>
              <th scope="col" className="px-3 py-2">Created by</th>
              <th scope="col" className="px-3 py-2">Submitted</th>
              <th scope="col" className="px-3 py-2">Approved</th>
            </tr>
          </thead>
          <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
            {isLoading && <tr><td colSpan={6} className="px-3 py-6 text-center text-gray-400">Loading…</td></tr>}
            {!isLoading && rows.length === 0 && <tr><td colSpan={6} className="px-3 py-6 text-center text-gray-400">No plans match this filter</td></tr>}
            {rows.map((p) => (
              <tr key={p.id} data-testid="plan-row" className="border-t hover:bg-gray-50">
                <td className="px-3 py-2 font-mono"><Link to={`/plans/${p.id}`} className="text-blue-600 hover:underline">{p.code}</Link></td>
                <td className="px-3 py-2"><span className={`rounded px-2 py-0.5 text-xs ${PLAN_STATUS_STYLES[p.status] || ''}`}>{humanStatus(p.status)}</span></td>
                <td className="px-3 py-2">v{p.version}</td>
                <td className="px-3 py-2">{p.createdBy || '—'}</td>
                <td className="px-3 py-2">{formatWib(p.submittedAt)}</td>
                <td className="px-3 py-2">{formatWib(p.approvedAt)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className="mt-3 flex justify-end gap-2 text-sm">
        <button onClick={() => goTo(data?.meta?.prev_cursor)} disabled={!data?.meta?.prev_cursor}
          className="rounded border px-3 py-1 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40">‹ Previous</button>
        <button onClick={() => goTo(data?.meta?.next_cursor)} disabled={!data?.meta?.next_cursor}
          className="rounded border px-3 py-1 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40">Next ›</button>
      </div>
    </div>
  )
}
