import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { buyShortage, getErpStock, getTripLoading, recordTripLoading } from '../api/fleet'
import { listLocations } from '../api/locations'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { Alert, Badge, Card, StatusBadge } from '../components/ui'
import { formatDateTime } from '../format'
import { tr, locale } from '../i18n'
import { reasonText } from './ErpModel'
import { loadErrorMessage, retryNetworkOnly } from './FleetModel'

const STATUS = {
  unchecked: { tone: 'slate', label: () => tr('Stok belum dicek', 'Stock not checked') },
  short: { tone: 'red', label: (l) => tr(`Kurang ${qty(l.plannedQty - l.availableQty)}`, `Short by ${qty(l.plannedQty - l.availableQty)}`) },
  purchasing: { tone: 'amber', label: () => tr('Menunggu pembelian', 'Waiting for purchase') },
  available: { tone: 'blue', label: () => tr('Siap dimuat', 'Ready to load') },
  loaded: { tone: 'emerald', label: () => tr('Sudah dimuat', 'Loaded') },
}
const qty = (n) => (n === null || n === undefined ? '—' : Number(Number(n).toFixed(3)).toLocaleString(locale()))
const text = (n) => (n === null || n === undefined ? '' : String(Number(n)))
const number = (s) => (s.trim() === '' ? null : Number(s))

const NO_STOCK = {
  NO_ITEM_CODE: () => tr('Kode ERP barang belum diisi di permintaan', 'The item has no ERP code on its request'),
  WAREHOUSE_NOT_LINKED: () => tr('Gudang belum dihubungkan ke ERP', 'The warehouse is not linked to the ERP'),
  NOT_IN_ERP: () => tr('Tidak ada di gudang ini menurut ERP', 'Not in this warehouse according to the ERP'),
}

/** "1 BOX = 12 PCS": the conversion the ERP gave, so a person can check it. `factor` is how many `to` make one `from`. */
const rule = (from, to, factor) => (factor >= 1 ? `1 ${from} = ${qty(factor)} ${to}` : `1 ${to} = ${qty(1 / factor)} ${from}`)

/** ERP stock of one line in one warehouse. It is copied into the field only on request, and only in the unit of the request. */
function ErpFigure({ stock, name, uom, onUse }) {
  if (stock.reason) return <span className="mt-1 block text-xs text-slate-500">{name && `${name}: `}{NO_STOCK[stock.reason]?.() || stock.reason}</span>
  const use = <button type="button" className="ml-1.5 font-medium text-blue-700 hover:underline" onClick={onUse}>{tr('Pakai', 'Use')}</button>
  return (
    <span className="mt-1 block text-xs text-slate-600">
      {name || 'ERP'}: {qty(stock.available)} {stock.uom} ({tr('fisik', 'on hand')} {qty(stock.onHand)}, {tr('dipesan', 'reserved')} {qty(stock.reserved)})
      {stock.sameUnit && use}
      {stock.converted && <span className="block">{`= ${qty(stock.converted.available)} ${uom} (${rule(stock.uom, uom, stock.converted.factor)})`}{use}</span>}
      {!stock.sameUnit && !stock.converted && (
        <span className="block text-amber-700">{tr(`Satuan berbeda dengan permintaan (${uom || '—'})`, `Unit differs from the request (${uom || '—'})`)}{stock.unitsFailed && tr('; konversinya tidak bisa dibaca dari ERP', '; the conversion could not be read from the ERP')}</span>
      )}
    </span>
  )
}

/** What the reader should do next, in one line. */
function nextStep(d) {
  const has = (s) => d.lines.some((l) => l.status === s)
  if (d.lines.every((l) => l.status === 'loaded')) return ['success', tr('Semua barang sudah dimuat.', 'Everything is loaded.')]
  if (has('short')) return ['error', tr('Stok kurang. Beli dulu ke pemasok, lalu perbarui stok setelah barang masuk gudang.', 'Stock is short. Buy from a supplier first, then update the stock once the goods are in the warehouse.')]
  if (has('purchasing')) return ['warning', tr('Menunggu barang dari pemasok. Perbarui jumlah tersedia setelah barang masuk gudang.', 'Waiting for the supplier. Update the available quantity once the goods are in the warehouse.')]
  if (has('unchecked')) return ['info', tr('Distribusi mengisi jumlah yang tersedia di gudang.', 'Distribution enters the quantity available in the warehouse.')]
  if (d.planStatus !== 'active') return ['info', tr('Stok cukup. Barang dapat dimuat setelah rencana disetujui.', 'Stock is sufficient. Loading can start once the plan is approved.')]
  return ['info', tr('Stok cukup. Muat barang, lalu isi jumlah yang naik ke truk.', 'Stock is sufficient. Load the goods, then enter the quantity on the truck.')]
}

