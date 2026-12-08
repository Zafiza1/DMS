import { CARGO_CLASSES } from '../../constants'
import Icon from '../Icon'
import { PriorityBadge } from '../ui'
import { DRAG_TYPE, blockColor, linesLoad, unloadedLines } from './planModel'
import { RequestPicker } from './ShipmentsSection'

const CARGO_LABELS = Object.fromEntries(CARGO_CLASSES)

const fmt = (n) => Number(n).toLocaleString('en-GB', { maximumFractionDigits: 3 })

/**
 * Requests whose goods are not all on a trip yet. Drag a card onto a trip (or use "Load onto…")
 * and the builder loads as much as that vehicle still takes; whatever does not fit stays here.
 */
export default function LoadBoard({ state, requestsById, tripLabels, readOnly, onLoad, onAddRequest, onRemoveRequest, onDragChange }) {
  const requestIds = state.requestIds || []
  const waiting = requestIds
    .map((id) => requestsById[id])
    .filter(Boolean)
    .map((request) => ({ request, lines: unloadedLines(state, request).filter((l) => l.qty > 0) }))
    .filter((w) => w.lines.length > 0)
  const loadedCount = requestIds.length - waiting.length

  return (
    <section aria-labelledby="waiting-heading" className="card p-5">
      <div className="mb-3 flex flex-wrap items-start justify-between gap-2">
        <div>
          <h2 id="waiting-heading" className="text-base font-semibold text-slate-900">Waiting to be loaded</h2>
          <p className="text-sm text-slate-500">
            {readOnly ? 'Goods not on a trip.' : 'Drag a request onto a trip (or use “Load onto…”). It loads as much as the vehicle still takes; the rest stays here for the next trip.'}
          </p>
        </div>
        {!readOnly && <RequestPicker exclude={requestIds} onPick={onAddRequest} />}
      </div>

      {waiting.length === 0 ? (
        <p className="flex items-center gap-2 rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
          <Icon name="checkCircle" />{requestIds.length ? 'Everything is loaded onto trips.' : 'No requests yet — add validated requests to plan.'}
        </p>
      ) : (
        <ul className="grid gap-3 sm:grid-cols-2">
          {waiting.map(({ request, lines }) => {
            const load = linesLoad(lines)
            const partly = lines.some((l) => l.qty < Number(l.item.qty))
            return (
              <li key={request.id} data-testid="waiting-request"
                draggable={!readOnly}
                onDragStart={(e) => {
                  e.dataTransfer.setData(DRAG_TYPE, request.id)
                  e.dataTransfer.setData('text/plain', request.code)
                  e.dataTransfer.effectAllowed = 'copy'
                  // Changing the page inside dragstart makes Chrome cancel the drag; highlight on the next tick.
                  setTimeout(() => onDragChange(request.id), 0)
                }}
                onDragEnd={() => onDragChange(null)}
                className={`rounded-lg border border-slate-200 bg-white p-3 text-sm shadow-xs ${readOnly ? '' : 'cursor-grab hover:border-blue-300 hover:shadow-sm active:cursor-grabbing'}`}>
                <div className="flex flex-wrap items-center gap-2">
                  {!readOnly && <span className="text-slate-300" aria-hidden="true">⋮⋮</span>}
                  <span className="flex size-7 items-center justify-center rounded-md text-white" aria-hidden="true"
                    style={{ backgroundColor: blockColor(Math.max(0, requestIds.indexOf(request.id))) }}><Icon name="package" className="size-4" /></span>
                  <span className="font-mono font-semibold text-slate-900">{request.code}</span>
                  <PriorityBadge priority={request.priority} emergency={request.isEmergency} />
                  {partly && <span className="text-xs font-medium text-amber-700">partly loaded</span>}
                </div>
                <ul className="mt-2 space-y-0.5 text-slate-700">
                  {lines.map(({ item, qty }) => (
                    <li key={item.id}>
                      <span className="font-semibold">{fmt(qty)}</span> {item.uom} {item.description}
                      <span className="text-xs text-slate-500"> · {CARGO_LABELS[item.cargoClass] || item.cargoClass}</span>
                    </li>
                  ))}
                </ul>
                <p className={`mt-1 text-xs ${load.weightUnknown ? 'text-amber-700' : 'text-slate-500'}`}>
                  {load.weightUnknown ? 'Weight unknown for some goods — they load fully' : `≈ ${fmt(load.kg)} kg${load.m3 ? ` · ${fmt(load.m3)} m³` : ''}`}
                </p>
                {!readOnly && (
                  <div className="mt-2 flex flex-wrap items-center gap-2">
                    <select value="" aria-label={`Load ${request.code} onto a trip`} onChange={(e) => e.target.value && onLoad(request.id, e.target.value)}
                      className="min-w-0 flex-1 border px-2 py-1 text-xs">
                      <option value="">Load onto…</option>
                      {state.trips.map((t, i) => <option key={t.key} value={t.key}>{tripLabels[t.key] || `Trip ${i + 1}`}</option>)}
                    </select>
                    <button type="button" onClick={() => onRemoveRequest(request.id)} aria-label={`Remove ${request.code} from the plan`}
                      className="btn btn-ghost btn-sm text-slate-500 hover:text-red-600"><Icon name="trash" className="size-3.5" /></button>
                  </div>
                )}
              </li>
            )
          })}
        </ul>
      )}
      {!readOnly && loadedCount > 0 && waiting.length > 0 && <p className="mt-3 text-xs text-slate-500">{loadedCount} request(s) fully loaded.</p>}
      {!readOnly && waiting.some(({ request }) => !state.shipments.some((s) => s.requestId === request.id)) && (
        <p className="mt-2 text-xs text-slate-500">Requests with nothing loaded are not kept in the plan when you save.</p>
      )}
    </section>
  )
}
