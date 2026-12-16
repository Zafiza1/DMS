import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { moveCylinders } from '../api/plans'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import ConstraintPanel from '../components/plan/ConstraintPanel'
import LoadBoard from '../components/plan/LoadBoard'
import OrderPool from '../components/plan/OrderPool'
import { fmtNum, unitWord } from '../components/plan/cylinderModel'
import { Alert, Badge, EmptyState, Loading, PageHeader, StatusBadge } from '../components/ui'
import { planStatus, requestStatus } from '../labels'
import ShipmentsSection from '../components/plan/ShipmentsSection'
import TripCard from '../components/plan/TripCard'
import {
  assignShipment, emptyTrip, generateStops, initialState, loadOntoTrip, planToState, readableErrors, structuralProblems, toDocument, tripLoad, unloadShipment,
} from '../components/plan/planModel'

const networkOnly = (count, error) => !error?.status && count < 2
const BUILDERS = ['supervisor', 'planner', 'manager']

/**
 * SCR-03 Distribution Plan Builder (T-032; FR-011..016; APR-0005 D-01/D-02/D-03).
 * `/plans/new?requests=id,id` starts from requests chosen in the queue; `/plans/:id/edit` opens a
 * saved plan (editable while draft, read-only once submitted). Loads the requests, usable vehicles
 * and active crew, then hands a fully loaded snapshot to the editor.
 */
export default function PlanBuilder() {
  const { id } = useParams()
  const [params] = useSearchParams()
  const { hasRole } = useAuth()
  const allowed = hasRole(...BUILDERS)
  const [reloads, setReloads] = useState(0)
  const [reloadNotice, setReloadNotice] = useState(null)

  const planQuery = useQuery({
    queryKey: ['plan', id],
    queryFn: () => api(`/plans/${id}`),
    enabled: allowed && Boolean(id),
    retry: networkOnly,
  })
  const plan = planQuery.data?.data
  const requestIds = id
    ? [...new Set((plan?.shipments || []).map((s) => s.request.id))]
    : [...new Set((params.get('requests') || '').split(',').filter(Boolean))].slice(0, 50)

  const requestQueries = useQueries({
    queries: requestIds.map((rid) => ({
      queryKey: ['request', rid],
      queryFn: () => api(`/requests/${rid}`),
      enabled: allowed && (!id || Boolean(plan)),
      retry: networkOnly,
    })),
  })
  const vehiclesQuery = useQuery({
    queryKey: ['vehicles', 'usable'],
    queryFn: () => api('/vehicles?status=available,assigned&limit=100'),
    enabled: allowed,
    retry: networkOnly,
  })
  const crewQuery = useQuery({
    queryKey: ['crew', 'active=1&limit=100'],
    queryFn: () => api('/crew?active=1&limit=100'),
    enabled: allowed,
    retry: networkOnly,
  })

  if (!allowed) {
    return <Notice>Only planners and the Distribution Manager build plans.</Notice>
  }
  const failed = planQuery.error || requestQueries.find((q) => q.error)?.error || vehiclesQuery.error || crewQuery.error
  if (failed) {
    return <Notice tone="error">{failed.status === 404 ? 'Plan or request not found.' : failed.message}</Notice>
  }
  const loading = (id && !plan) || requestQueries.some((q) => !q.data) || !vehiclesQuery.data || !crewQuery.data
  if (loading) return <Loading label="Loading requests, vehicles and crew…" />

  const requests = requestQueries.map((q) => q.data.data)
  if (!id) {
    const notPlannable = requests.filter((r) => r.status !== 'validated')
    if (requests.length === 0) return <Notice>Choose validated requests in the <Link to="/queue" className="text-blue-600 underline">queue</Link> first.</Notice>
    if (notPlannable.length) {
      return <Notice tone="error">{notPlannable.map((r) => `${r.code} is “${requestStatus(r.status).label}”`).join('; ')} — only requests that are ready to plan can be planned.</Notice>
    }
  }

  return (
    <Builder
      key={`${id || 'new'}-${reloads}`}
      initialPlan={plan || null}
      requests={requests}
      vehicles={withPlanVehicles(vehiclesQuery.data.data, plan)}
      crew={withPlanCrew(crewQuery.data.data, plan)}
      notice={reloadNotice}
      onReload={async (message = null) => { await planQuery.refetch(); setReloadNotice(message); setReloads((n) => n + 1) }}
    />
  )
}