/** Loading of a trip: stock and loaded quantity per line; a shortage is bought from a supplier first, never delivered in part. */
export default function TripLoading({ tripId }) {
  const { can } = useAuth()
  const qc = useQueryClient()
  const [edits, setEdits] = useState({})
  const { data, error } = useQuery({ queryKey: ['trip-loading', tripId], queryFn: () => getTripLoading(tripId), retry: retryNetworkOnly })
  const refresh = () => Promise.all([
    qc.invalidateQueries({ queryKey: ['trip-loading', tripId] }),
    qc.invalidateQueries({ queryKey: ['trip-readiness', tripId] }),
  ])
  const save = useMutation({
    mutationFn: () => recordTripLoading(tripId, Object.entries(edits).map(([id, e]) => ({
      request_item_id: id, ...Object.fromEntries(Object.entries(e).map(([k, v]) => [k, k === 'location_id' ? v : number(v)])),
    }))),
    onSuccess: () => { setEdits({}); return refresh() },
  })

  const erp = useMutation({ mutationFn: () => getErpStock(tripId).then((r) => r.data) })
  const erpStock = Object.fromEntries((erp.data?.lines || []).map((s) => [s.requestItemId, s]))
  const erpProblem = erp.data?.ok === false ? reasonText(erp.data.error) : erp.error?.message

  if (error) return <Alert tone="error" title={tr('Data pemuatan tidak dapat dibuka', 'Loading data could not be opened')}>{loadErrorMessage(error)}</Alert>
  const d = data?.data
  if (!d || d.lines.length === 0) return null

  const canEdit = can('trip:loading') && !d.departed && ['draft', 'pending_approval', 'active'].includes(d.planStatus)
  const edit = (id, key, value) => setEdits((all) => ({ ...all, [id]: { ...all[id], [key]: value } }))
  // Figures belong to one warehouse, so another one starts empty (the server drops the old ones too).
  const move = (l, warehouseId, figures = {}) => setEdits((all) => {
    if (warehouseId === (all[l.requestItemId]?.location_id ?? l.warehouseId)) return { ...all, [l.requestItemId]: { ...all[l.requestItemId], ...figures } }
    const { [l.requestItemId]: _, ...others } = all
    if (warehouseId !== l.warehouseId) return { ...others, [l.requestItemId]: { location_id: warehouseId, ...figures } }
    return Object.keys(figures).length ? { ...others, [l.requestItemId]: figures } : others
  })
  const short = d.lines.filter((l) => l.status === 'short')
  const [tone, message] = nextStep(d)
  const where = [d.warehouse, d.loadingPoint, d.loadingAt && formatDateTime(d.loadingAt)].filter(Boolean).join(' · ')

  return (
    <Card id="loading" title={tr('Pemuatan barang', 'Goods loading')} description={where || undefined} bodyClassName="">
      <div className="p-4"><Alert tone={tone}>{message}</Alert></div>
      <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label={tr('Pemuatan barang', 'Goods loading')}>
        <TableColumns id="trip-loading">
          <table className="table">
            <thead>
              <tr>
                <th scope="col">{tr('Barang', 'Goods')}</th>
                <th scope="col" className="text-right">{tr('Rencana', 'Planned')}</th>
                <th scope="col" className="text-right">{tr('Tersedia', 'Available')}</th>
                <th scope="col" className="text-right">{tr('Dimuat', 'Loaded')}</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              {d.lines.map((l) => {
                const edited = edits[l.requestItemId]
                const several = l.warehouses.length > 1
                const nameOf = (id) => l.warehouses.find((w) => w.id === id)?.name
                const stock = erpStock[l.requestItemId]
                const cell = (key, saved, label, enabled) => (canEdit && enabled ? (
                  <input type="number" min="0" step="any" inputMode="decimal" aria-label={`${label} ${l.description}`} className="input ml-auto w-28 text-right tabular-nums"
                    value={edited?.[key] ?? (edited?.location_id ? '' : text(saved))} onChange={(e) => edit(l.requestItemId, key, e.target.value)} />
                ) : qty(saved))
                return (
                  <tr key={l.requestItemId}>
                    <td>
                      <span className="font-medium text-slate-900">{l.description}</span>
                      <Link to={`/requests/${l.requestId}`} className="block text-xs text-blue-700 hover:underline">{l.requestCode}</Link>
                      {several && (canEdit ? (
                        <select aria-label={`${tr('Gudang', 'Warehouse')} ${l.description}`} className="input mt-1 w-44" value={edited?.location_id ?? l.warehouseId} onChange={(e) => move(l, e.target.value)}>
                          {l.warehouses.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
                        </select>
                      ) : <span className="block text-xs text-slate-500">{nameOf(l.warehouseId)}</span>)}
                    </td>
                    <td className="whitespace-nowrap text-right tabular-nums">{qty(l.plannedQty)} {l.uom}</td>
                    <td className="text-right tabular-nums">
                      {cell('available_qty', l.availableQty, tr('Tersedia', 'Available'), true)}
                      {canEdit && stock?.reason && <ErpFigure stock={stock} />}
                      {canEdit && stock?.warehouses.map((s) => (
                        <ErpFigure key={s.warehouseId} stock={s} name={several ? nameOf(s.warehouseId) : undefined} uom={l.uom} onUse={() => move(l, s.warehouseId, { available_qty: text((s.converted || s).available) })} />
                      ))}
                    </td>
                    <td className="text-right tabular-nums">{cell('loaded_qty', l.loadedQty, tr('Dimuat', 'Loaded'), d.planStatus === 'active')}</td>
                    <td>
                      <Badge tone={STATUS[l.status].tone} dot>{STATUS[l.status].label(l)}</Badge>
                      {l.purchase && (
                        <span className="mt-1 flex items-center gap-1.5 text-xs">
                          <Link to={`/requests/${l.purchase.requestId}`} className="text-blue-700 hover:underline">{l.purchase.code}</Link>
                          <StatusBadge kind="request" status={l.purchase.status} />
                        </span>
                      )}
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </TableColumns>
        {canEdit && (
          <div className="flex flex-wrap items-center justify-end gap-3 border-t border-line px-4 py-3">
            {save.error && <span role="alert" className="mr-auto text-sm font-medium text-red-600">{save.error.message}</span>}
            {erpProblem && <span role="alert" className="mr-auto text-sm font-medium text-red-600">{erpProblem}</span>}
            <button type="button" className="btn btn-secondary" disabled={erp.isPending} onClick={() => erp.mutate()}>
              {erp.isPending ? tr('Mengambil…', 'Loading…') : tr('Ambil stok ERP', 'Get ERP stock')}
            </button>
            <button type="submit" className="btn btn-primary" disabled={save.isPending || Object.keys(edits).length === 0}>
              {save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Simpan jumlah', 'Save quantities')}
            </button>
          </div>
        )}
      </form>
      {canEdit && short.length > 0 && can('request:enter') && <BuyShortage tripId={tripId} lines={short} onDone={refresh} />}
    </Card>
  )
}

function BuyShortage({ tripId, lines, onDone }) {
  const [supplier, setSupplier] = useState('')
  const [skipped, setSkipped] = useState([])
  const suppliers = useQuery({ queryKey: ['locations', 'suppliers'], queryFn: () => listLocations({ type: 'supplier', active: 1, limit: 100 }), retry: retryNetworkOnly })
  const chosen = lines.filter((l) => !skipped.includes(l.requestItemId))
  const buy = useMutation({
    mutationFn: () => buyShortage(tripId, { supplier_location_id: supplier, request_item_ids: chosen.map((l) => l.requestItemId) }),
    onSuccess: onDone,
  })
  return (
    <form onSubmit={(e) => { e.preventDefault(); buy.mutate() }} aria-label={tr('Beli ke pemasok', 'Buy from supplier')} className="border-t border-line bg-canvas p-4 text-sm">
      <h3 className="font-semibold text-slate-900">{tr('Beli ke pemasok', 'Buy from supplier')}</h3>
      <p className="mt-0.5 text-slate-500">{tr('DMS membuat draf permintaan pengambilan dari pemasok ke gudang ini. Lengkapi nomor PO, lalu ajukan.', 'DMS creates a draft pickup request from the supplier to this warehouse. Add the PO number, then submit it.')}</p>
      <ul className="my-3 space-y-1.5">
        {lines.map((l) => (
          <li key={l.requestItemId}>
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={!skipped.includes(l.requestItemId)}
                onChange={(e) => setSkipped((s) => (e.target.checked ? s.filter((id) => id !== l.requestItemId) : [...s, l.requestItemId]))} />
              {l.description}: {qty(l.plannedQty - l.availableQty)} {l.uom}
            </label>
          </li>
        ))}
      </ul>
      <div className="flex flex-wrap items-end gap-3">
        <label className="block min-w-60 flex-1 sm:max-w-sm">
          <span className="field-label">{tr('Pemasok', 'Supplier')}</span>
          <select required value={supplier} onChange={(e) => setSupplier(e.target.value)} className="input">
            <option value="">{tr('— pilih pemasok —', '— choose a supplier —')}</option>
            {(suppliers.data?.data || []).map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
          </select>
        </label>
        <button type="submit" className="btn btn-secondary" disabled={buy.isPending || !supplier || chosen.length === 0}>
          {buy.isPending ? tr('Membuat…', 'Creating…') : tr('Buat permintaan pembelian', 'Create purchase request')}
        </button>
      </div>
      {(buy.error || suppliers.error) && <p role="alert" className="mt-2 font-medium text-red-600">{(buy.error || suppliers.error).message}</p>}
    </form>
  )
}
