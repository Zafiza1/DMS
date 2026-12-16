import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { ViolationList } from '../components/plan/ConstraintPanel'
import { Alert, Badge, Card, Details, EmptyState, Loading, PageHeader, StatusBadge, Steps } from '../components/ui'
import { changeStatus, titleCase } from '../labels'
import PlanChangeForm from './PlanChangeForm'
import { BUILDERS, CHANGE_KINDS, CREW_READERS, VIEWERS, formatWib, qtySummary, snapshotDiff } from './PlanModel'

const KIND_LABELS = { ...Object.fromEntries(CHANGE_KINDS), split: 'Split', other: 'Other' }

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

  const [changing, setChanging] = useState(false)
  const changeVehicles = useQuery({
    queryKey: ['vehicles', 'usable'], queryFn: () => api('/vehicles?status=available,assigned&limit=100'), enabled: changing, retry: networkOnly,
  })

  if (!allowed) return <Alert tone="error">You do not have access to distribution plans.</Alert>
  if (planQuery.error) {
    return <Alert tone="error" title={planQuery.error.status === 404 ? 'Plan not found.' : 'Could not load the plan'}>{planQuery.error.status === 404 ? 'It may have been removed, or the link is wrong.' : planQuery.error.message}</Alert>
  }
  if (!planQuery.data) return <Loading />

  const plan = planQuery.data.data
  const changes = changesQuery.data?.data || []
  const versions = versionsQuery.data?.data || []
  const crew = crewQuery.data?.data || []
  const vehicles = vehicleQueries.map((q) => q.data?.data).filter(Boolean)
  const vehiclesLoading = vehicleQueries.some((q) => q.isLoading)
  // Names for crew ids: the plan's own trips first (also for viewers without crew access), then the crew list.
  const crewNames = Object.fromEntries([
    ...crew.map((c) => [c.id, c.name]),
    ...plan.trips.flatMap((t) => t.crew).filter((c) => c.name).map((c) => [c.crewMemberId, c.name]),
  ])
  const pending = changes.filter((c) => c.status === 'pending').length
  const setTab = (next) => setParams({ tab: next }, { replace: true })
  const latest = versions[0]
  const tabs = [['plan', 'Rencana', null], ['changes', 'Permintaan perubahan', pending || null], ['versions', 'Versi', versions.length || null]]
  const stoppedLabel = plan.status === 'cancelled' ? 'Cancelled' : plan.status === 'superseded' ? 'Superseded' : null

  const onTabKeys = (e) => {
    const keys = tabs.map(([k]) => k)
    const at = keys.indexOf(tab)
    const next = { ArrowRight: (at + 1) % keys.length, ArrowLeft: (at - 1 + keys.length) % keys.length, Home: 0, End: keys.length - 1 }[e.key]
    if (next === undefined) return
    e.preventDefault()
    setTab(keys[next])
    document.getElementById(`tab-${keys[next]}`)?.focus()
  }

  return (
    <div>
      <PageHeader
        back={{ to: '/plans', label: 'Distribution plans' }}
        title={<>Plan <span className="font-mono">{plan.code}</span></>}
        meta={<><StatusBadge kind="plan" status={plan.status} /><Badge tone="slate">Version {plan.version}</Badge></>}
        description={`${plan.trips.length} trip(s) · ${plan.shipments.length} shipment(s) · built by ${plan.createdBy || '—'}`}
      />

      <Card className="mb-6" bodyClassName="px-4 py-5 sm:px-6">
        <Steps label="Plan progress" steps={PLAN_STEPS} stopped={stoppedLabel} complete={plan.status === 'active'}
          current={stoppedLabel ? (plan.approvedAt ? 'active' : plan.submittedAt ? 'pending_approval' : 'draft') : plan.status} />
        <NextStep plan={plan} user={user} hasRole={hasRole} pendingChanges={pending} />
      </Card>

      {plan.lastDecision && ['draft', 'cancelled'].includes(plan.status) && (
        <Alert tone={plan.lastDecision.action === 'rejected' ? 'warning' : 'error'} className="mb-6"
          title={plan.lastDecision.action === 'rejected' ? 'Sent back by the Distribution Manager' : 'Plan cancelled'}>
          “{plan.lastDecision.note || 'no note'}” — {plan.lastDecision.by}, {formatWib(plan.lastDecision.at)}
        </Alert>
      )}

      <div className="mb-6 grid gap-6 lg:grid-cols-3">
        <Card title="Who did what" className="min-w-0 lg:col-span-2">
          <Details columns="sm:grid-cols-2" items={[
            ['Built by', `${plan.createdBy || '—'} · ${formatWib(plan.createdAt)}`],
            ['Submitted by', plan.submittedBy ? `${plan.submittedBy} · ${formatWib(plan.submittedAt)}` : 'Not submitted yet'],
            [plan.version > 1 ? 'First approved by' : 'Approved by', plan.approvedBy ? `${plan.approvedBy} · ${formatWib(plan.approvedAt)}` : 'Not approved yet'],
            latest && latest.version > 1 && [`Version ${latest.version} approved by`, `${latest.createdBy || '—'} · ${formatWib(latest.createdAt)}`],
            plan.notes && ['Notes', plan.notes, true],
          ]} />
        </Card>
        <Card title="Actions">
          <PlanActions plan={plan} user={user} hasRole={hasRole} onRequestChange={() => setChanging(true)} />
        </Card>
      </div>

      {changing && (
        <div className="mb-6">
          {changeVehicles.data
            ? <PlanChangeForm plan={plan} vehicles={changeVehicles.data.data} crew={crew}
                onDone={() => { setChanging(false); setTab('changes') }} onCancel={() => setChanging(false)} />
            : <Loading />}
        </div>
      )}

      <div role="tablist" aria-label="Bagian rencana" onKeyDown={onTabKeys} className="flex gap-6 border-b border-slate-200">
        {tabs.map(([key, label, count]) => (
          <button key={key} type="button" role="tab" id={`tab-${key}`} aria-controls="plan-tabpanel" aria-selected={tab === key} tabIndex={tab === key ? 0 : -1} onClick={() => setTab(key)}
            className={`-mb-px inline-flex items-center gap-2 border-b-2 px-1 pb-3 text-sm font-medium transition-colors ${
              tab === key ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800'}`}>
            {label}
            {count != null && <span className={`rounded-full px-2 py-0.5 text-xs ${key === 'changes' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'}`}>{key === 'changes' ? `${count} menunggu` : count}</span>}
          </button>
        ))}
      </div>
      <div role="tabpanel" id="plan-tabpanel" aria-labelledby={`tab-${tab}`} className="pt-6">
        {tab === 'plan' && <PlanContent plan={plan} />}
        {tab === 'changes' && (
          <ChangeList plan={plan} changes={changes} loading={changesQuery.isLoading} error={changesQuery.error} user={user} hasRole={hasRole} vehicles={vehicles} vehiclesLoading={vehiclesLoading} crewNames={crewNames} />
        )}
        {tab === 'versions' && <VersionHistory versions={versions} loading={versionsQuery.isLoading} error={versionsQuery.error} crewNames={crewNames} />}
      </div>
    </div>
  )
}

