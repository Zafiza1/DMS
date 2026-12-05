import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { CARGO_CLASSES } from '../constants'
import FleetTabs from './FleetTabs'
import { FLEET_MAINTAINERS, OWNERSHIP, VEHICLE_STATUSES, VEHICLE_STATUS_STYLES, formatNumber, retryNetworkOnly } from './FleetModel'

const CARGO_LABELS = Object.fromEntries(CARGO_CLASSES)

/** Vehicle list (T-031, FR-020/022): capacity, eligible cargo and status; filters kept in the URL. */
export default function FleetVehicles() {
  const [params, setParams] = useSearchParams()
  const { hasRole } = useAuth()
  const canEdit = hasRole(...FLEET_MAINTAINERS)

  const query = new URLSearchParams()
  for (const key of ['status', 'ownership', 'type', 'cursor']) {
    if (params.get(key)) query.set(key, params.get(key))
  }
  query.set('limit', '25')

  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['vehicles', query.toString()],
    queryFn: () => api(`/vehicles?${query}`),
    placeholderData: (previous) => previous,
    retry: retryNetworkOnly,
  })
  const rows = data?.data || []

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  }, { replace: key === 'type' })
  const goTo = (cursor) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    return p
  })

  return (
    <div>
      <FleetTabs action={canEdit && (
        <Link to="/fleet/vehicles/new" className="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">+ Add vehicle</Link>
      )} />

      <section aria-label="Filters" className="mb-4 flex flex-wrap gap-3 rounded-lg border bg-white p-3 text-sm">
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Status</span>
          <select value={params.get('status') || ''} onChange={(e) => setFilter('status', e.target.value)} className="rounded border px-2 py-1">
            <option value="">All statuses</option>
            <option value="available,assigned">Usable (available, assigned)</option>
            {VEHICLE_STATUSES.map((s) => <option key={s} value={s}>{s}</option>)}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Ownership</span>
          <select value={params.get('ownership') || ''} onChange={(e) => setFilter('ownership', e.target.value)} className="rounded border px-2 py-1">
            <option value="">All</option>
            {OWNERSHIP.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Type (exact)</span>
          <input value={params.get('type') || ''} onChange={(e) => setFilter('type', e.target.value)} placeholder="e.g. Truk" maxLength={40} className="rounded border px-2 py-1" />
        </label>
      </section>

      {error && <p role="alert" className="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-700">Could not load vehicles: {error.message}</p>}
      <p aria-live="polite" className="sr-only">{isLoading ? 'Loading vehicles' : `${rows.length} vehicle(s) shown`}</p>

      <div className="overflow-x-auto rounded-lg border bg-white">
        <table className="w-full text-sm">
          <caption className="sr-only">Vehicles</caption>
          <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
            <tr>
              <th scope="col" className="px-3 py-2">Plate</th>
              <th scope="col" className="px-3 py-2">Type</th>
              <th scope="col" className="px-3 py-2">Ownership</th>
              <th scope="col" className="px-3 py-2 text-right">Capacity (kg)</th>
              <th scope="col" className="px-3 py-2 text-right">Volume (m³)</th>
              <th scope="col" className="px-3 py-2">Eligible cargo</th>
              <th scope="col" className="px-3 py-2">Status</th>
            </tr>
          </thead>
          <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
            {isLoading && <tr><td colSpan={7} className="px-3 py-6 text-center text-gray-400">Loading…</td></tr>}
            {!isLoading && rows.length === 0 && <tr><td colSpan={7} className="px-3 py-6 text-center text-gray-400">No vehicles match these filters</td></tr>}
            {rows.map((v) => (
              <tr key={v.id} data-testid="vehicle-row" className="border-t hover:bg-gray-50">
                <td className="px-3 py-2 font-mono">
                  <Link to={`/fleet/vehicles/${v.id}`} className="text-blue-600 hover:underline">{v.plateNo}</Link>
                </td>
                <td className="px-3 py-2">{v.type}</td>
                <td className="px-3 py-2">{v.ownership}</td>
                <td className="px-3 py-2 text-right">{formatNumber(v.capacityWeightKg)}</td>
                <td className="px-3 py-2 text-right">{formatNumber(v.capacityVolumeM3, 2)}</td>
                <td className="px-3 py-2">
                  <div className="flex flex-wrap gap-1">
                    {v.eligibleCargo.map((c) => (
                      <span key={c} className="rounded bg-gray-100 px-1.5 py-0.5 text-xs">{CARGO_LABELS[c] || c}</span>
                    ))}
                  </div>
                </td>
                <td className="px-3 py-2">
                  <span className={`rounded px-2 py-0.5 text-xs font-medium ${VEHICLE_STATUS_STYLES[v.status] || ''}`}>{v.status}</span>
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
