import { useQuery } from '@tanstack/react-query'
import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { StatusBadge } from '../components/Layout'
import { DEFAULTS, PRIORITIES, PRIORITY_STYLES, age, isOverdue, isPlannable, queueQuery } from './QueueModel'

/**
 * SCR-02 Distribution Queue (T-030, FR-010). Filters live in the URL so a queue view can be shared
 * and survives reload. Data: GET /requests (T-029) — filters, queue sorts, cursor pages, linkedPlan.
 */

const STATUS_OPTIONS = [
  ['submitted,in_review,validated', 'Open (to do)'],
  ['in_review', 'In review'],
  ['validated', 'Validated'],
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

  return (
    <div>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-bold">Distribution Queue</h1>
        {canPlan && (
          <div className="flex items-center gap-2 text-sm">
            {selectedIds.length > 0 && (
              <button onClick={() => setSelected({})} className="rounded border px-2 py-1 text-gray-600 hover:bg-gray-100">Clear</button>
            )}
            <button
              onClick={() => plan(selectedIds)}
              disabled={selectedIds.length === 0}
              className="rounded bg-blue-600 px-3 py-1.5 text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-gray-300"
            >
              Plan selected ({selectedIds.length})
            </button>
          </div>
        )}
      </div>

      <section aria-label="Filters" className="mb-4 grid gap-3 rounded-lg border bg-white p-3 text-sm md:grid-cols-4">
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Status</span>
          <select value={value('status')} onChange={(e) => setFilter('status', e.target.value)} className="rounded border px-2 py-1">
            {STATUS_OPTIONS.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
            {!statusKnown && <option value={value('status')}>Custom: {value('status')}</option>}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Type</span>
          <select value={value('type')} onChange={(e) => setFilter('type', e.target.value)} className="rounded border px-2 py-1">
            <option value="">All types</option>
            {(types || []).map((t) => <option key={t.id} value={t.code}>{t.code} — {t.name}</option>)}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Department code</span>
          <input value={value('dept')} onChange={(e) => setFilter('dept', e.target.value.toUpperCase(), { replace: true })} placeholder="e.g. SALES" maxLength={20} className="rounded border px-2 py-1" />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Region (location name or address)</span>
          <input value={region} onChange={(e) => typeRegion(e.target.value)} placeholder="e.g. Gresik" maxLength={100}
            aria-describedby={regionTooShort ? 'region-hint' : undefined} className="rounded border px-2 py-1" />
          {regionTooShort && <span id="region-hint" className="text-xs text-amber-700">Type at least 2 characters</span>}
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Needed by (on or before)</span>
          <input type="date" value={value('dueBefore')} onChange={(e) => setFilter('dueBefore', e.target.value)} className="rounded border px-2 py-1" />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">In a plan</span>
          <select value={value('inPlan')} onChange={(e) => setFilter('inPlan', e.target.value)} className="rounded border px-2 py-1">
            <option value="">Any</option>
            <option value="0">Not yet planned</option>
            <option value="1">In a plan</option>
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Sort</span>
          <select value={value('sort')} onChange={(e) => setFilter('sort', e.target.value)} className="rounded border px-2 py-1">
            <option value="priority">Priority (emergency first)</option>
            <option value="needed_by">Needed by (earliest first)</option>
            <option value="created">Newest first</option>
          </select>
        </label>
        <div className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Priority</span>
          <div className="flex flex-wrap gap-1">
            {PRIORITIES.map((p) => (
              <button key={p} type="button" aria-pressed={priorities.includes(p)} onClick={() => togglePriority(p)}
                className={`rounded border px-2 py-0.5 text-xs ${priorities.includes(p) ? 'border-blue-600 bg-blue-50 text-blue-700' : 'text-gray-600'}`}>
                {p}
              </button>
            ))}
          </div>
        </div>
        <div className="flex flex-wrap items-center gap-4 md:col-span-4">
          <label className="flex items-center gap-1">
            <input type="checkbox" checked={value('overdue') === '1'} onChange={(e) => setFilter('overdue', e.target.checked)} /> Overdue only
          </label>
          <label className="flex items-center gap-1">
            <input type="checkbox" checked={value('emergency') === '1'} onChange={(e) => setFilter('emergency', e.target.checked)} /> Emergency only
          </label>
          <button type="button" onClick={reset} className="ml-auto text-xs text-blue-600 hover:underline">Reset filters</button>
        </div>
      </section>

      {error && <p role="alert" className="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-700">Could not load the queue: {error.message}</p>}
      <p aria-live="polite" className="sr-only">
        {isLoading ? 'Loading requests' : `${rows.length} request(s) shown${data?.meta?.next_cursor ? ', more on the next page' : ''}`}
      </p>

      <div className="overflow-x-auto rounded-lg border bg-white">
        <table className="w-full text-sm">
          <caption className="sr-only">Distribution requests matching the filters</caption>
          <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
            <tr>
              {canPlan && (
                <th scope="col" className="w-8 px-3 py-2">
                  <input type="checkbox" aria-label="Select all plannable requests on this page" checked={allOnPage}
                    disabled={pageSelectable.length === 0} onChange={togglePage} />
                </th>
              )}
              <th scope="col" className="px-3 py-2">Code</th>
              <th scope="col" className="px-3 py-2">Type</th>
              <th scope="col" className="px-3 py-2">Dept</th>
              <th scope="col" className="px-3 py-2">Priority</th>
              <th scope="col" className="px-3 py-2">Needed by</th>
              <th scope="col" className="px-3 py-2">Status</th>
              <th scope="col" className="px-3 py-2">Plan</th>
              <th scope="col" className="px-3 py-2">Age</th>
              <th scope="col" className="px-3 py-2 text-right">Action</th>
            </tr>
          </thead>
          <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
            {isLoading && (
              <tr><td colSpan={10} className="px-3 py-6 text-center text-gray-400">Loading…</td></tr>
            )}
            {!isLoading && rows.length === 0 && (
              <tr><td colSpan={10} className="px-3 py-6 text-center text-gray-400">No requests match these filters</td></tr>
            )}
            {rows.map((r) => {
              const overdue = isOverdue(r)
              return (
                <tr key={r.id} data-testid="queue-row" className={`border-t hover:bg-gray-50 ${overdue ? 'bg-red-50/60' : ''}`}>
                  {canPlan && (
                    <td className="px-3 py-2">
                      <input type="checkbox" aria-label={`Select ${r.code}`} checked={Boolean(selected[r.id])}
                        disabled={!isPlannable(r)} onChange={() => toggleRow(r)} />
                    </td>
                  )}
                  <td className="px-3 py-2 font-mono">
                    <Link to={`/requests/${r.id}`} className="text-blue-600 hover:underline">{r.code}</Link>
                  </td>
                  <td className="px-3 py-2">{r.type?.code}</td>
                  <td className="px-3 py-2">{r.department}</td>
                  <td className="px-3 py-2">
                    <span className={`rounded px-1.5 py-0.5 text-xs font-medium ${PRIORITY_STYLES[r.priority] || ''}`}>{r.priority}</span>
                    {r.requestedPriority && r.requestedPriority !== r.priority && (
                      <span className="ml-1 text-xs text-gray-400" title="Priority requested by the department">(req. {r.requestedPriority})</span>
                    )}
                    {r.isEmergency && (
                      <span className="ml-1 animate-pulse rounded bg-red-600 px-1 text-xs font-bold text-white" title={r.emergencyReason || 'Emergency'}>EMG</span>
                    )}
                  </td>
                  <td className={`px-3 py-2 ${overdue ? 'font-semibold text-red-700' : ''}`}>
                    {r.neededBy ? new Date(r.neededBy).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' }) : '—'}
                    {overdue && <span className="ml-1 rounded bg-red-100 px-1 text-xs">overdue</span>}
                  </td>
                  <td className="px-3 py-2"><StatusBadge status={r.status} /></td>
                  <td className="px-3 py-2 font-mono text-xs">
                    {r.linkedPlan ? <span title={`Plan status: ${r.linkedPlan.status}`}>{r.linkedPlan.code} <span className="text-gray-400">({r.linkedPlan.status.replace('_', ' ')})</span></span> : '—'}
                  </td>
                  <td className="px-3 py-2 text-gray-500">{age(r.submittedAt || r.createdAt)}</td>
                  <td className="px-3 py-2 text-right">
                    {r.status === 'in_review' && hasRole('planner', 'manager', 'admin') && (
                      <Link to={`/requests/${r.id}`} aria-label={`Validate ${r.code}`} className="rounded border px-2 py-0.5 text-xs hover:bg-gray-100">Validate</Link>
                    )}
                    {canPlan && isPlannable(r) && (
                      <button onClick={() => plan([r.id])} aria-label={`Plan ${r.code}`} className="rounded bg-blue-600 px-2 py-0.5 text-xs text-white hover:bg-blue-700">Plan</button>
                    )}
                  </td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>

      <div className="mt-3 flex items-center justify-between text-sm">
        <span className="text-gray-500">{selectedIds.length > 0 && `Selected: ${selectedIds.map((id) => selected[id]).join(', ')}`}</span>
        <div className="flex gap-2">
          <button onClick={() => goTo(data?.meta?.prev_cursor)} disabled={!data?.meta?.prev_cursor}
            className="rounded border px-3 py-1 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40">‹ Previous</button>
          <button onClick={() => goTo(data?.meta?.next_cursor)} disabled={!data?.meta?.next_cursor}
            className="rounded border px-3 py-1 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40">Next ›</button>
        </div>
      </div>
    </div>
  )
}
