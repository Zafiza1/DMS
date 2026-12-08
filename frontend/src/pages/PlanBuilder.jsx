import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import ConstraintPanel from '../components/plan/ConstraintPanel'
import ShipmentsSection from '../components/plan/ShipmentsSection'
import TripCard from '../components/plan/TripCard'
import {
  assignShipment, emptyTrip, fullShipment, initialState, planToState, readableErrors, structuralProblems, toDocument, tripLoad,
} from '../components/plan/planModel'

const networkOnly = (count, error) => !error?.status && count < 2
const BUILDERS = ['planner', 'manager']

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
  if (loading) return <p className="text-gray-500">Loading…</p>

  const requests = requestQueries.map((q) => q.data.data)
  if (!id) {
    const notPlannable = requests.filter((r) => r.status !== 'validated')
    if (requests.length === 0) return <Notice>Choose validated requests in the <Link to="/queue" className="text-blue-600 underline">queue</Link> first.</Notice>
    if (notPlannable.length) {
      return <Notice tone="error">{notPlannable.map((r) => `${r.code} is ${r.status}`).join('; ')} — only validated requests can be planned.</Notice>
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
    <div className="rounded-lg border bg-white p-6">
      <h1 className="mb-2 text-xl font-bold">Plan Builder</h1>
      <p role={tone === 'error' ? 'alert' : undefined} className={tone === 'error' ? 'text-red-700' : 'text-gray-600'}>{children}</p>
      <Link to="/queue" className="mt-4 inline-block text-sm text-blue-600 hover:underline">← Back to queue</Link>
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
      setStatus(`Draft ${res.data.code} saved — ${res.data.validation?.errors ?? 0} error(s), ${res.data.validation?.warnings ?? 0} warning(s).`)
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

  const trySave = () => {
    const found = structuralProblems(state, requestsById)
    setProblems(found)
    if (found.length === 0) save.mutate()
  }

  const addRequest = async (requestId) => {
    const res = await qc.fetchQuery({ queryKey: ['request', requestId], queryFn: () => api(`/requests/${requestId}`) })
    const request = res.data
    if (request.status !== 'validated') throw new Error(`${request.code} is ${request.status}; only validated requests can be planned.`)
    setRequestsById((m) => ({ ...m, [request.id]: request }))
    setState((s) => {
      const shipment = fullShipment(request)
      const next = { ...s, shipments: [...s.shipments, shipment] }
      return next.trips.length ? assignShipment(next, shipment.key, next.trips[0].key) : next
    })
  }
  const removeRequest = (requestId) => setState((s) => {
    const keys = s.shipments.filter((x) => x.requestId === requestId).map((x) => x.key)
    return {
      ...s,
      shipments: s.shipments.filter((x) => x.requestId !== requestId),
      trips: s.trips.map((t) => ({ ...t, shipmentKeys: t.shipmentKeys.filter((k) => !keys.includes(k)) })),
    }
  })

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
      <div className="mb-4 flex flex-wrap items-center gap-3">
        <Link to={plan ? `/plans/${plan.id}` : '/queue'} className="text-sm text-blue-600 hover:underline">{plan ? '← Plan page' : '← Queue'}</Link>
        <h1 className="text-xl font-bold">{plan ? `Plan ${plan.code}` : 'New distribution plan'}</h1>
        {plan && <span className="rounded bg-gray-100 px-2 py-0.5 text-xs">{plan.status.replace('_', ' ')} · v{plan.version}</span>}
        {dirty && !submitted && <span className="text-xs text-amber-700">Unsaved changes</span>}
      </div>
      <p role="status" className={status ? 'mb-3 rounded bg-gray-50 px-3 py-2 text-sm text-gray-700' : 'sr-only'}>{status}</p>

      {submitted && (
        <p className="mb-4 rounded bg-blue-50 px-3 py-2 text-sm text-blue-800">
          {plan.status === 'pending_approval'
            ? 'Submitted for approval — the Distribution Manager reviews it now. It can no longer be edited here.'
            : `This plan is ${plan.status.replace('_', ' ')}; it is shown read-only.`}
          {' '}<Link to={`/plans/${plan.id}`} className="font-medium underline">Open the plan page</Link>
        </p>
      )}

      <div className="grid gap-4 xl:grid-cols-3">
        <div className="space-y-4 xl:col-span-2">
          <ShipmentsSection
            state={state} requestsById={requestsById} tripLabels={tripLabels} validation={dirty ? null : validation} readOnly={readOnly}
            onChange={setState} onAddRequest={addRequest} onRemoveRequest={removeRequest}
            onAssign={(shipmentKey, tripKey) => setState((s) => assignShipment(s, shipmentKey, tripKey))}
          />

          <section aria-labelledby="trips-heading" className="space-y-3">
            <div className="flex items-center justify-between">
              <h2 id="trips-heading" className="font-semibold">Trips</h2>
              {!readOnly && (
                <button type="button" onClick={() => setState((s) => ({ ...s, trips: [...s.trips, emptyTrip(s.trips[0]?.tripDate)] }))}
                  className="rounded border px-2 py-1 text-sm hover:bg-gray-100">+ Add trip</button>
              )}
            </div>
            {state.trips.length === 0 && <p className="text-sm text-gray-500">No trips yet.</p>}
            {state.trips.map((trip, i) => (
              <TripCard
                key={trip.key} trip={trip} label={tripLabels[trip.key]} state={state} requestsById={requestsById}
                vehicles={vehicles} crew={crew} validation={dirty ? null : validation} readOnly={readOnly}
                onChange={(next) => setState((s) => ({ ...s, trips: s.trips.map((t, j) => (j === i ? next : t)) }))}
                onRemove={() => setState((s) => ({ ...s, trips: s.trips.filter((_, j) => j !== i) }))}
              />
            ))}
          </section>

          <label className="block rounded-lg border bg-white p-4 text-sm">
            <span className="mb-1 block text-xs text-gray-500">Notes</span>
            <textarea value={state.notes} disabled={readOnly} maxLength={2000} rows={2}
              onChange={(e) => setState((s) => ({ ...s, notes: e.target.value }))} className="w-full rounded border px-2 py-1 disabled:bg-gray-50" />
          </label>
        </div>

        <aside className="space-y-4 xl:sticky xl:top-4 xl:self-start">
          <ConstraintPanel validation={validation} dirty={dirty} saved={Boolean(plan)} checking={recheck.isPending}
            onRecheck={() => recheck.mutate()} previews={previews} />

          {!submitted && (
            <section aria-label="Save and submit" className="space-y-3 rounded-lg border bg-white p-4 text-sm">
              {problems.length > 0 && (
                <ul role="alert" className="list-disc space-y-0.5 pl-5 text-red-700">{problems.map((p) => <li key={p}>{p}</li>)}</ul>
              )}
              {saveMessages.length > 0 && (
                <div role="alert" className="text-red-700">
                  {saveError.status === 409
                    ? <>The plan was changed elsewhere. <button type="button" onClick={onReload} className="underline">Reload the latest version</button> (your unsaved edits are dropped).</>
                    : <ul className="list-disc pl-5">{saveMessages.map((m, i) => <li key={i}>{m}</li>)}</ul>}
                </div>
              )}
              <button type="button" onClick={trySave} disabled={save.isPending || (!dirty && Boolean(plan))}
                className="w-full rounded border border-blue-600 px-3 py-1.5 text-blue-700 hover:bg-blue-50 disabled:opacity-50">
                {save.isPending ? 'Saving…' : 'Save draft'}
              </button>

              {warnings > 0 && errors === 0 && !dirty && (
                <label className="flex items-start gap-2 text-amber-800">
                  <input type="checkbox" checked={acknowledged} onChange={(e) => setAcknowledged(e.target.checked)} className="mt-0.5" />
                  I have reviewed the {warnings} warning(s) and submit anyway.
                </label>
              )}
              <button type="button" onClick={() => submit.mutate()} disabled={!canSubmit || submit.isPending}
                className="w-full rounded bg-blue-600 px-3 py-1.5 text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-gray-300">
                {submit.isPending ? 'Submitting…' : 'Submit for approval'}
              </button>
              <p className="text-xs text-gray-500">
                {!plan && 'Save the draft first.'}
                {plan && dirty && 'Save your changes before submitting.'}
                {plan && !dirty && errors > 0 && 'Fix the constraint errors to submit (D-02).'}
              </p>
              {submit.error && <p role="alert" className="text-red-700">{submit.error.message}</p>}
            </section>
          )}
        </aside>
      </div>
    </div>
  )
}