function PlanActions({ plan, user, hasRole, onRequestChange }) {
  const qc = useQueryClient()
  const [mode, setMode] = useState(null) // 'approve' | 'reject' | 'cancel'
  const [note, setNote] = useState('')
  const isBuilder = hasRole(...BUILDERS)
  const isManager = hasRole('manager')
  const independent = isIndependentManager(plan, user, hasRole)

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

  const canCancel = (['draft', 'pending_approval'].includes(plan.status) && isBuilder) || (plan.status === 'active' && isManager)
  const waitingOnOthers = plan.status === 'pending_approval' && isManager && !independent
  const nothing = !(plan.status === 'draft' && isBuilder) && !(plan.status === 'pending_approval' && independent) && !(plan.status === 'active' && isBuilder) && !canCancel

  if (['approve', 'reject', 'cancel'].includes(mode)) {
    return (
      <form onSubmit={(e) => { e.preventDefault(); act.mutate(mode) }} aria-label={`${mode} plan`} className="space-y-3 text-sm">
        <p className="font-medium text-slate-900">{mode === 'approve' ? `Setujui versi ${plan.version}` : mode === 'reject' ? 'Kembalikan ke penyusun' : 'Batalkan rencana ini'}</p>
        {mode === 'approve' && (
          <>
            <p className="text-slate-600">The plan becomes active: its requests are marked <em>planned</em> and its trips are scheduled.</p>
            {plan.validation?.warnings > 0 && <Alert tone="warning">The plan has {plan.validation.warnings} warning(s) — check the Plan tab first.</Alert>}
          </>
        )}
        {mode === 'reject' && <p className="text-slate-600">The plan goes back to draft so the planner can fix it.</p>}
        {mode === 'cancel' && plan.status === 'active' && <p className="text-slate-600">Its requests go back to the queue. Not possible once a trip is on the road.</p>}
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{mode === 'approve' ? 'Note (optional)' : 'Reason (shown to the planner, at least 5 characters)'}</span>
          <textarea value={note} onChange={(e) => setNote(e.target.value)} required={mode !== 'approve'} minLength={mode === 'approve' ? undefined : 5} maxLength={1000} rows={3} className="border px-3 py-2" />
        </label>
        {act.error && (
          <Alert tone="error">
            <p>{act.error.message}</p>
            {act.error.status === 409 && <button type="button" onClick={refresh} className="mt-1 font-medium underline">Muat ulang rencana</button>}
            {act.error.body?.validation && <div className="mt-2"><ViolationList violations={act.error.body.validation.violations} /></div>}
          </Alert>
        )}
        <div className="flex flex-col gap-2">
          <button type="submit" disabled={act.isPending} className={`btn ${mode === 'approve' ? 'btn-success' : 'btn-danger'}`}>
            {act.isPending ? 'Memproses…' : mode === 'approve' ? `Setujui v${plan.version}` : mode === 'reject' ? 'Kembalikan ke penyusun' : 'Batalkan rencana'}
          </button>
          <button type="button" onClick={() => setMode(null)} className="btn btn-secondary">Back</button>
        </div>
      </form>
    )
  }

  return (
    <section aria-label="Plan actions" className="flex flex-col gap-2 text-sm">
      {plan.status === 'draft' && isBuilder && <Link to={`/plans/${plan.id}/edit`} className="btn btn-primary"><Icon name="pencil" />Open in builder</Link>}
      {plan.status === 'pending_approval' && independent && (
        <>
          <button type="button" onClick={() => open('approve')} className="btn btn-success"><Icon name="check" />Setujui</button>
          <button type="button" onClick={() => open('reject')} className="btn btn-danger-outline">Kembalikan ke penyusun</button>
        </>
      )}
      {plan.status === 'active' && isBuilder && (
        <button type="button" onClick={onRequestChange} className="btn btn-primary"><Icon name="pencil" />Request change</button>
      )}
      {canCancel && <button type="button" onClick={() => open('cancel')} className="btn btn-ghost text-red-600 hover:bg-red-50 hover:text-red-700">Batalkan rencana</button>}
      {waitingOnOthers && <p className="text-slate-600">You built or submitted this plan, so another Distribution Manager must approve it — nobody approves their own plan.</p>}
      {plan.status === 'pending_approval' && !isManager && <p className="text-slate-600">Awaiting approval by the Distribution Manager.</p>}
      {nothing && !waitingOnOthers && plan.status !== 'pending_approval' && <p className="text-slate-500">Nothing for you to do on this plan.</p>}
    </section>
  )
}

