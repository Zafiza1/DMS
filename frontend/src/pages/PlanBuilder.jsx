import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { getScheduleBoard } from '../api/fleet'
import { fetchCostRates, fetchRouteMatrix, moveCylinders } from '../api/plans'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import ConstraintPanel from '../components/plan/ConstraintPanel'
import CostAnalytics from '../components/plan/CostAnalytics'
import FleetPanel from '../components/plan/FleetPanel'
import LoadBoard from '../components/plan/LoadBoard'
import OrderPool from '../components/plan/OrderPool'
import PlanSteps from '../components/plan/PlanSteps'
import PlanSummary from '../components/plan/PlanSummary'
import RouteAnalytics from '../components/plan/RouteAnalytics'
import { canTake, tripForVehicle, vehicleDay } from '../components/plan/fleetModel'
import { applyOrder, mergeStops, routePoints, tripEstimate } from '../components/plan/routeModel'
import { releaseTimes, withSchedule } from '../components/plan/scheduleModel'
import { fmtNum, unitWord } from '../components/plan/cylinderModel'
import { Alert, Badge, EmptyState, Loading, PageHeader, StatusBadge } from '../components/ui'
import { planStatus, requestStatus } from '../labels'
import ShipmentsSection from '../components/plan/ShipmentsSection'
import TripCard from '../components/plan/TripCard'
import {
  assignShipment, emptyTrip, generateStops, initialState, loadOntoTrip, planToState, readableErrors, structuralProblems, toDocument, todayLocal, tripLoad, unloadShipment, unloadedLines,
} from '../components/plan/planModel'
import { formatQty } from '../format'
import { tr } from '../i18n'

const networkOnly = (count, error) => !error?.status && count < 2
const BUILDERS = ['plan:build'] // permission code (APR-0018)
const NO_RATES = { regions: [], fuels: [] }

/**
 * SCR-03 Distribution Plan Builder, two screens over one draft: the planning canvas (requests on the left, fleet with
 * route and cost analytics on the right) and the trip details with save and submit (`?step=canvas|trips`; a new plan
 * opens on the canvas, a saved one on its trips) (T-032; FR-011..016; APR-0005 D-01/D-02/D-03).
 * `/plans/new?requests=id,id` starts from requests chosen in the queue; `/plans/:id/edit` opens a
 * saved plan (editable while draft, read-only once submitted). Loads the requests, usable vehicles
 * and active crew, then hands a fully loaded snapshot to the editor.
 */
export default function PlanBuilder() {
  const { id } = useParams()
  const [params] = useSearchParams()
  const { can } = useAuth()
  const allowed = can(...BUILDERS)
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

  // Loading points; a failed lookup leaves the list empty instead of blocking the plan.
  const warehousesQuery = useQuery({
    queryKey: ['locations', 'warehouses'],
    queryFn: () => api('/locations?type=warehouse&active=1&limit=100'),
    enabled: allowed,
    retry: networkOnly,
  })

  if (!allowed) {
    return <Notice>{tr('Hanya perencana dan Manager Distribusi yang menyusun rencana.', 'Only planners and the Distribution Manager build plans.')}</Notice>
  }
  const failed = planQuery.error || requestQueries.find((q) => q.error)?.error || vehiclesQuery.error || crewQuery.error
  if (failed) {
    return <Notice tone="error">{failed.status === 404 ? tr('Rencana atau request tidak ditemukan.', 'Plan or request not found.') : failed.message}</Notice>
  }
  const loading = (id && !plan) || requestQueries.some((q) => !q.data) || !vehiclesQuery.data || !crewQuery.data
  if (loading) return <Loading label={tr('Memuat request, kendaraan, dan kru…', 'Loading requests, vehicles and crew…')} />

  const requests = requestQueries.map((q) => q.data.data)
  if (!id) {
    const notPlannable = requests.filter((r) => r.status !== 'validated')
    if (notPlannable.length) {
      return <Notice tone="error">{notPlannable.map((r) => tr(`${r.code} berstatus “${requestStatus(r.status).label}”`, `${r.code} is “${requestStatus(r.status).label}”`)).join('; ')} — {tr('hanya request yang siap direncanakan yang dapat direncanakan.', 'only requests that are ready to plan can be planned.')}</Notice>
    }
  }

  return (
    <Builder
      key={`${id || 'new'}-${reloads}`}
      initialPlan={plan || null}
      requests={requests}
      vehicles={withPlanVehicles(vehiclesQuery.data.data, plan)}
      crew={withPlanCrew(crewQuery.data.data, plan)}
      warehouses={withPlanWarehouses(warehousesQuery.data?.data || [], plan)}
      notice={reloadNotice}
      onReload={async (message = null) => { await planQuery.refetch(); setReloadNotice(message); setReloads((n) => n + 1) }}
    />
  )
}