/** Vehicles already on the plan stay selectable even when no longer usable (the check flags them). */
function withPlanVehicles(vehicles, plan) {
  const extra = (plan?.trips || []).map((t) => t.vehicle).filter((v) => v && !vehicles.some((x) => x.id === v.id))
    .map((v) => ({ id: v.id, plateNo: v.plateNo, type: v.type, capacityWeightKg: null, eligibleCargo: [], status: 'not usable' }))
  return [...vehicles, ...extra]
}

function withPlanCrew(crew, plan) {
  const extra = (plan?.trips || []).flatMap((t) => t.crew || []).filter((c) => !crew.some((x) => x.id === c.crewMemberId))
    .map((c) => ({ id: c.crewMemberId, name: `${c.name} (inactive)`, role: c.role }))
  return [...crew, ...extra.filter((c, i, all) => all.findIndex((x) => x.id === c.id) === i)]
}

function Notice({ children, tone = 'info' }) {
  return (
    <div>
      <PageHeader back={{ to: '/queue', label: 'Request queue' }} title="Plan builder" />
      <Alert tone={tone === 'error' ? 'error' : 'info'}>{children}</Alert>
    </div>
  )
}

function Builder({ initialPlan, requests, vehicles, crew, notice, onReload }) {
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [plan, setPlan] = useState(initialPlan)
  const [state, setState] = useState(() => (initialPlan ? planToState(initialPlan) : initialState(requests)))
  const [requestsById, setRequestsById] = useState(() => Object.fromEntries(requests.map((r) => [r.id, r])))
  const [validation, setValidation] = useState(initialPlan?.validation || null)
  const [savedDoc, setSavedDoc] = useState(() => (initialPlan ? JSON.stringify(toDocument(planToState(initialPlan))) : null))
  const [problems, setProblems] = useState([])
  const [acknowledged, setAcknowledged] = useState(false)
  const [status, setStatus] = useState(notice)
  const [dragging, setDragging] = useState(null)

  const dirty = savedDoc === null || JSON.stringify(toDocument(state)) !== savedDoc
  const submitted = Boolean(plan) && plan.status !== 'draft'

  const accept = (saved) => {
    const next = planToState(saved)
    setPlan(saved)
    setValidation(saved.validation || null)
    setState(next)
    setSavedDoc(JSON.stringify(toDocument(next)))
    setAcknowledged(false)
    qc.setQueryData(['plan', saved.id], { data: saved })
    qc.invalidateQueries({ queryKey: ['requests'] })
  }

  const save = useMutation({
    mutationFn: () => {
      const doc = toDocument(state)
      return plan
        ? api(`/plans/${plan.id}`, { method: 'PATCH', body: { ...doc, expected_updated_at: plan.updatedAt } })
        : api('/plans', { method: 'POST', body: doc })
    },
    onSuccess: (res) => {
      const created = !plan
      accept(res.data)
      const dropped = (state.requestIds || []).filter((rid) => !state.shipments.some((x) => x.requestId === rid)).map((rid) => requestsById[rid]?.code).filter(Boolean)
      setStatus(`Draft ${res.data.code} saved — ${res.data.validation?.errors ?? 0} error(s), ${res.data.validation?.warnings ?? 0} warning(s).`
        + (dropped.length ? ` Not in the plan because nothing was loaded: ${dropped.join(', ')}.` : ''))
      if (created) navigate(`/plans/${res.data.id}/edit`, { replace: true })
    },
  })
  const recheck = useMutation({
    mutationFn: () => api(`/plans/${plan.id}/validate`, { method: 'POST' }),
    onSuccess: (res) => { setValidation(res.data); setAcknowledged(false) },
  })
  const submit = useMutation({
    // The version on screen is the version submitted: the server refuses (409) when the draft changed.
    mutationFn: () => api(`/plans/${plan.id}/submit`, { method: 'POST', body: { acknowledge_warnings: acknowledged, expected_updated_at: plan.updatedAt } }),
    onSuccess: (res) => accept(res.data),
    onError: (e) => {
      if (e.status === 409 || e.status === 422) {
        onReload(`Not submitted: ${e.message} The latest saved version is shown below — review it and submit again.`)
      }
    },
  })
  // Inputs stay locked while a save or submit is in flight, so no edit is lost when the response arrives.
  const readOnly = submitted || save.isPending || submit.isPending

  /** Cylinder moves apply to the saved draft; the answer is the updated plan, which replaces the screen state. */
  const moveUnits = async (moves, info) => {
    try {
      const res = await moveCylinders(plan.id, moves, plan.updatedAt)
      const saved = res.data
      const missing = [...new Set((saved.shipments || []).map((s) => s.request.id))].filter((rid) => !requestsById[rid])
      const fetched = await Promise.all(missing.map((rid) => qc.fetchQuery({ queryKey: ['request', rid], queryFn: () => api(`/requests/${rid}`) })))
      if (fetched.length) setRequestsById((m) => ({ ...m, ...Object.fromEntries(fetched.map((r) => [r.data.id, r.data])) }))
      accept(saved)
      qc.invalidateQueries({ queryKey: ['pool'] })
      const word = unitWord(info.item)
      const left = Math.max(0, Math.floor(Number(info.item.remainingQty ?? info.item.qty)) - info.n)
      const trip = (saved.trips || []).find((t) => t.key === info.tripKey)
      setStatus(`${info.n} ${word} ${info.order.code} dipindahkan ke ${trip?.vehicle?.plateNo ? `${info.tripKey} (${trip.vehicle.plateNo})` : info.tripKey}. Sisa ${fmtNum(left)} ${word}.`)
    } catch (e) {
      if (e.status === 409) onReload('Rencana diubah di tempat lain; versi terbaru ditampilkan. Ulangi pemindahan.')
      throw e
    }
  }

  const trySave = () => {
    const found = structuralProblems(state, requestsById)
    setProblems(found)
    if (found.length === 0) save.mutate()
  }

  const addRequest = async (requestId) => {
    const res = await qc.fetchQuery({ queryKey: ['request', requestId], queryFn: () => api(`/requests/${requestId}`) })
    const request = res.data
    if (request.status !== 'validated') throw new Error(`${request.code} is “${requestStatus(request.status).label}”; only requests that are ready to plan can be added.`)
    setRequestsById((m) => ({ ...m, [request.id]: request }))
    setState((s) => ({ ...s, requestIds: [...(s.requestIds || []).filter((x) => x !== request.id), request.id] }))
    setStatus(`${request.code} added — drag it onto a trip to load it.`)
  }
  const removeRequest = (requestId) => {
    setStatus(`${requestsById[requestId]?.code || 'Request'} removed from the plan.`)
    setState((s) => {
    const keys = s.shipments.filter((x) => x.requestId === requestId).map((x) => x.key)
    return withAutoStops(s, {
      ...s,
      requestIds: (s.requestIds || []).filter((x) => x !== requestId),
      shipments: s.shipments.filter((x) => x.requestId !== requestId),
      trips: s.trips.map((t) => ({ ...t, shipmentKeys: t.shipmentKeys.filter((k) => !keys.includes(k)) })),
    })
    })
  }

  /** Stops the planner has not edited follow the trip's loads; edited stops are left alone. */
  const withAutoStops = (before, after) => ({
    ...after,
    trips: after.trips.map((t) => {
      const old = before.trips.find((x) => x.key === t.key)
      if (!old || old.shipmentKeys.join() === t.shipmentKeys.join()) return t
      const shape = (stops) => JSON.stringify(stops.map((x) => [x.role, x.label, x.requestLocationId, x.plannedArrivalAt || '']))
      const untouched = old.stops.length === 0 || shape(old.stops) === shape(generateStops(old, before.shipments, requestsById))
      if (!untouched) return t
      return { ...t, stops: t.shipmentKeys.length ? generateStops(t, after.shipments, requestsById) : [] }
    }),
  })

  /** Drag-and-drop (or "Load onto…"): load as much of the request as the trip's vehicle still takes. */
  const loadRequest = (requestId, tripKey) => {
    setDragging(null)
    const request = requestsById[requestId]
    const label = tripLabels[tripKey] || 'the trip'
    const result = loadOntoTrip(state, requestId, tripKey, requestsById, vehicles)
    const fmt = (n) => Number(n).toLocaleString('en-GB', { maximumFractionDigits: 3 })
    const unit = (item, n) => (item.uom || 'unit') + ((item.uom || 'unit') === 'unit' && n !== 1 ? 's' : '')
    // Per line, so different units are never added together: "50 of 100 tabung + 10 of 40 drum".
    const said = (pick) => result.lines.filter((l) => pick(l) > 0).map((l) => `${fmt(pick(l))} ${unit(l.item, pick(l))}`).join(' + ')
    const loadedText = result.lines.filter((l) => l.loaded > 0)
      .map((l) => (l.loaded < l.before ? `${fmt(l.loaded)} of ${fmt(l.before)} ${unit(l.item, l.before)}` : `${fmt(l.loaded)} ${unit(l.item, l.loaded)}`)).join(' + ')
    if (result.loaded === 0) {
      const room = result.room && [Number.isFinite(result.room.kg) && `${fmt(Math.max(0, result.room.kg))} kg`, Number.isFinite(result.room.m3) && `${fmt(Math.max(0, result.room.m3))} m³`].filter(Boolean).join(' · ')
      setStatus(result.waiting === 0 && !result.full
        ? `${request?.code} is already fully loaded.`
        : room && result.room.kg > 0 && result.room.m3 > 0
          ? `Not even one unit of ${request?.code} fits on ${label} (free: ${room}). Drop it on another trip or choose a bigger vehicle.`
          : `${label} is full — nothing of ${request?.code} fits. Drop it on another trip or choose a bigger vehicle.`)
      return
    }
    setState(withAutoStops(state, result.state))
    const kg = result.load.weightUnknown ? '' : ` (≈ ${fmt(result.load.kg)} kg)`
    if (result.noVehicle) {
      setStatus(`Loaded all ${loadedText} of ${request.code} onto ${label}${kg}. Choose a vehicle for this trip to check the load.`)
    } else if (result.waiting > 0) {
      setStatus(`Loaded ${loadedText} of ${request.code} onto ${label}${kg} — the vehicle is now full. Still waiting: ${said((l) => Math.round((l.before - l.loaded) * 1000) / 1000)} — drop it on another trip.`)
    } else {
      setStatus(`Loaded ${loadedText} of ${request.code} onto ${label}${kg}.`)
    }
  }
  const unload = (shipmentKey) => {
    const code = requestsById[state.shipments.find((x) => x.key === shipmentKey)?.requestId]?.code
    setState(withAutoStops(state, unloadShipment(state, shipmentKey)))
    setStatus(`${code || 'Shipment'} taken off the trip — it is waiting to be loaded again.`)
  }

  const tripLabels = Object.fromEntries(state.trips.map((t, i) => [t.key, t.key.startsWith('new-') ? `Trip ${i + 1} (new)` : t.key]))
  const previews = state.trips.map((t) => {
    const load = tripLoad(t, state.shipments, requestsById)
    const v = vehicles.find((x) => x.id === t.vehicleId)
    return { key: t.key, label: tripLabels[t.key], ...load, capacityKg: v?.capacityWeightKg ? Number(v.capacityWeightKg) : null }
  })

  const errors = validation?.errors ?? 0
  const warnings = validation?.warnings ?? 0
  const canSubmit = plan && !readOnly && !dirty && validation && errors === 0 && (warnings === 0 || acknowledged)
  const saveError = save.error
  const saveMessages = saveError?.status === 422 && saveError.errors
    ? readableErrors(saveError.errors)
    : saveError ? [saveError.message] : []

  return (
    <div>
      <PageHeader
        back={plan ? { to: `/plans/${plan.id}`, label: `Plan ${plan.code}` } : { to: '/queue', label: 'Request queue' }}
        title={plan ? <>Plan builder · <span className="font-mono">{plan.code}</span></> : 'New distribution plan'}
        meta={<>
          {plan && <StatusBadge kind="plan" status={plan.status} />}
          {dirty && !submitted && <Badge tone="amber" dot>Unsaved changes</Badge>}
        </>}
        description="Drag each request onto a trip — the vehicle is filled up to its capacity and the rest waits for the next trip. Give each trip a driver and a departure time, then submit the plan for approval."
      />
      <p role="status" className={status ? 'mb-4 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700' : 'sr-only'}>{status}</p>

      {submitted && (
        <Alert tone="info" className="mb-5" title={plan.status === 'pending_approval' ? 'Submitted for approval' : `This plan is ${planStatus(plan.status).label.toLowerCase()}`}>
          {plan.status === 'pending_approval'
            ? 'A Distribution Manager reviews it now; it can no longer be edited here.'
            : 'It is shown read-only.'}
          {' '}<Link to={`/plans/${plan.id}`}>Open the plan page</Link>
        </Alert>
      )}

      {!submitted && (
        <ol aria-label="How to build a plan" className="mb-6 grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
          {[
            ['Choose vehicles', 'Add a trip per vehicle and pick the vehicle, so its capacity is known.'],
            ['Drag to load', 'Drag requests onto trips. Each drop loads what fits; the rest stays waiting.'],
            ['Save and check', 'Saving runs the plan check. Fix every error; review warnings.'],
            ['Submit', 'Send the plan to a Distribution Manager for approval.'],
          ].map(([title, text], i) => (
            <li key={title} className="flex gap-3 rounded-xl border border-slate-200 bg-white p-3">
              <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-700">{i + 1}</span>
              <span><span className="font-medium text-slate-900">{title}</span><span className="block text-xs text-slate-500">{text}</span></span>
            </li>
          ))}
        </ol>
      )}

      <div className="grid gap-6 xl:grid-cols-3">
        <div className="min-w-0 space-y-6 xl:col-span-2">
          {!submitted && (
            <OrderPool
              trips={state.trips.filter((t) => !t.key.startsWith('new-')).map((t) => ({ key: t.key, label: tripLabels[t.key] }))}
              canMove={Boolean(plan) && !dirty && !readOnly}
              blockedReason={!plan ? 'Simpan draft dulu; pemindahan tabung berlaku pada rencana yang sudah disimpan.' : dirty ? 'Simpan perubahan dulu sebelum memindahkan tabung.' : null}
              onMove={moveUnits}
              onAdd={(rid) => addRequest(rid).catch((e) => setStatus(e.message))}
            />
          )}
          <div>
            <LoadBoard
              state={state} requestsById={requestsById} tripLabels={tripLabels} readOnly={readOnly}
              onLoad={loadRequest} onAddRequest={addRequest} onRemoveRequest={removeRequest} onDragChange={setDragging}
            />
          </div>

          <section aria-labelledby="trips-heading" className="space-y-4">
            <div className="flex flex-wrap items-end justify-between gap-2">
              <div>
                <h2 id="trips-heading" className="text-base font-semibold text-slate-900">Trips</h2>
                <p className="text-sm text-slate-500">One trip is one vehicle going out. Several shipments on the same trip travel together.</p>
              </div>
              {!readOnly && (
                <button type="button" onClick={() => setState((s) => ({ ...s, trips: [...s.trips, emptyTrip(s.trips[0]?.tripDate)] }))}
                  className="btn btn-secondary btn-sm"><Icon name="plus" className="size-3.5" />Add trip</button>
              )}
            </div>
            {state.trips.length === 0 && <div className="card"><EmptyState icon="truck" title="No trips yet">Add a trip, then assign shipments to it.</EmptyState></div>}
            {state.trips.map((trip, i) => (
              <TripCard
                key={trip.key} trip={trip} label={tripLabels[trip.key]} state={state} requestsById={requestsById}
                vehicles={vehicles} crew={crew} validation={dirty ? null : validation} readOnly={readOnly}
                onChange={(next) => setState((s) => ({ ...s, trips: s.trips.map((t, j) => (j === i ? next : t)) }))}
                onRemove={() => {
                  setStatus(`${tripLabels[trip.key]} removed; its goods are waiting to be loaded again.`)
                  setState((s) => {
                  // Goods on a removed trip go back to waiting instead of becoming shipments on no trip.
                  const keys = s.trips[i].shipmentKeys
                  return { ...s, shipments: s.shipments.filter((x) => !keys.includes(x.key)), trips: s.trips.filter((_, j) => j !== i) }
                  })
                }}
                dragging={Boolean(dragging)} onDropRequest={(requestId) => loadRequest(requestId, trip.key)} onUnload={unload}
              />
            ))}
          </section>

          <details className="group">
            <summary className="mb-3 inline-flex items-center gap-1 text-sm font-medium text-slate-600 select-none hover:text-slate-900">
              <Icon name="chevronRight" className="size-4 transition-transform group-open:rotate-90" />Adjust loaded quantities manually
            </summary>
            <ShipmentsSection
              state={state} requestsById={requestsById} tripLabels={tripLabels} validation={dirty ? null : validation} readOnly={readOnly}
              onChange={setState} onRemoveRequest={removeRequest}
              onAssign={(shipmentKey, tripKey) => setState((s) => assignShipment(s, shipmentKey, tripKey))}
            />
          </details>

          <label className="card block p-5 text-sm">
            <span className="field-label">Notes for the approver and the team</span>
            <textarea value={state.notes} disabled={readOnly} maxLength={2000} rows={2} placeholder="Anything the manager or the drivers should know"
              onChange={(e) => setState((s) => ({ ...s, notes: e.target.value }))} className="input" />
          </label>
        </div>

        <aside className="min-w-0 space-y-4 xl:sticky xl:top-6 xl:self-start">
          {!submitted && (
            <section aria-label="Save and submit" className="card space-y-3 p-5 text-sm">
              {problems.length > 0 && (
                <Alert tone="error" title="Fix these before saving"><ul className="list-disc space-y-0.5 pl-4">{problems.map((p) => <li key={p}>{p}</li>)}</ul></Alert>
              )}
              {saveMessages.length > 0 && (
                <Alert tone="error">
                  {saveError.status === 409
                    ? <>The plan was changed elsewhere. <button type="button" onClick={() => onReload()} className="font-medium underline">Reload the latest version</button> (your unsaved edits are dropped).</>
                    : <ul className="list-disc pl-4">{saveMessages.map((m, i) => <li key={i}>{m}</li>)}</ul>}
                </Alert>
              )}
              <button type="button" onClick={trySave} disabled={save.isPending || (!dirty && Boolean(plan))} className="btn btn-secondary w-full">
                <Icon name="save" />{save.isPending ? 'Saving…' : 'Save draft'}
              </button>

              {warnings > 0 && errors === 0 && !dirty && (
                <label className="flex items-start gap-2 rounded-lg bg-amber-50 p-3 text-amber-900">
                  <input type="checkbox" checked={acknowledged} onChange={(e) => setAcknowledged(e.target.checked)} className="mt-0.5" />
                  I have reviewed the {warnings} warning(s) and submit anyway.
                </label>
              )}
              <button type="button" onClick={() => submit.mutate()} disabled={!canSubmit || submit.isPending} className="btn btn-primary w-full">
                <Icon name="send" />{submit.isPending ? 'Submitting…' : 'Submit for approval'}
              </button>
              <p className="text-xs text-slate-500">
                {!plan && 'Save the draft first — saving runs the plan check.'}
                {plan && dirty && 'Save your changes before submitting.'}
                {plan && !dirty && errors > 0 && 'Fix the errors in the plan check to submit.'}
                {plan && !dirty && errors === 0 && warnings > 0 && !acknowledged && 'Tick the box to confirm you reviewed the warnings.'}
                {canSubmit && 'Ready to submit.'}
              </p>
              {submit.error && <Alert tone="error">{submit.error.message}</Alert>}
            </section>
          )}

          <ConstraintPanel validation={validation} dirty={dirty} saved={Boolean(plan)} checking={recheck.isPending}
            onRecheck={() => recheck.mutate()} previews={previews} />
        </aside>
      </div>
    </div>
  )
}