/** Mirrors DistributionPlanPolicy::approve: a manager who neither created nor submitted the plan. */
function isIndependentManager(plan, user, hasRole) {
  return hasRole('manager') && Boolean(plan.submittedById) && user?.id !== plan.createdById && user?.id !== plan.submittedById
}

const PLAN_STEPS = [
  { key: 'draft', label: 'Draft' },
  { key: 'pending_approval', label: 'Manager approval' },
  { key: 'active', label: 'Active' },
]

/** The sentence under the progress tracker: who acts next. */
function NextStep({ plan, user, hasRole, pendingChanges }) {
  const builder = hasRole(...BUILDERS)
  let you = false
  let text
  if (plan.status === 'draft') {
    you = builder
    text = builder ? 'open the plan in the builder, fix any problems and submit it for approval.' : 'the planner is preparing this plan.'
  } else if (plan.status === 'pending_approval') {
    you = isIndependentManager(plan, user, hasRole)
    text = you ? 'check the trips and the constraint check below, then approve the plan or send it back.' : 'a Distribution Manager who did not build the plan reviews and approves it.'
  } else if (plan.status === 'active') {
    you = pendingChanges > 0 && hasRole('manager')
    text = you
      ? `${pendingChanges} change request(s) wait for a decision — see the Change requests tab.`
      : 'the plan is approved and the trips follow it. Any change goes through a change request.'
  } else {
    text = plan.status === 'cancelled' ? 'this plan was cancelled; its requests are back in the queue.' : 'this plan was replaced by a newer one.'
  }
  return (
    <div className={`mt-5 flex gap-3 rounded-lg px-4 py-3 text-sm ${you ? 'bg-blue-50 text-blue-900' : 'bg-slate-50 text-slate-700'}`}>
      <Icon name={you ? 'arrowRight' : 'info'} className={`mt-0.5 size-4 ${you ? 'text-blue-600' : 'text-slate-400'}`} />
      <p><span className="font-semibold">{you ? 'Your turn: ' : 'Status: '}</span>{text}</p>
    </div>
  )
}

