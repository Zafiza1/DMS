import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../../api/client'
import { assignShipment, lineBalance, newKey, plannableItems, tripOf, violationsFor } from './planModel'
import { CARGO_CLASSES } from '../../constants'
import Icon from '../Icon'
import { PriorityBadge } from '../ui'
import { ViolationList } from './ConstraintPanel'

const CARGO_LABELS = Object.fromEntries(CARGO_CLASSES)

/**
 * SCR-03 "Selected requests" and "Load split" (FR-012/016): one card per request with its lines,
 * how much of each line the plan carries, and its shipments. Split adds a shipment; each shipment is
 * put on a trip with a dropdown (D-03 list/select assignment, no drag-drop).
 */
export default function ShipmentsSection({ state, requestsById, tripLabels, validation, readOnly, onChange, onAddRequest, onRemoveRequest, onAssign }) {
  const requestIds = [...new Set(state.shipments.map((s) => s.requestId))]

  const setQty = (key, itemId, value) => onChange({
    ...state,
    shipments: state.shipments.map((s) => (s.key === key ? { ...s, qty: { ...s.qty, [itemId]: value } } : s)),
  })
  const split = (request) => {
    // The new shipment takes whatever is still open per line (nothing if all is planned).
    const open = Object.fromEntries(lineBalance(request, state.shipments).map((b) => [b.item.id, b.open > 0 ? String(b.open) : '']))
    const key = newKey('s')
    const next = { ...state, shipments: [...state.shipments, { key, requestId: request.id, qty: open }] }
    // Start on the same trip as the request's first shipment; the planner moves it if it rides elsewhere.
    const sourceTrip = tripOf(state, state.shipments.find((s) => s.requestId === request.id)?.key)
    onChange(sourceTrip ? assignShipment(next, key, sourceTrip) : next)
  }
  const removeShipment = (key) => onChange({
    ...state,
    shipments: state.shipments.filter((s) => s.key !== key),
    trips: state.trips.map((t) => ({ ...t, shipmentKeys: t.shipmentKeys.filter((k) => k !== key) })),
  })

  return (
    <section aria-labelledby="requests-heading" className="card p-5">
      <div className="mb-4 flex flex-wrap items-start justify-between gap-2">
        <div>
          <h2 id="requests-heading" className="text-base font-semibold text-slate-900">Requests &amp; load split</h2>
          <p className="text-sm text-slate-500">Each row is a shipment. Choose the trip it rides on; split a request to send part of it on another trip.</p>
        </div>
        {!readOnly && <RequestPicker exclude={requestIds} onPick={onAddRequest} />}
      </div>
      {requestIds.length === 0 && <p className="rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">No requests yet — add validated requests to plan.</p>}

      <div className="space-y-4">
        {requestIds.map((requestId) => {
          const request = requestsById[requestId]
          if (!request) return null
          const shipments = state.shipments.filter((s) => s.requestId === requestId)
          const balance = lineBalance(request, state.shipments)
          const items = plannableItems(request)

          return (
            <article key={requestId} aria-label={`Request ${request.code}`} className="overflow-hidden rounded-lg border border-slate-200">
              <header className="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
                <span className="font-mono font-semibold">{request.code}</span>
                <span className="text-slate-600">{request.type?.name || request.type?.code} · {request.department}</span>
                <PriorityBadge priority={request.priority} emergency={request.isEmergency} />
                {request.neededBy && <span className="text-xs text-slate-500">needed by {new Date(request.neededBy).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' })}</span>}
                {!readOnly && (
                  <span className="ml-auto flex gap-2">
                    <button type="button" onClick={() => split(request)} className="btn btn-secondary btn-sm" title="Add another shipment for this request, e.g. to send part of it on another trip"><Icon name="split" className="size-3.5" />Split</button>
                    <button type="button" onClick={() => onRemoveRequest(requestId)} aria-label={`Remove ${request.code} from the plan`} className="btn btn-ghost btn-sm text-slate-500 hover:text-red-600"><Icon name="trash" className="size-3.5" />Remove</button>
                  </span>
                )}
              </header>

              {validation && violationsFor(validation, request.code).length > 0 && (
                <div className="px-3 pt-2"><ViolationList violations={violationsFor(validation, request.code)} compact /></div>
              )}
              {items.length === 0 ? (
                <p className="px-3 py-2 text-sm text-amber-700">This request has no line with a quantity, so it cannot be planned as a shipment.</p>
              ) : (
                <div className="relative overflow-x-auto">
                  <table className="w-full text-sm">
                    <caption className="sr-only">Shipments of {request.code}</caption>
                    <thead className="text-left text-xs font-medium text-slate-500">
                      <tr>
                        <th scope="col" className="px-3 py-1.5">Shipment</th>
                        {items.map((i) => (
                          <th key={i.id} scope="col" className="px-3 py-1.5">
                            {i.description} <span className="font-normal text-slate-400">({CARGO_LABELS[i.cargoClass] || i.cargoClass}, {i.uom})</span>
                          </th>
                        ))}
                        <th scope="col" className="px-3 py-1.5">Trip</th>
                        <th scope="col" className="px-3 py-1.5"><span className="sr-only">Actions</span></th>
                      </tr>
                    </thead>
                    <tbody>
                      {shipments.map((s, index) => {
                        const issues = violationsFor(validation, s.key)
                        return (
                          <tr key={s.key} data-testid="shipment-row" className="border-t align-top">
                            <td className="px-3 py-1.5 font-mono text-xs">
                              {s.key.startsWith('new-') ? `New ${index + 1}` : s.key}
                              <ViolationList violations={issues} compact />
                            </td>
                            {items.map((i) => (
                              <td key={i.id} className="px-3 py-1.5">
                                <input type="number" min="0" step="any" value={s.qty[i.id] ?? ''} disabled={readOnly}
                                  onChange={(e) => setQty(s.key, i.id, e.target.value)}
                                  aria-label={`Quantity of line ${i.lineNo} in shipment ${index + 1} of ${request.code}`}
                                  className="w-28 border px-2.5 py-1.5" />
                              </td>
                            ))}
                            <td className="px-3 py-1.5">
                              <select value={tripOf(state, s.key)} disabled={readOnly} onChange={(e) => onAssign(s.key, e.target.value)}
                                aria-label={`Trip for shipment ${index + 1} of ${request.code}`} className="border px-2.5 py-1.5">
                                <option value="">— not on a trip —</option>
                                {state.trips.map((t, ti) => <option key={t.key} value={t.key}>{tripLabels[t.key] || `Trip ${ti + 1}`}</option>)}
                              </select>
                            </td>
                            <td className="px-3 py-1.5 text-right">
                              {!readOnly && shipments.length > 1 && (
                                <button type="button" onClick={() => removeShipment(s.key)} aria-label={`Remove shipment ${index + 1} of ${request.code}`}
                                  className="text-xs text-red-700 hover:underline">Remove</button>
                              )}
                            </td>
                          </tr>
                        )
                      })}
                      <tr className="border-t border-slate-200 bg-slate-50 text-xs">
                        <td className="px-3 py-2 font-medium text-slate-500">Planned / requested</td>
                        {balance.map((b) => (
                          <td key={b.item.id} className={`px-3 py-2 ${b.open === 0 ? 'font-medium text-emerald-700' : 'font-semibold text-red-700'}`}>
                            {b.planned} / {b.requested} {b.item.uom}
                            {b.open > 0 && ` (${b.open} open)`}
                            {b.open < 0 && ` (${-b.open} too many)`}
                          </td>
                        ))}
                        <td colSpan={2} />
                      </tr>
                    </tbody>
                  </table>
                </div>
              )}
            </article>
          )
        })}
      </div>
    </section>
  )
}

/** Validated requests not yet in a live plan (T-029 queue filters), to add to this plan. */
function RequestPicker({ exclude, onPick }) {
  const [open, setOpen] = useState(false)
  const [busy, setBusy] = useState(null)
  const [error, setError] = useState(null)
  const { data, isLoading } = useQuery({
    queryKey: ['requests', 'plannable'],
    queryFn: () => api('/requests?status=validated&inPlan=0&sort=priority&limit=100'),
    enabled: open,
  })
  const options = (data?.data || []).filter((r) => !exclude.includes(r.id))

  const pick = async (id) => {
    setBusy(id)
    setError(null)
    try {
      await onPick(id)
      setOpen(false)
    } catch (e) {
      setError(e.message)
    } finally {
      setBusy(null)
    }
  }

  if (!open) {
    return <button type="button" onClick={() => setOpen(true)} className="btn btn-secondary btn-sm"><Icon name="plus" className="size-3.5" />Add request</button>
  }
  return (
    <div className="w-full rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
      <div className="mb-1 flex items-center justify-between">
        <span className="font-medium">Validated requests not yet planned</span>
        <button type="button" onClick={() => setOpen(false)} className="text-xs text-slate-600 hover:underline">Close</button>
      </div>
      {isLoading && <p className="text-slate-500">Loading…</p>}
      {error && <p role="alert" className="text-red-600">{error}</p>}
      {!isLoading && options.length === 0 && <p className="text-slate-500">None available.</p>}
      <ul className="max-h-56 overflow-y-auto">
        {options.map((r) => (
          <li key={r.id} className="flex items-center gap-2 border-t py-1">
            <span className="font-mono">{r.code}</span>
            <span className="text-slate-600">{r.type?.name || r.type?.code} · {r.department}</span><PriorityBadge priority={r.priority} emergency={r.isEmergency} />
            <button type="button" disabled={busy !== null} onClick={() => pick(r.id)} className="btn btn-secondary btn-sm ml-auto">
              {busy === r.id ? 'Adding…' : 'Add'}
            </button>
          </li>
        ))}
      </ul>
    </div>
  )
}