/** Vehicles already on the plan stay selectable even when no longer usable (the check flags them). */
function withPlanVehicles(vehicles, plan) {
  const extra = (plan?.trips || []).map((t) => t.vehicle).filter((v) => v && !vehicles.some((x) => x.id === v.id))
    .map((v) => ({ id: v.id, plateNo: v.plateNo, type: v.type, capacityWeightKg: null, eligibleCargo: [], status: tr('tidak dapat dipakai', 'not usable') }))
  return [...vehicles, ...extra]
}

function withPlanCrew(crew, plan) {
  const extra = (plan?.trips || []).flatMap((t) => t.crew || []).filter((c) => !crew.some((x) => x.id === c.crewMemberId))
    .map((c) => ({ id: c.crewMemberId, name: tr(`${c.name} (nonaktif)`, `${c.name} (inactive)`), role: c.role }))
  return [...crew, ...extra.filter((c, i, all) => all.findIndex((x) => x.id === c.id) === i)]
}

/** The saved plan's warehouses stay selectable, also when deactivated since. */
function withPlanWarehouses(warehouses, plan) {
  const extra = (plan?.trips || []).map((t) => t.loadingLocation).filter((w) => w && !warehouses.some((x) => x.id === w.id))
  return [...warehouses, ...extra.filter((w, i, all) => all.findIndex((x) => x.id === w.id) === i)]
}

function Notice({ children, tone = 'info' }) {
  return (
    <div>
      <PageHeader back={{ to: '/requests?tab=ready', label: tr('Semua request', 'All requests') }} title={tr('Penyusun rencana', 'Plan builder')} />
      <Alert tone={tone === 'error' ? 'error' : 'info'}>{children}</Alert>
    </div>
  )
}

