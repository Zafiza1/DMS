import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { ViolationList } from '../components/plan/ConstraintPanel'
import PlanChangeForm from './PlanChangeForm'
import {
  BUILDERS, CHANGE_STATUS_STYLES, CREW_READERS, PLAN_STATUS_STYLES, VIEWERS, formatWib, humanStatus, qtySummary, snapshotDiff,
} from './PlanModel'

const networkOnly = (count, error) => !error?.status && count < 2

/**
 * Plan detail (T-033): what the plan carries, the actions the viewer may take in its state (approve /
 * reject for an independent manager, cancel, open the builder, request a controlled change), its
 * change requests with their decisions, and the approved version history. The API enforces every
 * rule; the screen only offers what would be allowed.
 */
export default function PlanDetail() {
  const { id } = useParams()
  const [params, setParams] = useSearchParams()
  const { user, hasRole } = useAuth()
  const allowed = hasRole(...VIEWERS)
  const tab = params.get('tab') || 'plan'

  const planQuery = useQuery({ queryKey: ['plan', id], queryFn: () => api(`/plans/${id}`), enabled: allowed, retry: networkOnly })
  const changesQuery = useQuery({ queryKey: ['plan-changes', id], queryFn: () => api(`/plans/${id}/changes`), enabled: allowed, retry: networkOnly })
  const versionsQuery = useQuery({ queryKey: ['plan-versions', id], queryFn: () => api(`/plans/${id}/versions`), enabled: allowed, retry: networkOnly })
  const crewQuery = useQuery({
    queryKey: ['crew', 'active=1&limit=100'], queryFn: () => api('/crew?active=1&limit=100'), enabled: hasRole(...CREW_READERS), retry: networkOnly,
  })
  // Vehicles named by change requests (plates for the approver), fetched one by one: a capped list misses some.
  const changeVehicleIds = [...new Set((changesQuery.data?.data || []).flatMap((c) => (c.proposedChange?.trips || []).map((t) => t.vehicle_id)).filter(Boolean))]
  const vehicleQueries = useQueries({
    queries: changeVehicleIds.map((vehicleId) => ({
      queryKey: ['vehicle', vehicleId], queryFn: () => api(`/vehicles/${vehicleId}`), enabled: hasRole(...CREW_READERS), retry: networkOnly,
    })),
  })

  if (!allowed) return <p role="alert" className="text-red-700">You do not have access to distribution plans.</p>
  if (planQuery.error) {
    return <p role="alert" className="text-red-700">{planQuery.error.status === 404 ? 'Plan not found.' : planQuery.error.message}</p>
  }
  if (!planQuery.data) return <p className="text-gray-500">Loading…</p>

  const plan = planQuery.data.data
  const changes = changesQuery.data?.data || []
  const versions = versionsQuery.data?.data || []
  const crew = crewQuery.data?.data || []
  const vehicles = vehicleQueries.map((q) => q.data?.data).filter(Boolean)
  // Names for crew ids: the plan's own trips first (also for viewers without crew access), then the crew list.
  const crewNames = Object.fromEntries([
    ...crew.map((c) => [c.id, c.name]),
    ...plan.trips.flatMap((t) => t.crew).filter((c) => c.name).map((c) => [c.crewMemberId, c.name]),
  ])
  const pending = changes.filter((c) => c.status === 'pending').length
  const setTab = (next) => setParams({ tab: next }, { replace: true })
  const latest = versions[0]
  const tabs = [['plan', 'Plan'], ['changes', `Change requests${pending ? ` (${pending} pending)` : ''}`], ['versions', `Versions (${versions.length})`]]

  return (
    <div>
      <div className="mb-3 flex flex-wrap items-center gap-3">
        <Link to="/plans" className="text-sm text-blue-600 hover:underline">← Plans</Link>
        <h1 className="text-xl font-bold">Plan {plan.code}</h1>
        <span className={`rounded px-2 py-0.5 text-xs ${PLAN_STATUS_STYLES[plan.status] || ''}`}>{humanStatus(plan.status)}</span>
        <span className="text-xs text-gray-500">version {plan.version}</span>
      </div>

      <dl className="mb-4 grid gap-x-6 gap-y-1 rounded-lg border bg-white p-4 text-sm sm:grid-cols-3">
        <div><dt className="text-xs text-gray-500">Created by</dt><dd>{plan.createdBy || '—'} · {formatWib(plan.createdAt)}</dd></div>
        <div><dt className="text-xs text-gray-500">Submitted</dt><dd>{plan.submittedBy ? `${plan.submittedBy} · ${formatWib(plan.submittedAt)}` : '—'}</dd></div>
        <div>
          <dt className="text-xs text-gray-500">{plan.version > 1 ? 'First approved' : 'Approved'}</dt>
          <dd>{plan.approvedBy ? `${plan.approvedBy} · ${formatWib(plan.approvedAt)}` : '—'}</dd>
        </div>
        {latest && latest.version > 1 && (
          <div><dt className="text-xs text-gray-500">Current version v{latest.version} approved</dt><dd>{latest.createdBy || '—'} · {formatWib(latest.createdAt)}</dd></div>
        )}
        {plan.notes && <div className="sm:col-span-3"><dt className="text-xs text-gray-500">Notes</dt><dd className="whitespace-pre-line">{plan.notes}</dd></div>}
        {plan.lastDecision && ['draft', 'cancelled'].includes(plan.status) && (
          <div className="sm:col-span-3">
            <dt className="text-xs text-gray-500">Last {plan.lastDecision.action === 'rejected' ? 'rejection' : 'cancellation'}</dt>
            <dd className="text-red-800">“{plan.lastDecision.note || 'no note'}” — {plan.lastDecision.by} · {formatWib(plan.lastDecision.at)}</dd>
          </div>
        )}
      </dl>

      <PlanActions plan={plan} user={user} hasRole={hasRole} crew={crew} onChangeRequested={() => setTab('changes')} />

      <div role="tablist" aria-label="Plan sections" className="-mb-px mt-4 flex gap-1 border-b">
        {tabs.map(([key, label]) => (
          <button key={key} type="button" role="tab" id={`tab-${key}`} aria-controls="plan-tabpanel" aria-selected={tab === key} onClick={() => setTab(key)}
            className={`rounded-t px-3 py-1.5 text-sm ${tab === key ? 'border border-b-white bg-white font-semibold text-blue-700' : 'text-gray-600 hover:text-gray-900'}`}>
            {label}
          </button>
        ))}
      </div>
      <div role="tabpanel" id="plan-tabpanel" aria-labelledby={`tab-${tab}`} className="rounded-b-lg rounded-tr-lg border bg-white p-4">
        {tab === 'plan' && <PlanContent plan={plan} />}
        {tab === 'changes' && (
          <ChangeList plan={plan} changes={changes} loading={changesQuery.isLoading} error={changesQuery.error} user={user} hasRole={hasRole} vehicles={vehicles} crewNames={crewNames} />
        )}
        {tab === 'versions' && <VersionHistory versions={versions} loading={versionsQuery.isLoading} error={versionsQuery.error} crewNames={crewNames} />}
      </div>
    </div>
  )
}

