import { useQuery } from '@tanstack/react-query'
import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Badge, Card, EmptyState, Loading, PageHeader, Pagination, PriorityBadge, StatusBadge } from '../components/ui'
import { formatDateTime } from '../format'
import { planStatus, priority as priorityInfo } from '../labels'
import { DEFAULTS, PRIORITIES, age, isOverdue, isPlannable, queueQuery } from './QueueModel'

/**
 * SCR-02 Distribution Queue (T-030, FR-010). Filters live in the URL so a queue view can be shared
 * and survives reload. Data: GET /requests (T-029) — filters, queue sorts, cursor pages, linkedPlan.
 */

const STATUS_OPTIONS = [
  ['submitted,in_review,validated', 'All open requests'],
  ['submitted', 'Awaiting department approval'],
  ['in_review', 'In review by Distribution'],
  ['validated', 'Ready to plan'],
  ['planned', 'Planned'],
  ['', 'All statuses'],
]
export default function Queue() {
  const [params, setParams] = useSearchParams()
  const navigate = useNavigate()
  const { hasRole } = useAuth()
  const canPlan = hasRole('planner', 'manager')
  // id -> code. Kept across pages of the same filters; cleared when a filter changes, because the
  // selection must describe requests the planner can still see as plannable.
  const [selected, setSelected] = useState({})
  const urlRegion = params.get('region') || ''
  const [region, setRegion] = useState(urlRegion)
  // Keep the input in step with the URL when the URL changes for another reason (Back/Forward, a link).
  // `seenUrlRegion` reacts to URL changes only; `appliedRegion` is what this page itself last wrote,
  // so its own (asynchronously applied) writes never overwrite what the planner is typing.
  const [seenUrlRegion, setSeenUrlRegion] = useState(urlRegion)
  const [appliedRegion, setAppliedRegion] = useState(urlRegion)
  if (urlRegion !== seenUrlRegion) {
    setSeenUrlRegion(urlRegion)
    if (urlRegion !== appliedRegion) {
      setAppliedRegion(urlRegion)
      setRegion(urlRegion)
    }
  }

  const value = (key) => (params.has(key) ? params.get(key) : (DEFAULTS[key] ?? ''))

  /**
   * Changing a filter returns to the first page and clears the selection. Functional update: safe
   * from delayed callers. Typed filters replace the history entry instead of adding one per key.
   */
  const setFilter = (key, next, { replace = false } = {}) => {
    setSelected({})
    setParams((prev) => {
      const p = new URLSearchParams(prev)
      p.delete('cursor')
      if (next === '' || next === false || next == null) {
        if (key in DEFAULTS) p.set(key, '')
        else p.delete(key)
      } else {
        p.set(key, next === true ? '1' : next)
      }
      return p
    }, { replace })
  }

  // Region waits for typing to settle; one character is too short to search, so it clears the filter.
  const typingTimer = useRef(null)
  useEffect(() => () => clearTimeout(typingTimer.current), [])
  const typeRegion = (text) => {
    setRegion(text)
    clearTimeout(typingTimer.current)
    typingTimer.current = setTimeout(() => {
      const trimmed = text.trim()
      const applied = trimmed.length >= 2 ? trimmed : ''
      setAppliedRegion(applied)
      if (applied !== (params.get('region') || '')) setFilter('region', applied, { replace: true })
    }, 400)
  }
  const regionTooShort = region.trim().length === 1

  const query = queueQuery(params)
  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['requests', 'queue', query],
    queryFn: () => api(`/requests?${query}`),
    placeholderData: (previous) => previous,
    retry: (count, err) => !err?.status && count < 2, // retry network failures only, never 4xx/5xx
  })
  const { data: types } = useQuery({ queryKey: ['request-types'], queryFn: () => api('/request-types'), staleTime: 300000 })

  const rows = useMemo(() => data?.data || [], [data])
  // A selected request that is visible but no longer plannable (planned, cancelled meanwhile) is dropped.
  const unplannableInView = new Set(rows.filter((r) => !isPlannable(r)).map((r) => r.id))
  const selectedIds = Object.keys(selected).filter((id) => !unplannableInView.has(id))
  const statusKnown = STATUS_OPTIONS.some(([v]) => v === value('status'))
  const priorities = value('priority') ? value('priority').split(',') : []

  const togglePriority = (p) => {
    const next = priorities.includes(p) ? priorities.filter((x) => x !== p) : [...priorities, p]
    setFilter('priority', PRIORITIES.filter((x) => next.includes(x)).join(','))
  }
  const toggleRow = (r) => setSelected((s) => {
    const next = { ...s }
    if (next[r.id]) delete next[r.id]
    else next[r.id] = r.code
    return next
  })
  const pageSelectable = rows.filter(isPlannable)
  const allOnPage = pageSelectable.length > 0 && pageSelectable.every((r) => selected[r.id])
  const togglePage = () => setSelected((s) => {
    const next = { ...s }
    pageSelectable.forEach((r) => { if (allOnPage) delete next[r.id]; else next[r.id] = r.code })
    return next
  })
  const plan = (ids) => navigate(`/plans/new?requests=${ids.join(',')}`)
  const goTo = (cursor) => {
    const p = new URLSearchParams(params)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    setParams(p)
  }
  const reset = () => {
    clearTimeout(typingTimer.current)
    setRegion('')
    setAppliedRegion('')
    setSelected({})
    setParams(new URLSearchParams())
  }

  const moreActive = ['type', 'dept', 'dueBefore', 'inPlan', 'overdue', 'emergency'].filter((k) => params.get(k)).length
  const typeName = Object.fromEntries((types || []).map((t) => [t.code, t.name]))

  return (
    <div className={selectedIds.length ? 'pb-20' : ''}>
      <PageHeader
        title="Request queue"
        description={canPlan
          ? 'Requests waiting for Distribution. Review the ones in review, then select validated requests and plan them into trips.'
          : 'Requests waiting for a decision. Open a request to approve, send back or reject it.'}
      />

      <Card className="mb-4" bodyClassName="p-4">
        <section aria-label="Filters" className="space-y-4">
          <div className="flex flex-wrap items-end gap-3">
            <label className="flex min-w-44 flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Show</span>
              <select value={value('status')} onChange={(e) => setFilter('status', e.target.value)} className="border px-3 py-2">
                {STATUS_OPTIONS.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
                {!statusKnown && <option value={value('status')}>Custom: {value('status')}</option>}
              </select>
            </label>
            <label className="flex min-w-56 flex-1 flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Search location</span>
              <span className="relative">
                <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input value={region} onChange={(e) => typeRegion(e.target.value)} placeholder="Location name or address, e.g. Gresik" maxLength={100}
                  aria-describedby={regionTooShort ? 'region-hint' : undefined} className="w-full border py-2 pr-3 pl-9" />
              </span>
              {regionTooShort && <span id="region-hint" className="text-xs text-amber-700">Type at least 2 characters</span>}
            </label>
            <label className="flex flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Sort by</span>
              <select value={value('sort')} onChange={(e) => setFilter('sort', e.target.value)} className="border px-3 py-2">
                <option value="priority">Priority (emergency first)</option>
                <option value="needed_by">Needed by (earliest first)</option>
                <option value="created">Newest first</option>
              </select>
            </label>
            <div className="flex flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Priority</span>
              <div className="flex flex-wrap gap-1">
                {PRIORITIES.map((p) => (
                  <button key={p} type="button" aria-pressed={priorities.includes(p)} onClick={() => togglePriority(p)}
                    className={`rounded-full border px-3 py-1.5 text-xs font-medium transition-colors ${priorities.includes(p) ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'}`}>
                    {priorityInfo(p).label}
                  </button>
                ))}
              </div>
            </div>
          </div>

          <details className="group" open={moreActive > 0 || undefined}>
            <summary className="inline-flex items-center gap-1 text-sm font-medium text-slate-600 select-none hover:text-slate-900">
              <Icon name="chevronRight" className="size-4 transition-transform group-open:rotate-90" />
              More filters{moreActive > 0 && <Badge tone="blue">{moreActive} on</Badge>}
            </summary>
            <div className="mt-3 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Type</span>
                <select value={value('type')} onChange={(e) => setFilter('type', e.target.value)} className="border px-3 py-2">
                  <option value="">All types</option>
                  {(types || []).map((t) => <option key={t.id} value={t.code}>{t.name}</option>)}
                </select>
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Department code</span>
                <input value={value('dept')} onChange={(e) => setFilter('dept', e.target.value.toUpperCase(), { replace: true })} placeholder="e.g. SALES" maxLength={20} className="border px-3 py-2" />
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Needed on or before</span>
                <input type="date" value={value('dueBefore')} onChange={(e) => setFilter('dueBefore', e.target.value)} className="border px-3 py-2" />
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Planning</span>
                <select value={value('inPlan')} onChange={(e) => setFilter('inPlan', e.target.value)} className="border px-3 py-2">
                  <option value="">Any</option>
                  <option value="0">Not on a plan yet</option>
                  <option value="1">Already on a plan</option>
                </select>
              </label>
              <div className="flex flex-wrap items-center gap-5 sm:col-span-2 lg:col-span-4">
                <label className="flex items-center gap-2">
                  <input type="checkbox" checked={value('overdue') === '1'} onChange={(e) => setFilter('overdue', e.target.checked)} /> Only overdue
                </label>
                <label className="flex items-center gap-2">
                  <input type="checkbox" checked={value('emergency') === '1'} onChange={(e) => setFilter('emergency', e.target.checked)} /> Only emergencies
                </label>
              </div>
            </div>
          </details>
          <div className="flex justify-end border-t border-slate-100 pt-3">
            <button type="button" onClick={reset} className="btn btn-ghost btn-sm"><Icon name="refresh" className="size-3.5" />Reset filters</button>
          </div>
        </section>
      </Card>

      {error && <Alert tone="error" className="mb-4">Could not load the queue: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">
        {isLoading ? 'Loading requests' : `${rows.length} request(s) shown${data?.meta?.next_cursor ? ', more on the next page' : ''}`}
      </p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading label="Loading requests…" /></div> : rows.length === 0 ? (
          <EmptyState icon="queue" title="Nothing here" action={<button type="button" onClick={reset} className="btn btn-secondary">Reset filters</button>}>
            No requests match these filters. Try another status or reset the filters.
          </EmptyState>
        ) : (
          <>
          <ul aria-label="Requests" className="divide-y divide-slate-100 md:hidden">
            {rows.map((r) => {
              const overdue = isOverdue(r)
              return (
                <li key={r.id} className={`flex gap-3 px-4 py-4 ${selected[r.id] ? 'bg-blue-50/60' : ''}`}>
                  {canPlan && (
                    <input type="checkbox" className="mt-1" aria-label={`Select ${r.code}`} checked={Boolean(selected[r.id])}
                      disabled={!isPlannable(r)} onChange={() => toggleRow(r)} />
                  )}
                  <div className="min-w-0 flex-1 space-y-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <Link to={`/requests/${r.id}`} className="link font-mono">{r.code}</Link>
                      <StatusBadge status={r.status} />
                    </div>
                    <p className="text-xs text-slate-500">{typeName[r.type?.code] || r.type?.code} · {r.department} · waiting {age(r.submittedAt || r.createdAt)}</p>
                    <div className="flex flex-wrap items-center gap-2 text-xs">
                      <PriorityBadge priority={r.priority} emergency={r.isEmergency} emergencyReason={r.emergencyReason} />
                      <span className={overdue ? 'font-medium text-red-700' : 'text-slate-600'}>Needed by {formatDateTime(r.neededBy)}</span>
                      {overdue && <Badge tone="red">Overdue</Badge>}
                    </div>
                    {r.linkedPlan && <p className="text-xs text-slate-600">On plan <span className="font-mono">{r.linkedPlan.code}</span> ({planStatus(r.linkedPlan.status).label})</p>}
                    <div className="flex gap-2">
                      {r.status === 'in_review' && hasRole('planner', 'manager', 'admin') && <Link to={`/requests/${r.id}`} className="btn btn-secondary btn-sm">Review</Link>}
                      {r.status === 'submitted' && hasRole('approver', 'admin') && <Link to={`/requests/${r.id}`} className="btn btn-secondary btn-sm">Decide</Link>}
                      {canPlan && isPlannable(r) && <button type="button" onClick={() => plan([r.id])} className="btn btn-primary btn-sm">Plan</button>}
                    </div>
                  </div>
                </li>
              )
            })}
          </ul>
          <div className="relative hidden overflow-x-auto md:block">
            <table className="table">
              <caption className="sr-only">Distribution requests matching the filters</caption>
              <thead>
                <tr>
                  {canPlan && (
                    <th scope="col" className="w-10">
                      <input type="checkbox" aria-label="Select all plannable requests on this page" checked={allOnPage}
                        disabled={pageSelectable.length === 0} onChange={togglePage} />
                    </th>
                  )}
                  <th scope="col">Request</th>
                  <th scope="col">Priority</th>
                  <th scope="col">Needed by</th>
                  <th scope="col">Status</th>
                  <th scope="col">Plan</th>
                  <th scope="col" className="text-right">Waiting</th>
                  <th scope="col" className="text-right"><span className="sr-only">Actions</span></th>
                </tr>
              </thead>
              <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
                {rows.map((r) => {
                  const overdue = isOverdue(r)
                  return (
                    <tr key={r.id} data-testid="queue-row" className={selected[r.id] ? 'bg-blue-50/60' : ''}>
                      {canPlan && (
                        <td>
                          <input type="checkbox" aria-label={`Select ${r.code}`} checked={Boolean(selected[r.id])}
                            disabled={!isPlannable(r)} onChange={() => toggleRow(r)}
                            title={isPlannable(r) ? 'Select to plan together' : 'Only validated requests that are not on a plan can be selected'} />
                        </td>
                      )}
                      <td>
                        <Link to={`/requests/${r.id}`} className="link font-mono">{r.code}</Link>
                        <p className="text-xs text-slate-500">{typeName[r.type?.code] || r.type?.code} · {r.department}</p>
                      </td>
                      <td>
                        <PriorityBadge priority={r.priority} emergency={r.isEmergency} emergencyReason={r.emergencyReason} />
                        {r.requestedPriority && r.requestedPriority !== r.priority && (
                          <p className="mt-0.5 text-xs text-slate-500" title="Priority the department asked for">asked: {priorityInfo(r.requestedPriority).label}</p>
                        )}
                      </td>
                      <td className={overdue ? 'font-medium text-red-700' : 'text-slate-700'}>
                        {formatDateTime(r.neededBy)}
                        {overdue && <p><Badge tone="red">Overdue</Badge></p>}
                      </td>
                      <td><StatusBadge status={r.status} /></td>
                      <td>
                        {r.linkedPlan
                          ? <span className="text-sm"><span className="font-mono">{r.linkedPlan.code}</span><span className="block text-xs text-slate-500">{planStatus(r.linkedPlan.status).label}</span></span>
                          : <span className="text-slate-400">—</span>}
                      </td>
                      <td className="text-right text-slate-500" title="Time since the request was submitted">{age(r.submittedAt || r.createdAt)}</td>
                      <td className="text-right whitespace-nowrap">
                        {r.status === 'in_review' && hasRole('planner', 'manager', 'admin') && (
                          <Link to={`/requests/${r.id}`} aria-label={`Validate ${r.code}`} className="btn btn-secondary btn-sm">Review</Link>
                        )}
                        {r.status === 'submitted' && hasRole('approver', 'admin') && (
                          <Link to={`/requests/${r.id}`} aria-label={`Decide on ${r.code}`} className="btn btn-secondary btn-sm">Decide</Link>
                        )}
                        {canPlan && isPlannable(r) && (
                          <button type="button" onClick={() => plan([r.id])} aria-label={`Plan ${r.code}`} className="btn btn-primary btn-sm">Plan</button>
                        )}
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
          </>
        )}
        <Pagination meta={data?.meta} onGo={goTo} />
      </Card>

      {canPlan && selectedIds.length > 0 && (
        <div className="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 shadow-lg backdrop-blur lg:left-64">
          <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <p className="text-sm text-slate-700">
              <span className="font-semibold">{selectedIds.length} selected</span>{' '}
              <span className="ml-2 hidden font-mono text-xs text-slate-500 sm:inline">{selectedIds.map((id) => selected[id]).join(', ')}</span>
            </p>
            <div className="ml-auto flex gap-2">
              <button type="button" onClick={() => setSelected({})} className="btn btn-secondary">Clear</button>
              <button type="button" onClick={() => plan(selectedIds)} className="btn btn-primary">
                <Icon name="clipboard" />Plan selected ({selectedIds.length})
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
