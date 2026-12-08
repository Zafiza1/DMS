import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Badge, Card, EmptyState, Loading, Pagination, StatusBadge } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { vehicleStatus } from '../labels'
import FleetTabs from './FleetTabs'
import { FLEET_MAINTAINERS, OWNERSHIP, VEHICLE_STATUSES, formatNumber, retryNetworkOnly } from './FleetModel'

const CARGO_LABELS = Object.fromEntries(CARGO_CLASSES)
const OWNERSHIP_LABELS = Object.fromEntries(OWNERSHIP)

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

  const filtered = ['status', 'ownership', 'type'].some((k) => params.get(k))

  return (
    <div>
      <FleetTabs action={canEdit && (
        <Link to="/fleet/vehicles/new" className="btn btn-primary"><Icon name="plus" />Add vehicle</Link>
      )} />

      <section aria-label="Filters" className="mb-4 flex flex-wrap items-end gap-3 text-sm">
        <label className="flex min-w-48 flex-col gap-1">
          <span className="text-xs font-medium text-slate-500">Status</span>
          <select value={params.get('status') || ''} onChange={(e) => setFilter('status', e.target.value)} className="border px-3 py-2">
            <option value="">All statuses</option>
            <option value="available,assigned">Usable now (available or assigned)</option>
            {VEHICLE_STATUSES.map((s) => <option key={s} value={s}>{vehicleStatus(s).label}</option>)}
          </select>
        </label>
        <label className="flex min-w-36 flex-col gap-1">
          <span className="text-xs font-medium text-slate-500">Ownership</span>
          <select value={params.get('ownership') || ''} onChange={(e) => setFilter('ownership', e.target.value)} className="border px-3 py-2">
            <option value="">All</option>
            {OWNERSHIP.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
          </select>
        </label>
        <label className="flex min-w-36 flex-col gap-1">
          <span className="text-xs font-medium text-slate-500">Vehicle type</span>
          <input value={params.get('type') || ''} onChange={(e) => setFilter('type', e.target.value)} placeholder="e.g. Truk" maxLength={40} className="border px-3 py-2" />
        </label>
        {filtered && <button type="button" onClick={() => setParams({})} className="btn btn-ghost btn-sm mb-1">Clear filters</button>}
      </section>

      {error && <Alert tone="error" className="mb-4">Could not load vehicles: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? 'Loading vehicles' : `${rows.length} vehicle(s) shown`}</p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading label="Loading vehicles…" /></div> : rows.length === 0 ? (
          <EmptyState icon="truck" title={filtered ? 'No vehicles match these filters' : 'No vehicles yet'}
            action={canEdit && !filtered && <Link to="/fleet/vehicles/new" className="btn btn-primary"><Icon name="plus" />Add vehicle</Link>}>
            {filtered ? 'Try another status or type.' : 'Add the trucks and vans that can be used for deliveries.'}
          </EmptyState>
        ) : (
          <div className="relative overflow-x-auto">
            <table className="table">
              <caption className="sr-only">Vehicles</caption>
              <thead>
                <tr>
                  <th scope="col">Vehicle</th>
                  <th scope="col">Ownership</th>
                  <th scope="col" className="text-right">Max load</th>
                  <th scope="col" className="text-right">Volume</th>
                  <th scope="col">Can carry</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
                {rows.map((v) => (
                  <tr key={v.id} data-testid="vehicle-row">
                    <td>
                      <Link to={`/fleet/vehicles/${v.id}`} className="link font-mono">{v.plateNo}</Link>
                      <p className="text-xs text-slate-500">{v.type}</p>
                    </td>
                    <td className="text-slate-700">{OWNERSHIP_LABELS[v.ownership] || v.ownership}</td>
                    <td className="text-right whitespace-nowrap">{formatNumber(v.capacityWeightKg)} <span className="text-slate-400">kg</span></td>
                    <td className="text-right whitespace-nowrap">{v.capacityVolumeM3 ? <>{formatNumber(v.capacityVolumeM3, 2)} <span className="text-slate-400">m³</span></> : '—'}</td>
                    <td>
                      <div className="flex flex-wrap gap-1">
                        {v.eligibleCargo.map((c) => <Badge key={c} tone="slate">{CARGO_LABELS[c] || c}</Badge>)}
                      </div>
                    </td>
                    <td><StatusBadge kind="vehicle" status={v.status} /></td>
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