function Builder({ initialPlan, requests, vehicles, crew, warehouses, notice, onReload }) {
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [params, setParams] = useSearchParams()
  const step = ['canvas', 'trips'].includes(params.get('step')) ? params.get('step') : initialPlan ? 'trips' : 'canvas'
  const goTo = (next) => {
    setParams((prev) => { const p = new URLSearchParams(prev); p.set('step', next); return p })
    window.scrollTo?.({ top: 0 })
  }
  const [plan, setPlan] = useState(initialPlan)
  // What the planner entered. `state` below adds the trip times that follow the route.
  const [entered, setState] = useState(() => (initialPlan ? planToState(initialPlan) : initialState(requests)))
  const [requestsById, setRequestsById] = useState(() => Object.fromEntries(requests.map((r) => [r.id, r])))
  const [validation, setValidation] = useState(initialPlan?.validation || null)
  const [savedDoc, setSavedDoc] = useState(() => (initialPlan ? JSON.stringify(toDocument(planToState(initialPlan))) : null))
  const [problems, setProblems] = useState([])
  const [acknowledged, setAcknowledged] = useState(false)
  const [status, setStatus] = useState(notice)
  const [dragging, setDragging] = useState(null)
  const { can } = useAuth()
  const [day, setDay] = useState(() => entered.trips[0]?.tripDate || todayLocal())
  const schedule = useQuery({
    queryKey: ['schedule-board', day, 'canvas'],
    queryFn: () => getScheduleBoard({ from: day, to: day, view: 'day', resource: 'vehicle' }),
    retry: networkOnly,
  })
  const ratesQuery = useQuery({ queryKey: ['cost-rates'], queryFn: fetchCostRates, retry: networkOnly })
  const rates = ratesQuery.data?.data || NO_RATES
  // A drop may first have to fetch the request; the load then applies to the state of that moment, not of the drop.
  const latest = useRef(entered)
  useEffect(() => { latest.current = entered }, [entered])

  const estimateOf = (trip, matrix) => tripEstimate({ trip, requestsById, vehicle: vehicles.find((v) => v.id === trip.vehicleId), warehouses, rates, matrix })
  const loadedTrips = entered.trips.filter((t) => t.shipmentKeys.length > 0)
  const drafts = loadedTrips.map((trip) => ({ trip, estimate: estimateOf(trip) }))
  // One query per distinct route: trips that share a route share its answer.
  const routes = new Map()
  const routeKeys = drafts.map(({ estimate }) => {
    const points = estimate.km === null ? [] : routePoints(estimate)
    if (points.length < 2 || points.length > 25) return null
    const key = JSON.stringify(points)
    routes.set(key, points)
    return key
  })
  const matrices = useQueries({
    queries: [...routes.values()].map((points) => ({
      queryKey: ['route-matrix', points],
      queryFn: async () => ({ ...(await fetchRouteMatrix(points)).data, points }),
      staleTime: Infinity,
      retry: false, // the built-in estimate stands in at once
    })),
  })
  const matrixByRoute = new Map([...routes.keys()].map((key, i) => [key, matrices[i]?.data]))
  const estimates = drafts.map(({ trip, estimate }, i) => {
    const matrix = matrixByRoute.get(routeKeys[i])
    return { trip, estimate: matrix?.km ? estimateOf(trip, matrix) : estimate }
  })
  const estimateByKey = new Map(estimates.map((x) => [x.trip.key, x.estimate]))
  const state = { ...entered, trips: entered.trips.map((t) => withSchedule(t, estimateByKey.get(t.key))) }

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
      setStatus(tr(`Draf ${res.data.code} tersimpan — ${res.data.validation?.errors ?? 0} error, ${res.data.validation?.warnings ?? 0} peringatan.`, `Draft ${res.data.code} saved — ${res.data.validation?.errors ?? 0} error(s), ${res.data.validation?.warnings ?? 0} warning(s).`)
        + (dropped.length ? tr(` Tidak masuk rencana karena tidak ada yang dimuat: ${dropped.join(', ')}.`, ` Not in the plan because nothing was loaded: ${dropped.join(', ')}.`) : ''))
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
        onReload(tr(`Tidak diajukan: ${e.message} Versi tersimpan terakhir ditampilkan di bawah — periksa lalu ajukan lagi.`, `Not submitted: ${e.message} The latest saved version is shown below — review it and submit again.`))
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
      const target = trip?.vehicle?.plateNo ? `${info.tripKey} (${trip.vehicle.plateNo})` : info.tripKey
      setStatus(tr(`${info.n} ${word} ${info.order.code} dipindahkan ke ${target}. Sisa ${fmtNum(left)} ${word}.`, `${info.n} ${word} ${info.order.code} moved to ${target}. ${fmtNum(left)} ${word} left.`))
    } catch (e) {
      if (e.status === 409) onReload(tr('Rencana diubah di tempat lain; versi terbaru ditampilkan. Ulangi pemindahan.', 'The plan was changed elsewhere; the latest version is shown. Repeat the move.'))
      throw e
    }
  }

  const trySave = () => {
    const found = structuralProblems(state, requestsById)
    setProblems(found)
    if (found.length === 0) save.mutate()
  }

  const fetchPlannable = async (requestId) => {
    const res = await qc.fetchQuery({ queryKey: ['request', requestId], queryFn: () => api(`/requests/${requestId}`) })
    const request = res.data
    if (request.status !== 'validated') throw new Error(tr(`${request.code} berstatus “${requestStatus(request.status).label}”; hanya request yang siap direncanakan yang dapat ditambahkan.`, `${request.code} is “${requestStatus(request.status).label}”; only requests that are ready to plan can be added.`))
    setRequestsById((m) => ({ ...m, [request.id]: request }))
    return request
  }
  const addRequest = async (requestId) => {
    const request = await fetchPlannable(requestId)
    setState((s) => ({ ...s, requestIds: [...(s.requestIds || []).filter((x) => x !== request.id), request.id] }))
    setStatus(tr(`${request.code} ditambahkan — seret ke armada untuk memuatnya.`, `${request.code} added — drag it onto a vehicle to load it.`))
  }
  const removeRequest = (requestId) => {
    setStatus(tr(`${requestsById[requestId]?.code || 'Request'} dihapus dari rencana.`, `${requestsById[requestId]?.code || 'Request'} removed from the plan.`))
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
  const withAutoStops = (before, after, known = requestsById) => ({
    ...after,
    trips: after.trips.map((t) => {
      const old = before.trips.find((x) => x.key === t.key)
      if (!old || old.shipmentKeys.join() === t.shipmentKeys.join()) return t
      const shape = (stops) => JSON.stringify(stops.map((x) => [x.role, x.label, x.requestLocationId, x.plannedArrivalAt || '']))
      const untouched = old.stops.length === 0 || shape(old.stops) === shape(generateStops(old, before.shipments, known))
      if (!untouched) {
        const merged = mergeStops(old.stops, generateStops(old, before.shipments, known), generateStops(t, after.shipments, known))
        return merged ? releaseTimes({ ...t, stops: t.shipmentKeys.length ? merged : [] }) : t
      }
      return releaseTimes({ ...t, stops: t.shipmentKeys.length ? generateStops(t, after.shipments, known) : [] })
    }),
  })

  /** Drag-and-drop (or "Load onto…"): load as much of the request as the trip's vehicle still takes. */
  const loadRequest = (requestId, tripKey, base = latest.current, known = requestsById, name = tripLabels[tripKey]) => {
    setDragging(null)
    const request = known[requestId]
    const label = name || tr('trip ini', 'the trip')
    const result = loadOntoTrip(base, requestId, tripKey, known, vehicles)
    const fmt = formatQty
    const unit = (item, n) => (item.uom || 'unit') + ((item.uom || 'unit') === 'unit' && n !== 1 ? tr('', 's') : '')
    // Per line, so different units are never added together: "50 of 100 tabung + 10 of 40 drum".
    const said = (pick) => result.lines.filter((l) => pick(l) > 0).map((l) => `${fmt(pick(l))} ${unit(l.item, pick(l))}`).join(' + ')
    const loadedText = result.lines.filter((l) => l.loaded > 0)
      .map((l) => (l.loaded < l.before ? `${fmt(l.loaded)} ${tr('dari', 'of')} ${fmt(l.before)} ${unit(l.item, l.before)}` : `${fmt(l.loaded)} ${unit(l.item, l.loaded)}`)).join(' + ')
    if (result.loaded === 0) {
      const room = result.room && [Number.isFinite(result.room.kg) && `${fmt(Math.max(0, result.room.kg))} kg`, Number.isFinite(result.room.m3) && `${fmt(Math.max(0, result.room.m3))} m³`].filter(Boolean).join(' · ')
      setStatus(result.waiting === 0 && !result.full
        ? tr(`${request?.code} sudah dimuat penuh.`, `${request?.code} is already fully loaded.`)
        : room && result.room.kg > 0 && result.room.m3 > 0
          ? tr(`Tidak ada satu unit pun ${request?.code} yang muat di ${label} (sisa: ${room}). Lepas di trip lain atau pilih kendaraan lebih besar.`, `Not even one unit of ${request?.code} fits on ${label} (free: ${room}). Drop it on another trip or choose a bigger vehicle.`)
          : tr(`${label} penuh — tidak ada ${request?.code} yang muat. Lepas di trip lain atau pilih kendaraan lebih besar.`, `${label} is full — nothing of ${request?.code} fits. Drop it on another trip or choose a bigger vehicle.`))
      return
    }
    setState(withAutoStops(base, result.state, known))
    const kg = result.load.weightUnknown ? '' : ` (≈ ${fmt(result.load.kg)} kg)`
    if (result.noVehicle) {
      setStatus(tr(`Semua ${loadedText} dari ${request.code} dimuat ke ${label}${kg}. Pilih kendaraan untuk trip ini agar muatan dapat dicek.`, `Loaded all ${loadedText} of ${request.code} onto ${label}${kg}. Choose a vehicle for this trip to check the load.`))
    } else if (result.waiting > 0) {
      const waiting = said((l) => Math.round((l.before - l.loaded) * 1000) / 1000)
      setStatus(tr(`${loadedText} dari ${request.code} dimuat ke ${label}${kg} — kendaraan kini penuh. Masih menunggu: ${waiting} — lepas di trip lain.`, `Loaded ${loadedText} of ${request.code} onto ${label}${kg} — the vehicle is now full. Still waiting: ${waiting} — drop it on another trip.`))
    } else {
      setStatus(tr(`${loadedText} dari ${request.code} dimuat ke ${label}${kg}.`, `Loaded ${loadedText} of ${request.code} onto ${label}${kg}.`))
    }
  }
  /** The request as loaded in this plan, fetched first when it was dragged straight from the list. */
  const withRequest = async (requestId, then) => {
    try {
      const request = requestsById[requestId] || await fetchPlannable(requestId)
      then({ ...requestsById, [requestId]: request })
    } catch (e) {
      setDragging(null)
      setStatus(e.message)
    }
  }
  const dropOnTrip = (requestId, tripKey) => withRequest(requestId, (known) => loadRequest(requestId, tripKey, latest.current, known))
  /** Drop on a vehicle: use its trip of that day, or an untouched trip, or start a new one. */
  const dropOnVehicle = (requestId, vehicleId) => withRequest(requestId, (known) => {
    const now = latest.current
    const plate = vehicles.find((v) => v.id === vehicleId)?.plateNo
    const found = tripForVehicle(now, vehicleId, day)
    const trip = found ? { ...found, vehicleId, tripDate: day, ...(found.depart && found.depart.slice(0, 10) !== day ? { depart: '', arrive: '', ret: '', loadingAt: '', fixed: [] } : {}) } : { ...emptyTrip(day), vehicleId }
    const base = { ...now, trips: found ? now.trips.map((t) => (t.key === found.key ? trip : t)) : [...now.trips, trip] }
    loadRequest(requestId, trip.key, base, known, found ? `${tripLabels[trip.key]} · ${plate}` : plate)
  })
  const applyRoute = (tripKey, order) => {
    setState((s) => ({ ...s, trips: s.trips.map((t) => (t.key === tripKey ? releaseTimes({ ...t, stops: applyOrder(t.stops, order) }) : t)) }))
    setStatus(tr(`Rute paling efisien dipakai untuk ${tripLabels[tripKey]}.`, `The most efficient route is used for ${tripLabels[tripKey]}.`))
  }
  const setDocuments = (tripKey, loadingDocuments) => {
    const next = { ...plan, trips: plan.trips.map((t) => (t.key === tripKey ? { ...t, loadingDocuments } : t)) }
    setPlan(next)
    qc.setQueryData(['plan', plan.id], { data: next })
  }

  const unload = (shipmentKey) => {
    const code = requestsById[state.shipments.find((x) => x.key === shipmentKey)?.requestId]?.code
    setState(withAutoStops(entered, unloadShipment(entered, shipmentKey)))
    setStatus(tr(`${code || 'Shipment'} diturunkan dari trip — menunggu dimuat lagi.`, `${code || 'Shipment'} taken off the trip — it is waiting to be loaded again.`))
  }

  const tripLabels = Object.fromEntries(state.trips.map((t, i) => [t.key, t.key.startsWith('new-') ? tr(`Trip ${i + 1} (baru)`, `Trip ${i + 1} (new)`) : t.key]))
  const previews = state.trips.map((t) => {
    const load = tripLoad(t, state.shipments, requestsById)
    const v = vehicles.find((x) => x.id === t.vehicleId)
    return { key: t.key, label: tripLabels[t.key], ...load, capacityKg: v?.capacityWeightKg ? Number(v.capacityWeightKg) : null }
  })

  const analytics = estimates.map((x) => {
    const plate = vehicles.find((v) => v.id === x.trip.vehicleId)?.plateNo
    return { ...x, label: plate ? `${tripLabels[x.trip.key]} · ${plate}` : tripLabels[x.trip.key] }
  })
  const saved = (tripKey) => plan?.trips.find((t) => t.key === tripKey)
  const rows = schedule.data?.data?.rows
  const freeVehicles = vehicles.filter((v) => canTake(vehicleDay(rows?.find((r) => r.resourceId === v.id), day, plan?.id).kind))

  const waitingCount = (state.requestIds || []).filter((rid) => requestsById[rid] && unloadedLines(state, requestsById[rid]).some((l) => l.qty > 0)).length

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
        back={plan ? { to: `/plans/${plan.id}`, label: tr(`Rencana ${plan.code}`, `Plan ${plan.code}`) } : { to: '/plans', label: tr('Daftar rencana', 'Plan list') }}
        title={plan ? <>{tr('Penyusun rencana ·', 'Plan builder ·')} <span className="font-mono">{plan.code}</span></> : step === 'trips' ? tr('Detail trip', 'Trip details') : tr('Rencana distribusi', 'Distribution planning')}
        meta={<>
          {plan && <StatusBadge kind="plan" status={plan.status} />}
          {dirty && !submitted && (plan || state.trips.length > 0) && <Badge tone="amber" dot>{tr('Ada perubahan belum disimpan', 'Unsaved changes')}</Badge>}
        </>}
        actions={!submitted && analytics.length > 0 && step === 'canvas' && <button type="button" onClick={() => goTo('trips')} className="btn btn-primary">{tr('Lanjut ke detail trip', 'Continue to trip details')}<Icon name="arrowRight" className="size-4" /></button>}
        description={step === 'canvas'
          ? tr('Tempat menyusun rencana baru: seret request ke armada, lengkapi detail trip, lalu ajukan. Rencana yang sudah disimpan ada di Daftar rencana.', 'Where a new plan is built: drag requests onto vehicles, complete the trips, then submit. Saved plans are in the plan list.')
          : tr('Isi dari atas ke bawah: kru, gudang loading, lalu periksa jam yang terisi otomatis. Simpan, kemudian ajukan.', 'Work from top to bottom: crew, loading warehouse, then check the times filled in for you. Save, then submit.')}
      />
      <PlanSteps step={step} onStep={goTo} trips={analytics.length} errors={dirty ? 0 : errors} />
      <p role="status" className={status ? 'mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900' : 'sr-only'}>{status}</p>

      {submitted && (
        <Alert tone="info" className="mb-5" title={plan.status === 'pending_approval' ? tr('Diajukan untuk persetujuan', 'Submitted for approval') : tr(`Rencana ini ${planStatus(plan.status).label.toLowerCase()}`, `This plan is ${planStatus(plan.status).label.toLowerCase()}`)}>
          {plan.status === 'pending_approval'
            ? tr('Manager Distribusi sedang meninjaunya; rencana tidak dapat diubah di sini lagi.', 'A Distribution Manager reviews it now; it can no longer be edited here.')
            : tr('Rencana ditampilkan hanya-baca.', 'It is shown read-only.')}
          {' '}<Link to={`/plans/${plan.id}`}>{tr('Buka halaman rencana', 'Open the plan page')}</Link>
        </Alert>
      )}

      {/* Both screens stay mounted, so filters, open rows and a running upload survive switching. */}
      <div hidden={step !== 'canvas'}>
      <PlanSummary waiting={waitingCount} items={analytics} />

      <div className="mb-8 grid items-start gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]" data-testid="planning-canvas">
        <div className="min-w-0 space-y-6">
          {(state.requestIds || []).length > 0 && (
            <LoadBoard
              state={state} requestsById={requestsById} tripLabels={tripLabels} readOnly={readOnly}
              vehicleOptions={freeVehicles} onLoadVehicle={dropOnVehicle}
              onLoad={dropOnTrip} onAddRequest={addRequest} onRemoveRequest={removeRequest} onDragChange={setDragging}
            />
          )}
          {!submitted && (
            <OrderPool
              trips={state.trips.filter((t) => !t.key.startsWith('new-')).map((t) => ({ key: t.key, label: tripLabels[t.key] }))}
              canMove={Boolean(plan) && !dirty && !readOnly}
              blockedReason={!plan ? tr('Simpan draf dulu; pemindahan tabung berlaku pada rencana yang sudah disimpan.', 'Save the draft first; cylinder moves apply to a saved plan.') : dirty ? tr('Simpan perubahan dulu sebelum memindahkan tabung.', 'Save your changes before moving cylinders.') : null}
              onMove={moveUnits} placed={state.requestIds || []} onDragChange={readOnly ? undefined : setDragging}
              onAdd={readOnly ? undefined : (rid) => addRequest(rid).catch((e) => setStatus(e.message))}
            />
          )}
        </div>
        <div className="min-w-0 space-y-6">
          <FleetPanel
            vehicles={vehicles} state={state} requestsById={requestsById} tripLabels={tripLabels} day={day} onDay={setDay}
            rows={rows} scheduleError={schedule.error} planId={plan?.id} readOnly={readOnly} dragging={Boolean(dragging)} onDropRequest={dropOnVehicle}
          />
          <RouteAnalytics items={analytics} readOnly={readOnly} onApply={applyRoute} />
        </div>
        <div className="min-w-0 lg:col-span-2">
          <CostAnalytics items={analytics} rates={rates} ratesError={ratesQuery.error} canManage={can('trip_costs:manage') && ratesQuery.isSuccess}
            regionNames={[...new Set(analytics.flatMap((x) => x.estimate.regions.map((r) => r.region)).filter(Boolean))]} />
        </div>
      </div>
      </div>

      <div hidden={step !== 'trips'}>
      <div className="grid gap-6 xl:grid-cols-3">
        <div className="min-w-0 space-y-6 xl:col-span-2">
          <section aria-labelledby="trips-heading" className="space-y-4">
            <div className="flex flex-wrap items-end justify-between gap-2">
              <div>
                <h2 id="trips-heading" className="text-base font-semibold text-slate-900">{tr('Trip dalam rencana', 'Trips in this plan')}</h2>
                <p className="text-sm text-slate-500">{tr('Satu trip adalah satu kendaraan yang berangkat.', 'One trip is one vehicle going out.')}</p>
              </div>
              {!readOnly && (
                <button type="button" onClick={() => setState((s) => ({ ...s, trips: [...s.trips, emptyTrip(s.trips[0]?.tripDate)] }))}
                  className="btn btn-secondary btn-sm"><Icon name="plus" className="size-3.5" />{tr('Tambah trip', 'Add trip')}</button>
              )}
            </div>
            {state.trips.length === 0 && <div className="card"><EmptyState icon="truck" title={tr('Belum ada trip', 'No trips yet')}>{tr('Tambah trip, lalu tetapkan shipment ke trip tersebut.', 'Add a trip, then assign shipments to it.')}</EmptyState></div>}
            {state.trips.map((trip, i) => (
              <TripCard
                key={trip.key} trip={trip} label={tripLabels[trip.key]} state={state} requestsById={requestsById}
                vehicles={vehicles} crew={crew} warehouses={warehouses} validation={dirty ? null : validation} readOnly={readOnly} estimate={estimateByKey.get(trip.key)}
                onChange={(next) => {
                  if (next.tripDate && next.tripDate !== trip.tripDate) setDay(next.tripDate) // the fleet panel shows the day being planned
                  setState((s) => ({ ...s, trips: s.trips.map((t, j) => (j === i ? next : t)) }))
                }}
                onRemove={() => {
                  setStatus(tr(`${tripLabels[trip.key]} dihapus; barangnya menunggu dimuat lagi.`, `${tripLabels[trip.key]} removed; its goods are waiting to be loaded again.`))
                  setState((s) => {
                  // Goods on a removed trip go back to waiting instead of becoming shipments on no trip.
                  const keys = s.trips[i].shipmentKeys
                  return { ...s, shipments: s.shipments.filter((x) => !keys.includes(x.key)), trips: s.trips.filter((_, j) => j !== i) }
                  })
                }}
                onUnload={unload}
                planId={saved(trip.key) ? plan.id : null} documents={saved(trip.key)?.loadingDocuments} onDocuments={(docs) => setDocuments(trip.key, docs)}
              />
            ))}
          </section>

          <details className="group">
            <summary className="mb-3 inline-flex items-center gap-1 text-sm font-medium text-slate-600 select-none hover:text-slate-900">
              <Icon name="chevronRight" className="size-4 transition-transform group-open:rotate-90" />{tr('Atur jumlah muatan secara manual', 'Adjust loaded quantities manually')}
            </summary>
            <ShipmentsSection
              state={state} requestsById={requestsById} tripLabels={tripLabels} validation={dirty ? null : validation} readOnly={readOnly}
              onChange={setState} onRemoveRequest={removeRequest}
              onAssign={(shipmentKey, tripKey) => setState((s) => assignShipment(s, shipmentKey, tripKey))}
            />
          </details>

          <label className="card block p-5 text-sm">
            <span className="field-label">{tr('Catatan untuk penyetuju dan tim', 'Notes for the approver and the team')}</span>
            <textarea value={state.notes} disabled={readOnly} maxLength={2000} rows={2} placeholder={tr('Hal yang perlu diketahui manager atau sopir', 'Anything the manager or the drivers should know')}
              onChange={(e) => setState((s) => ({ ...s, notes: e.target.value }))} className="input" />
          </label>
        </div>

        <aside className="min-w-0 space-y-4 xl:sticky xl:top-6 xl:self-start">
          {!submitted && (
            <section aria-label={tr('Simpan dan ajukan', 'Save and submit')} className="card space-y-3 p-5 text-sm">
              {problems.length > 0 && (
                <Alert tone="error" title={tr('Perbaiki ini sebelum menyimpan', 'Fix these before saving')}><ul className="list-disc space-y-0.5 pl-4">{problems.map((p) => <li key={p}>{p}</li>)}</ul></Alert>
              )}
              {saveMessages.length > 0 && (
                <Alert tone="error">
                  {saveError.status === 409
                    ? <>{tr('Rencana diubah di tempat lain.', 'The plan was changed elsewhere.')} <button type="button" onClick={() => onReload()} className="font-medium underline">{tr('Muat ulang versi terbaru', 'Reload the latest version')}</button> {tr('(perubahan Anda yang belum disimpan akan hilang).', '(your unsaved edits are dropped).')}</>
                    : <ul className="list-disc pl-4">{saveMessages.map((m, i) => <li key={i}>{m}</li>)}</ul>}
                </Alert>
              )}
              <button type="button" onClick={trySave} disabled={save.isPending || (!dirty && Boolean(plan))} className={`btn w-full ${dirty ? 'btn-primary' : 'btn-secondary'}`}>
                <Icon name="save" />{save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Simpan draf', 'Save draft')}
              </button>

              {warnings > 0 && errors === 0 && !dirty && (
                <label className="flex items-start gap-2 rounded-lg bg-amber-50 p-3 text-amber-900">
                  <input type="checkbox" checked={acknowledged} onChange={(e) => setAcknowledged(e.target.checked)} className="mt-0.5" />
                  {tr(`Saya sudah meninjau ${warnings} peringatan dan tetap mengajukan.`, `I have reviewed the ${warnings} warning(s) and submit anyway.`)}
                </label>
              )}
              <button type="button" onClick={() => submit.mutate()} disabled={!canSubmit || submit.isPending} className={`btn w-full ${dirty ? 'btn-secondary' : 'btn-primary'}`}>
                <Icon name="send" />{submit.isPending ? tr('Mengajukan…', 'Submitting…') : tr('Ajukan untuk persetujuan', 'Submit for approval')}
              </button>
              <p className="text-xs text-slate-500">
                {!plan && tr('Simpan draf dulu — menyimpan menjalankan pengecekan rencana.', 'Save the draft first — saving runs the plan check.')}
                {plan && dirty && tr('Simpan perubahan Anda sebelum mengajukan.', 'Save your changes before submitting.')}
                {plan && !dirty && errors > 0 && tr('Perbaiki error pada pengecekan rencana untuk mengajukan.', 'Fix the errors in the plan check to submit.')}
                {plan && !dirty && errors === 0 && warnings > 0 && !acknowledged && tr('Centang kotak untuk mengonfirmasi Anda sudah meninjau peringatan.', 'Tick the box to confirm you reviewed the warnings.')}
                {canSubmit && tr('Siap diajukan.', 'Ready to submit.')}
              </p>
              {submit.error && <Alert tone="error">{submit.error.message}</Alert>}
            </section>
          )}

          <ConstraintPanel validation={validation} dirty={dirty} saved={Boolean(plan)} checking={recheck.isPending}
            onRecheck={() => recheck.mutate()} previews={previews} />
        </aside>
      </div>
      </div>
    </div>
  )
}