function PlanActions({ plan, user, hasRole, crew, onChangeRequested }) {
  const qc = useQueryClient()
  const [mode, setMode] = useState(null) // 'approve' | 'reject' | 'cancel' | 'change'
  const [note, setNote] = useState('')
  const isBuilder = hasRole(...BUILDERS)
  const isManager = hasRole('manager')
  // Mirrors DistributionPlanPolicy::approve: a manager who neither created nor submitted the plan.
  const independent = isManager && plan.submittedById && user?.id !== plan.createdById && user?.id !== plan.submittedById
  const vehiclesQuery = useQuery({
    queryKey: ['vehicles', 'usable'], queryFn: () => api('/vehicles?status=available,assigned&limit=100'), enabled: mode === 'change', retry: networkOnly,
  })

  const act = useMutation({
    mutationFn: (action) => api(`/plans/${plan.id}/${action}`, {
      method: 'POST',
      body: action === 'approve' ? { note: note.trim() || null, expected_updated_at: plan.updatedAt } : { note: note.trim() },
    }),
    onSuccess: (res) => {
      qc.setQueryData(['plan', plan.id], res)
      qc.invalidateQueries({ queryKey: ['plans'] })
      qc.invalidateQueries({ queryKey: ['plan-versions', plan.id] })
      qc.invalidateQueries({ queryKey: ['plan-changes', plan.id] })
      qc.invalidateQueries({ queryKey: ['requests'] })
      setMode(null)
      setNote('')
    },
  })
  const open = (next) => { act.reset(); setNote(''); setMode(next) }
  const refresh = () => qc.invalidateQueries({ queryKey: ['plan', plan.id] })

  const buttons = []
  if (plan.status === 'draft' && isBuilder) buttons.push(<Link key="edit" to={`/plans/${plan.id}/edit`} className="rounded bg-blue-600 px-3 py-1.5 text-white hover:bg-blue-700">Open in builder</Link>)
  if (plan.status === 'pending_approval' && independent) {
    buttons.push(<button key="approve" type="button" onClick={() => open('approve')} className="rounded bg-green-600 px-3 py-1.5 text-white hover:bg-green-700">Approve</button>)
    buttons.push(<button key="reject" type="button" onClick={() => open('reject')} className="rounded border border-red-300 px-3 py-1.5 text-red-700 hover:bg-red-50">Reject</button>)
  }
  if (plan.status === 'active' && isBuilder) buttons.push(<button key="change" type="button" onClick={() => open('change')} className="rounded bg-blue-600 px-3 py-1.5 text-white hover:bg-blue-700">Request change</button>)
  const canCancel = (['draft', 'pending_approval'].includes(plan.status) && isBuilder) || (plan.status === 'active' && isManager)
  if (canCancel) buttons.push(<button key="cancel" type="button" onClick={() => open('cancel')} className="rounded border px-3 py-1.5 text-gray-700 hover:bg-gray-100">Cancel plan</button>)

  const waitingOnOthers = plan.status === 'pending_approval' && isManager && !independent

  return (
    <section aria-label="Plan actions" className="space-y-3">
      {buttons.length > 0 && <div className="flex flex-wrap gap-2 text-sm">{buttons}</div>}
      {waitingOnOthers && <p className="text-sm text-gray-600">You built or submitted this plan, so another Distribution Manager approves it (separation of duties).</p>}
      {plan.status === 'pending_approval' && !isManager && <p className="text-sm text-gray-600">Awaiting approval by the Distribution Manager.</p>}

      {['approve', 'reject', 'cancel'].includes(mode) && (
        <form onSubmit={(e) => { e.preventDefault(); act.mutate(mode) }} aria-label={`${mode} plan`} className="space-y-2 rounded-lg border bg-gray-50 p-3 text-sm">
          {mode === 'approve' && (
            <>
              <p>Approving activates {plan.code} v{plan.version}: its requests become <em>planned</em> and its trips are scheduled.</p>
              {plan.validation?.warnings > 0 && <p className="text-amber-800">The plan has {plan.validation.warnings} warning(s) — see the Plan tab.</p>}
            </>
          )}
          {mode === 'cancel' && plan.status === 'active' && <p>Cancelling an active plan returns its requests to <em>validated</em>; it is refused once a trip is under way.</p>}
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{mode === 'approve' ? 'Note (optional)' : 'Reason * (min. 5 characters, shown to the planner)'}</span>
            <textarea value={note} onChange={(e) => setNote(e.target.value)} required={mode !== 'approve'} minLength={mode === 'approve' ? undefined : 5} maxLength={1000} rows={2} className="rounded border px-2 py-1" />
          </label>
          {act.error && (
            <div role="alert" className="space-y-1 text-red-700">
              <p>{act.error.message}</p>
              {act.error.status === 409 && <button type="button" onClick={refresh} className="underline">Reload the plan</button>}
              {act.error.body?.validation && <ViolationList violations={act.error.body.validation.violations} />}
            </div>
          )}
          <div className="flex gap-2">
            <button type="submit" disabled={act.isPending} className={`rounded px-3 py-1.5 text-white disabled:opacity-50 ${mode === 'approve' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'}`}>
              {act.isPending ? 'Working…' : mode === 'approve' ? `Approve v${plan.version}` : mode === 'reject' ? 'Reject to draft' : 'Cancel plan'}
            </button>
            <button type="button" onClick={() => setMode(null)} className="rounded border px-3 py-1.5 hover:bg-gray-100">Back</button>
          </div>
        </form>
      )}

      {mode === 'change' && (
        vehiclesQuery.data
          ? <PlanChangeForm plan={plan} vehicles={vehiclesQuery.data.data} crew={crew}
              onDone={() => { setMode(null); onChangeRequested() }} onCancel={() => setMode(null)} />
          : <p className="text-sm text-gray-500">Loading…</p>
      )}
    </section>
  )
}

