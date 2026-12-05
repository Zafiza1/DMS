import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import FleetTabs from './FleetTabs'
import { CREW_ROLES, FLEET_MAINTAINERS, retryNetworkOnly } from './FleetModel'

/**
 * Drivers and crew (T-031, FR-021). Phone and licence are PII: the API returns them only to fleet
 * maintainers, and only then does this list show those columns (SECURITY-PLAN §6).
 */
export default function FleetCrew() {
  const [params, setParams] = useSearchParams()
  const { hasRole } = useAuth()
  const canEdit = hasRole(...FLEET_MAINTAINERS)

  // Active crew by default: inactive people are rarely what a planner looks for.
  const active = params.has('active') ? params.get('active') : '1'
  const query = new URLSearchParams()
  if (params.get('role')) query.set('role', params.get('role'))
  if (active !== '') query.set('active', active)
  if (params.get('cursor')) query.set('cursor', params.get('cursor'))
  query.set('limit', '50')

  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['crew', query.toString()],
    queryFn: () => api(`/crew?${query}`),
    placeholderData: (previous) => previous,
    retry: retryNetworkOnly,
  })
  const rows = data?.data || []

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    p.set(key, value)
    if (key === 'role' && value === '') p.delete('role')
    return p
  })
  const goTo = (cursor) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    return p
  })
  const roleLabel = Object.fromEntries(CREW_ROLES)
  const columns = canEdit ? 6 : 4

  return (
    <div>
      <FleetTabs action={canEdit && (
        <Link to="/fleet/crew/new" className="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">+ Add crew member</Link>
      )} />

      <section aria-label="Filters" className="mb-4 flex flex-wrap gap-3 rounded-lg border bg-white p-3 text-sm">
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Role</span>
          <select value={params.get('role') || ''} onChange={(e) => setFilter('role', e.target.value)} className="rounded border px-2 py-1">
            <option value="">All roles</option>
            {CREW_ROLES.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">State</span>
          <select value={active} onChange={(e) => setFilter('active', e.target.value)} className="rounded border px-2 py-1">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
            <option value="">All</option>
          </select>
        </label>
      </section>

      {error && <p role="alert" className="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-700">Could not load crew: {error.message}</p>}
      <p aria-live="polite" className="sr-only">{isLoading ? 'Loading crew' : `${rows.length} crew member(s) shown`}</p>

      <div className="overflow-x-auto rounded-lg border bg-white">
        <table className="w-full text-sm">
          <caption className="sr-only">Drivers and crew</caption>
          <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
            <tr>
              <th scope="col" className="px-3 py-2">Name</th>
              <th scope="col" className="px-3 py-2">Role</th>
              {canEdit && <th scope="col" className="px-3 py-2">Phone</th>}
              {canEdit && <th scope="col" className="px-3 py-2">Licence no.</th>}
              <th scope="col" className="px-3 py-2">Driver app login</th>
              <th scope="col" className="px-3 py-2">State</th>
            </tr>
          </thead>
          <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
            {isLoading && <tr><td colSpan={columns} className="px-3 py-6 text-center text-gray-400">Loading…</td></tr>}
            {!isLoading && rows.length === 0 && <tr><td colSpan={columns} className="px-3 py-6 text-center text-gray-400">No crew match these filters</td></tr>}
            {rows.map((c) => (
              <tr key={c.id} data-testid="crew-row" className={`border-t hover:bg-gray-50 ${c.isActive ? '' : 'text-gray-400'}`}>
                <td className="px-3 py-2">
                  <Link to={`/fleet/crew/${c.id}`} className="text-blue-600 hover:underline">{c.name}</Link>
                </td>
                <td className="px-3 py-2">{roleLabel[c.role] || c.role}</td>
                {canEdit && <td className="px-3 py-2">{c.phone || '—'}</td>}
                {canEdit && <td className="px-3 py-2 font-mono text-xs">{c.licenseNo || '—'}</td>}
                <td className="px-3 py-2">{c.hasLogin ? 'Linked' : '—'}</td>
                <td className="px-3 py-2">
                  <span className={`rounded px-2 py-0.5 text-xs ${c.isActive ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600'}`}>{c.isActive ? 'active' : 'inactive'}</span>
                </td>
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
