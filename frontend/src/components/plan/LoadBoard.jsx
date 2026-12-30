import { cargoClassLabel } from '../../constants'
import Icon from '../Icon'
import { PriorityBadge } from '../ui'
import PanelHeader from './PanelHeader'
import RequestStock from './RequestStock'
import { DRAG_TYPE, linesLoad, unloadedLines } from './planModel'
import { RequestPicker } from './ShipmentsSection'
import { vehicleType } from '../../labels'
import { formatQty } from '../../format'
import { tr } from '../../i18n'


const fmt = formatQty

/**
 * Requests whose goods are not all on a trip yet. Drag a card onto a trip (or use "Load onto…")
 * and the builder loads as much as that vehicle still takes; whatever does not fit stays here.
 */
export default function LoadBoard({ state, requestsById, tripLabels, readOnly, onLoad, vehicleOptions = [], onLoadVehicle, onAddRequest, onRemoveRequest, onDragChange }) {
  const requestIds = state.requestIds || []
  const waiting = requestIds
    .map((id) => requestsById[id])
    .filter(Boolean)
    .map((request) => ({ request, lines: unloadedLines(state, request).filter((l) => l.qty > 0) }))
    .filter((w) => w.lines.length > 0)
  const loadedCount = requestIds.length - waiting.length

  return (
    <section aria-labelledby="waiting-heading" className="p-3">
      <div className="mb-2">
        <PanelHeader id="waiting-heading" icon="package" tone={waiting.length ? 'amber' : 'emerald'} title={tr('Menunggu dimuat', 'Waiting to be loaded')}
          aside={!readOnly && <RequestPicker exclude={requestIds} onPick={onAddRequest} />}>
            {readOnly ? tr('Barang yang belum ada di perjalanan.', 'Goods not on a trip.') : tr('Seret ke armada.', 'Drag onto a vehicle.')}
        </PanelHeader>
      </div>

      {waiting.length === 0 ? (
        <p className="flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-[13px] font-medium text-emerald-800">
          <Icon name="checkCircle" />{requestIds.length ? tr('Semua sudah dimuat ke perjalanan.', 'Everything is loaded onto trips.') : tr('Belum ada permintaan — tambahkan permintaan tervalidasi untuk direncanakan.', 'No requests yet — add validated requests to plan.')}
        </p>
      ) : (
        <ul className="grid gap-2">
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
                className={`rounded-xl border border-l-4 border-slate-200 border-l-amber-400 bg-white px-3 py-2 text-[13px] transition-shadow ${readOnly ? '' : 'cursor-grab hover:shadow-md active:cursor-grabbing'}`}>
                <div className="flex flex-wrap items-center gap-2">
                  {!readOnly && <span className="text-slate-300" aria-hidden="true">⋮⋮</span>}
                  <span className="font-mono font-semibold text-slate-900">{request.code}</span>
                  <PriorityBadge priority={request.priority} emergency={request.isEmergency} />
                  {partly && <span className="text-xs font-medium text-amber-700">{tr('dimuat sebagian', 'partly loaded')}</span>}
                </div>
                <ul className="mt-1 text-slate-700">
                  {lines.map(({ item, qty }) => (
                    <li key={item.id}>
                      <span className="font-semibold">{fmt(qty)}</span> {item.uom} {item.description}
                      <span className="text-xs text-slate-500"> · {cargoClassLabel(item.cargoClass)}</span>
                    </li>
                  ))}
                </ul>
                {!readOnly && <RequestStock requestId={request.id} />}
                <p className={`text-xs ${load.weightUnknown ? 'text-amber-700' : 'text-slate-500'}`}>
                  {load.weightUnknown ? tr('Berat sebagian barang tidak diketahui — barang itu dimuat penuh', 'Weight unknown for some goods — they load fully') : `≈ ${fmt(load.kg)} kg${load.m3 ? ` · ${fmt(load.m3)} m³` : ''}`}
                </p>
                {!readOnly && (
                  <div className="mt-2 flex flex-wrap items-center gap-2">
                    <select value="" aria-label={tr(`Muat ${request.code} ke perjalanan`, `Load ${request.code} onto a trip`)} onChange={(e) => {
                        const v = e.target.value
                        if (v.startsWith('vehicle:')) onLoadVehicle(request.id, v.slice(8))
                        else if (v) onLoad(request.id, v)
                      }}
                      className="min-w-0 flex-1 border px-2 py-1 text-xs">
                      <option value="">{tr('Muat ke…', 'Load onto…')}</option>
                      {state.trips.map((t, i) => <option key={t.key} value={t.key}>{tripLabels[t.key] || tr(`Perjalanan ${i + 1}`, `Trip ${i + 1}`)}</option>)}
                      {vehicleOptions.length > 0 && <optgroup label={tr('Armada kosong', 'Free vehicles')}>{vehicleOptions.map((v) => <option key={v.id} value={`vehicle:${v.id}`}>{v.plateNo} · {vehicleType(v.type)}</option>)}</optgroup>}
                    </select>
                    <button type="button" onClick={() => onRemoveRequest(request.id)} aria-label={tr(`Hapus ${request.code} dari rencana`, `Remove ${request.code} from the plan`)}
                      className="btn btn-ghost btn-sm text-slate-500 hover:text-red-600"><Icon name="trash" className="size-3.5" /></button>
                  </div>
                )}
              </li>
            )
          })}
        </ul>
      )}
      {!readOnly && loadedCount > 0 && waiting.length > 0 && <p className="mt-2 text-xs text-slate-500">{tr(`${loadedCount} permintaan sudah dimuat penuh.`, `${loadedCount} request(s) fully loaded.`)}</p>}
      {!readOnly && waiting.some(({ request }) => !state.shipments.some((s) => s.requestId === request.id)) && (
        <p className="mt-2 text-xs text-slate-500">{tr('Permintaan yang tidak dimuat sama sekali tidak disimpan dalam rencana.', 'Requests with nothing loaded are not kept in the plan when you save.')}</p>
      )}
    </section>
  )
}