function PlanContent({ plan }) {
  const validation = plan.validation
  return (
    <div className="space-y-4 text-sm">
      {validation && (
        <section aria-label="Constraint check">
          <h2 className="mb-1 font-semibold">Constraint check</h2>
          {validation.errors === 0 && validation.warnings === 0
            ? <p className="text-green-700">✓ No violations</p>
            : <p className={validation.errors ? 'text-red-700' : 'text-amber-700'}>{validation.errors} error(s), {validation.warnings} warning(s)</p>}
          <ViolationList violations={validation.violations} />
        </section>
      )}

      <section aria-label="Trips">
        <h2 className="mb-2 font-semibold">Trips</h2>
        <div className="grid gap-3 lg:grid-cols-2">
          {plan.trips.map((t) => (
            <article key={t.id} aria-label={`Trip ${t.code}`} data-testid="plan-trip" className="rounded border p-3">
              <header className="mb-1 flex flex-wrap items-center gap-2">
                <span className="font-mono font-semibold">{t.code}</span>
                <span className="rounded bg-gray-100 px-1.5 text-xs">{humanStatus(t.status)}</span>
                <span className="text-xs text-gray-500">{t.vehicle ? `${t.vehicle.plateNo} · ${t.vehicle.type}` : 'no vehicle'}</span>
              </header>
              <p className="text-xs text-gray-600">
                {t.tripDate}{t.shift ? ` · ${t.shift}` : ''} · depart {formatWib(t.scheduledDepartAt)}
                {t.plannedReturnAt && ` · back ${formatWib(t.plannedReturnAt)}`}
              </p>
              <p className="text-xs text-gray-600">Crew: {t.crew.length ? t.crew.map((c) => `${c.name} (${c.role})`).join(', ') : '—'}</p>
              <p className="mt-1 text-xs">Jobs: {t.jobs.map((j) => `${j.seq}. ${j.requestCode} ${j.shipmentCode}`).join(' · ') || '—'}</p>
              <p className="text-xs text-gray-500">Route: {t.stops.map((s) => s.label).join(' → ') || '—'}</p>
            </article>
          ))}
          {plan.trips.length === 0 && <p className="text-gray-500">No trips.</p>}
        </div>
      </section>

      <section aria-label="Shipments">
        <h2 className="mb-2 font-semibold">Shipments</h2>
        <table className="w-full text-sm">
          <caption className="sr-only">Shipments</caption>
          <thead className="text-left text-xs uppercase text-gray-500">
            <tr><th scope="col" className="py-1">Shipment</th><th scope="col">Request</th><th scope="col">Planned qty</th><th scope="col">Status</th></tr>
          </thead>
          <tbody>
            {plan.shipments.map((s) => (
              <tr key={s.id} className="border-t">
                <td className="py-1 font-mono">{s.code}</td>
                <td><Link to={`/requests/${s.request.id}`} className="font-mono text-blue-600 hover:underline">{s.request.code}</Link></td>
                <td>{qtySummary(s.plannedQty)}</td>
                <td>{humanStatus(s.status)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </div>
  )
}

function ChangeList({ plan, changes, loading, error, user, hasRole, vehicles, crewNames }) {
  if (loading) return <p className="text-sm text-gray-500">Loading…</p>
  if (error) return <p role="alert" className="text-sm text-red-700">{error.message}</p>
  if (changes.length === 0) return <p className="text-sm text-gray-500">No change requests{plan.status === 'active' ? ' — use “Request change” above.' : '.'}</p>
  return (
    <ul className="space-y-3">
      {changes.map((c) => <ChangeItem key={c.id} plan={plan} change={c} user={user} hasRole={hasRole} vehicles={vehicles} crewNames={crewNames} />)}
    </ul>
  )
}

function ChangeItem({ plan, change, user, hasRole, vehicles, crewNames }) {
  const qc = useQueryClient()
  const [mode, setMode] = useState(null)
  const [note, setNote] = useState('')
  const mine = change.requestedBy?.id === user?.id
  const canDecide = change.status === 'pending' && hasRole('manager') && !mine
  const canWithdraw = change.status === 'pending' && mine

  const act = useMutation({
    mutationFn: (action) => api(`/plan-changes/${change.id}/${action}`, { method: 'POST', body: { note: note.trim() || null } }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['plan-changes', plan.id] })
      qc.invalidateQueries({ queryKey: ['plan', plan.id] })
      qc.invalidateQueries({ queryKey: ['plan-versions', plan.id] })
      setMode(null)
      setNote('')
    },
  })
  const stale = change.status === 'pending' && change.baseVersion !== plan.version

  return (
    <li data-testid="change-item" className="rounded border p-3 text-sm">
      <div className="flex flex-wrap items-center gap-2">
        <span className="font-semibold">{change.kind}</span>
        <span className={`rounded px-2 py-0.5 text-xs ${CHANGE_STATUS_STYLES[change.status] || ''}`}>{change.status}</span>
        <span className="text-xs text-gray-500">on v{change.baseVersion}{change.resultingPlanVersion ? ` → v${change.resultingPlanVersion}` : ''}</span>
        <span className="text-xs text-gray-500">by {change.requestedBy?.name} · {formatWib(change.requestedAt)}</span>
      </div>
      <p className="mt-1">“{change.reason}”</p>
      <ChangeSummary plan={plan} change={change} vehicles={vehicles} crewNames={crewNames} />
      {change.decidedBy && (
        <p className="mt-1 text-xs text-gray-600">{change.status} by {change.decidedBy.name} · {formatWib(change.decidedAt)}{change.decisionNote ? ` — “${change.decisionNote}”` : ''}</p>
      )}
      {stale && <p className="mt-1 text-xs text-amber-800">The plan is now v{plan.version}; this request was made on v{change.baseVersion}, so it can only be rejected or withdrawn.</p>}

      {(canDecide || canWithdraw) && !mode && (
        <div className="mt-2 flex gap-2">
          {canDecide && !stale && <button type="button" onClick={() => setMode('approve')} className="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">Approve</button>}
          {canDecide && <button type="button" onClick={() => setMode('reject')} className="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Reject</button>}
          {canWithdraw && <button type="button" onClick={() => setMode('cancel')} className="rounded border px-2 py-1 text-xs hover:bg-gray-100">Withdraw</button>}
        </div>
      )}
      {change.status === 'pending' && mine && hasRole('manager') && <p className="mt-1 text-xs text-gray-500">Another Distribution Manager decides your own request.</p>}

      {mode && (
        <form onSubmit={(e) => { e.preventDefault(); act.mutate(mode) }} aria-label={`${mode} change`} className="mt-2 space-y-2 rounded bg-gray-50 p-2">
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{mode === 'reject' ? 'Reason * (min. 5 characters)' : 'Note (optional)'}</span>
            <textarea value={note} onChange={(e) => setNote(e.target.value)} required={mode === 'reject'} minLength={mode === 'reject' ? 5 : undefined} maxLength={1000} rows={2} className="rounded border px-2 py-1" />
          </label>
          {act.error && (
            <div role="alert" className="text-xs text-red-700">
              <p>{act.error.message}</p>
              {act.error.body?.validation && <ViolationList violations={act.error.body.validation.violations} />}
            </div>
          )}
          <div className="flex gap-2">
            <button type="submit" disabled={act.isPending} className="rounded bg-blue-600 px-2 py-1 text-xs text-white disabled:opacity-50">
              {act.isPending ? 'Working…' : mode === 'approve' ? `Approve → v${plan.version + 1}` : mode === 'reject' ? 'Reject' : 'Withdraw'}
            </button>
            <button type="button" onClick={() => { setMode(null); act.reset() }} className="rounded border px-2 py-1 text-xs">Back</button>
          </div>
        </form>
      )}
    </li>
  )
}

/** What the change proposes, in plan terms (codes, plates, names) rather than ids. */
function ChangeSummary({ plan, change, vehicles, crewNames }) {
  const p = change.proposedChange || {}
  const trip = (id) => plan.trips.find((t) => t.id === id)
  const shipment = (id) => plan.shipments.find((s) => s.id === id)
  const plate = (id) => vehicles.find((v) => v.id === id)?.plateNo || plan.trips.find((t) => t.vehicle?.id === id)?.vehicle?.plateNo || 'another vehicle'
  const crewList = (rows) => rows.map((c) => `${crewNames[c.crew_member_id ?? c.crewMemberId] || 'crew member'} (${c.role})`).join(', ') || 'none'
  const lines = []
  for (const t of p.trips || []) {
    const current = trip(t.trip_id)
    const parts = []
    // Pending changes compare with the plan as it is now; decided ones only state what was proposed.
    const now = change.status === 'pending' && current
    if (t.vehicle_id) parts.push(`vehicle → ${plate(t.vehicle_id)}${now ? ` (now ${current.vehicle?.plateNo || 'none'})` : ''}`)
    if (t.crew) parts.push(`crew → ${crewList(t.crew)}${now ? ` (now ${crewList(current.crew)})` : ''}`)
    if (t.trip_date) parts.push(`date ${t.trip_date}`)
    if ('shift' in t) parts.push(`shift ${t.shift || '—'}`)
    if (t.scheduled_depart_at) parts.push(`depart ${formatWib(t.scheduled_depart_at)}`)
    if (t.planned_arrival_at) parts.push(`arrival ${formatWib(t.planned_arrival_at)}`)
    if (t.planned_return_at) parts.push(`return ${formatWib(t.planned_return_at)}`)
    if (t.stops) parts.push(`${t.stops.length} stops`)
    if (t.shipments) parts.push(`jobs: ${t.shipments.length}`)
    if (t.cancel) parts.push('cancel trip')
    lines.push(`${current?.code || 'trip'}: ${parts.join(', ') || 'changes'}`)
  }
  for (const s of p.shipments || []) {
    const current = shipment(s.shipment_id)
    const now = change.status === 'pending' && current ? ` (now ${qtySummary(current.plannedQty)})` : ''
    lines.push(`${current?.code || 'shipment'}: qty ${qtySummary(s.planned_qty)}${now}`)
  }
  for (const s of p.new_shipments || []) lines.push(`new shipment: qty ${qtySummary(s.planned_qty)}`)
  for (const t of p.new_trips || []) lines.push(`new trip on ${t.trip_date}`)
  if (!lines.length) return null
  return <ul className="mt-1 list-disc pl-5 text-xs text-gray-700">{lines.map((l, i) => <li key={i}>{l}</li>)}</ul>
}

function VersionHistory({ versions, loading, error, crewNames }) {
  const [openVersion, setOpenVersion] = useState(null)
  if (loading) return <p className="text-sm text-gray-500">Loading…</p>
  if (error) return <p role="alert" className="text-sm text-red-700">{error.message}</p>
  if (versions.length === 0) return <p className="text-sm text-gray-500">No approved version yet — version 1 is recorded when the plan is approved.</p>
  const crewName = (id) => crewNames[id] || 'crew member'

  return (
    <ol className="space-y-2 text-sm">
      {versions.map((v, i) => {
        const previous = versions[i + 1] // newest first
        const trips = v.snapshot.trips || []
        const changed = previous ? snapshotDiff(previous.snapshot, v.snapshot) : []
        return (
          <li key={v.version} data-testid="plan-version" className="rounded border p-3">
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-semibold">v{v.version}</span>
              <span className="text-xs text-gray-500">approved by {v.createdBy || '—'} · {formatWib(v.createdAt)}</span>
              {v.change ? <span className="rounded bg-blue-50 px-1.5 text-xs text-blue-800">{v.change.kind} change: “{v.change.reason}”</span>
                : <span className="rounded bg-gray-100 px-1.5 text-xs">initial approval</span>}
              <button type="button" onClick={() => setOpenVersion(openVersion === v.version ? null : v.version)} aria-expanded={openVersion === v.version}
                className="ml-auto text-xs text-blue-600 hover:underline">{openVersion === v.version ? 'Hide' : 'Show'} snapshot</button>
            </div>
            {changed.length > 0 && (
              <p className="mt-1 text-xs text-amber-800">Changed from v{previous.version}: {changed.map(([code, d]) => `${code} (${d.join(', ')})`).join('; ')}</p>
            )}
            {openVersion === v.version && (
              <div className="mt-2 space-y-1 text-xs">
                {trips.map((t) => (
                  <p key={t.code}>
                    <span className="font-mono">{t.code}</span> · {t.vehicle || 'no vehicle'} · {t.trip_date}{t.shift ? ` ${t.shift}` : ''} · depart {formatWib(t.scheduled_depart_at)}
                    {' · '}crew: {(t.crew || []).map((c) => `${crewName(c.crew_member_id)} (${c.role})`).join(', ') || '—'}
                    {' · '}jobs: {(t.jobs || []).map((j) => j.shipment).join(', ') || '—'}
                  </p>
                ))}
                {(v.snapshot.shipments || []).map((s) => (
                  <p key={s.code} className="text-gray-600"><span className="font-mono">{s.code}</span> · {s.request} · qty {qtySummary(s.planned_qty)} · {s.status}</p>
                ))}
                {v.snapshot.violations_at_approval?.length > 0 && <ViolationList violations={v.snapshot.violations_at_approval} />}
              </div>
            )}
          </li>
        )
      })}
    </ol>
  )
}