function PlanContent({ plan }) {
  const validation = plan.validation
  const clean = validation && validation.errors === 0 && validation.warnings === 0
  return (
    <div className="space-y-6 text-sm">
      {validation && (
        <Card title="Constraint check" description="Automatic checks of capacity, cargo, crew, schedule and quantities."
          actions={clean ? <Badge tone="emerald"><Icon name="check" className="size-3" />All clear</Badge>
            : <span className="flex gap-1.5">{validation.errors > 0 && <Badge tone="red">{validation.errors} error(s)</Badge>}{validation.warnings > 0 && <Badge tone="amber">{validation.warnings} warning(s)</Badge>}</span>}>
          {clean ? <p className="text-slate-600">No problems found.</p> : <ViolationList violations={validation.violations} />}
        </Card>
      )}

      <section aria-labelledby="trips-title">
        <h2 id="trips-title" className="mb-3 text-base font-semibold text-slate-900">Trips</h2>
        <div className="grid gap-4 lg:grid-cols-2">
          {plan.trips.map((t) => (
            <article key={t.id} aria-label={`Trip ${t.code}`} data-testid="plan-trip" className="card p-5">
              <header className="mb-4 flex flex-wrap items-center gap-2">
                <span className="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><Icon name="truck" className="size-5" /></span>
                <div className="mr-auto">
                  <p className="font-mono font-semibold text-slate-900">{t.code}</p>
                  <p className="text-xs text-slate-500">{t.vehicle ? `${t.vehicle.plateNo} · ${t.vehicle.type}` : 'No vehicle assigned'}</p>
                </div>
                <StatusBadge kind="trip" status={t.status} />
              </header>
              <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="calendar" className="size-3.5" />When</dt>
                <dd>{formatWib(t.scheduledDepartAt)}{t.shift ? ` · shift ${t.shift}` : ''}{t.plannedReturnAt && <span className="text-slate-500"> · back {formatWib(t.plannedReturnAt)}</span>}</dd>
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="users" className="size-3.5" />Crew</dt>
                <dd>{t.crew.length ? t.crew.map((c) => `${c.name} (${c.role})`).join(', ') : '—'}</dd>
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="package" className="size-3.5" />Carries</dt>
                <dd>{t.jobs.map((j) => `${j.requestCode} · ${j.shipmentCode}`).join(', ') || '—'}</dd>
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="route" className="size-3.5" />Route</dt>
                <dd>{t.stops.map((s) => s.label).join(' → ') || '—'}</dd>
              </dl>
            </article>
          ))}
          {plan.trips.length === 0 && <p className="text-slate-500">No trips.</p>}
        </div>
      </section>

      <Card title="Shipments" description="What each request sends, and how much." bodyClassName="">
        <div className="relative overflow-x-auto">
          <table className="table">
            <caption className="sr-only">Shipments</caption>
            <thead>
              <tr><th scope="col">Shipment</th><th scope="col">Request</th><th scope="col">Planned quantity</th><th scope="col">Status</th></tr>
            </thead>
            <tbody>
              {plan.shipments.map((s) => (
                <tr key={s.id}>
                  <td className="font-mono">{s.code}</td>
                  <td><Link to={`/requests/${s.request.id}`} className="link font-mono">{s.request.code}</Link></td>
                  <td>{qtySummary(s.plannedQty)}</td>
                  <td className="text-slate-600">{titleCase(s.status)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  )
}

function ChangeList({ plan, changes, loading, error, user, hasRole, vehicles, vehiclesLoading, crewNames }) {
  if (loading) return <Loading />
  if (error) return <Alert tone="error">{error.message}</Alert>
  if (changes.length === 0) {
    return (
      <Card bodyClassName="">
        <EmptyState icon="pencil" title="No change requests">
          {plan.status === 'active'
            ? 'An approved plan is changed through a change request: use “Request change” above. A Distribution Manager then approves it.'
            : 'Change requests are possible once the plan is approved.'}
        </EmptyState>
      </Card>
    )
  }
  return (
    <ul className="space-y-4">
      {changes.map((c) => <ChangeItem key={c.id} plan={plan} change={c} user={user} hasRole={hasRole} vehicles={vehicles} vehiclesLoading={vehiclesLoading} crewNames={crewNames} />)}
    </ul>
  )
}

function ChangeItem({ plan, change, user, hasRole, vehicles, vehiclesLoading, crewNames }) {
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
    <li data-testid="change-item" className={`card p-5 text-sm ${change.status === 'pending' ? 'border-amber-200' : ''}`}>
      <div className="flex flex-wrap items-center gap-2">
        <span className="font-semibold text-slate-900">{KIND_LABELS[change.kind] || titleCase(change.kind)} change</span>
        <StatusBadge kind="change" status={change.status} />
        <span className="text-xs text-slate-500">on v{change.baseVersion}{change.resultingPlanVersion ? ` → v${change.resultingPlanVersion}` : ''}</span>
        <span className="ml-auto text-xs text-slate-500">by {change.requestedBy?.name} · {formatWib(change.requestedAt)}</span>
      </div>
      <p className="mt-2 text-slate-700">“{change.reason}”</p>
      <ChangeSummary plan={plan} change={change} vehicles={vehicles} vehiclesLoading={vehiclesLoading} crewNames={crewNames} />
      {change.decidedBy && (
        <p className="mt-3 text-xs text-slate-500">{changeStatus(change.status).label} by {change.decidedBy.name} · {formatWib(change.decidedAt)}{change.decisionNote ? ` — “${change.decisionNote}”` : ''}</p>
      )}
      {stale && <Alert tone="warning" className="mt-3">The plan is now v{plan.version}; this request was made on v{change.baseVersion}, so it can only be rejected or withdrawn.</Alert>}

      {(canDecide || canWithdraw) && !mode && (
        <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
          {canDecide && !stale && <button type="button" onClick={() => setMode('approve')} className="btn btn-success btn-sm">Setujui</button>}
          {canDecide && <button type="button" onClick={() => setMode('reject')} className="btn btn-danger-outline btn-sm">Kembalikan ke penyusun</button>}
          {canWithdraw && <button type="button" onClick={() => setMode('cancel')} className="btn btn-secondary btn-sm">Withdraw</button>}
        </div>
      )}
      {change.status === 'pending' && mine && hasRole('manager') && <p className="mt-2 text-xs text-slate-500">Another Distribution Manager decides your own request.</p>}

      {mode && (
        <form onSubmit={(e) => { e.preventDefault(); act.mutate(mode) }} aria-label={`${mode} change`} className="mt-4 space-y-3 rounded-lg bg-slate-50 p-4">
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{mode === 'reject' ? 'Reason (at least 5 characters)' : 'Note (optional)'}</span>
            <textarea value={note} onChange={(e) => setNote(e.target.value)} required={mode === 'reject'} minLength={mode === 'reject' ? 5 : undefined} maxLength={1000} rows={2} className="border px-3 py-2" />
          </label>
          {act.error && (
            <Alert tone="error">
              <p>{act.error.message}</p>
              {act.error.body?.validation && <div className="mt-2"><ViolationList violations={act.error.body.validation.violations} /></div>}
            </Alert>
          )}
          <div className="flex gap-2">
            <button type="submit" disabled={act.isPending} className={`btn btn-sm ${mode === 'approve' ? 'btn-success' : mode === 'reject' ? 'btn-danger' : 'btn-primary'}`}>
              {act.isPending ? 'Memproses…' : mode === 'approve' ? `Setujui → v${plan.version + 1}` : mode === 'reject' ? 'Kembalikan ke penyusun' : 'Tarik kembali'}
            </button>
            <button type="button" onClick={() => { setMode(null); act.reset() }} className="btn btn-secondary btn-sm">Back</button>
          </div>
        </form>
      )}
    </li>
  )
}

/** What the change proposes, in plan terms (codes, plates, names) rather than ids. */
function ChangeSummary({ plan, change, vehicles, vehiclesLoading, crewNames }) {
  const p = change.proposedChange || {}
  const trip = (id) => plan.trips.find((t) => t.id === id)
  const shipment = (id) => plan.shipments.find((s) => s.id === id)
  const plate = (id) => vehicles.find((v) => v.id === id)?.plateNo || plan.trips.find((t) => t.vehicle?.id === id)?.vehicle?.plateNo || (vehiclesLoading ? '…' : 'another vehicle')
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
  return (
    <ul className="mt-3 space-y-1 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">
      {lines.map((l, i) => <li key={i} className="flex gap-2"><Icon name="arrowRight" className="mt-0.5 size-3.5 text-slate-400" />{l}</li>)}
    </ul>
  )
}

function VersionHistory({ versions, loading, error, crewNames }) {
  const [openVersion, setOpenVersion] = useState(null)
  if (loading) return <Loading />
  if (error) return <Alert tone="error">{error.message}</Alert>
  if (versions.length === 0) {
    return (
      <Card bodyClassName="">
        <EmptyState icon="history" title="No approved version yet">Version 1 is recorded when a Distribution Manager approves the plan. Every approved change adds a new version.</EmptyState>
      </Card>
    )
  }
  const crewName = (id) => crewNames[id] || 'crew member'

  return (
    <ol className="relative space-y-4 border-l-2 border-slate-200 pl-6 text-sm">
      {versions.map((v, i) => {
        const previous = versions[i + 1] // newest first
        const trips = v.snapshot.trips || []
        const changed = previous ? snapshotDiff(previous.snapshot, v.snapshot) : []
        return (
          <li key={v.version} data-testid="plan-version" className="card relative p-5">
            <span className={`absolute top-6 -left-[33px] size-3.5 rounded-full border-2 border-white ${i === 0 ? 'bg-blue-600' : 'bg-slate-300'}`} aria-hidden="true" />
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-semibold text-slate-900">v{v.version}</span>
              {i === 0 && <Badge tone="blue">Current</Badge>}
              <span className="text-xs text-slate-500">approved by {v.createdBy || '—'} · {formatWib(v.createdAt)}</span>
              {v.change ? <Badge tone="indigo">{(KIND_LABELS[v.change.kind] || titleCase(v.change.kind)).toLowerCase()} change: “{v.change.reason}”</Badge>
                : <Badge tone="slate">initial approval</Badge>}
              <button type="button" onClick={() => setOpenVersion(openVersion === v.version ? null : v.version)} aria-expanded={openVersion === v.version}
                className="btn btn-ghost btn-sm ml-auto">{openVersion === v.version ? 'Hide' : 'Show'} snapshot</button>
            </div>
            {changed.length > 0 && (
              <p className="mt-2 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-900">Changed from v{previous.version}: {changed.map(([code, d]) => `${code} (${d.join(', ')})`).join('; ')}</p>
            )}
            {openVersion === v.version && (
              <div className="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-700">
                {trips.map((t) => (
                  <p key={t.code}>
                    <span className="font-mono font-medium">{t.code}</span> · {t.vehicle || 'no vehicle'} · {t.trip_date}{t.shift ? ` ${t.shift}` : ''} · depart {formatWib(t.scheduled_depart_at)}
                    {' · '}crew: {(t.crew || []).map((c) => `${crewName(c.crew_member_id)} (${c.role})`).join(', ') || '—'}
                    {' · '}carries: {(t.jobs || []).map((j) => j.shipment).join(', ') || '—'}
                  </p>
                ))}
                {(v.snapshot.shipments || []).map((s) => (
                  <p key={s.code} className="text-slate-500"><span className="font-mono">{s.code}</span> · {s.request} · quantity {qtySummary(s.planned_qty)} · {titleCase(s.status)}</p>
                ))}
                {v.snapshot.violations_at_approval?.length > 0 && <div className="pt-1"><ViolationList violations={v.snapshot.violations_at_approval} /></div>}
              </div>
            )}
          </li>
        )
      })}
    </ol>
  )
}
