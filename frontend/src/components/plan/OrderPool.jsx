import { useQuery } from '@tanstack/react-query'
import { useId, useRef, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { fetchPool } from '../../api/plans'
import { listDepartments, listRequestTypes } from '../../api/requests'
import { CARGO_CLASSES } from '../../constants'
import Icon from '../Icon'
import { Alert, Badge, EmptyState, Loading } from '../ui'
import {
  POOL_FILTER_KEYS, PRIORITY_LABELS, SOURCE_LABELS, buildMove, cardsFor, fmtNum, isCylinderItem, moveErrorText, parseMoveCount, remainingOf, unitWord,
} from './cylinderModel'
import { DRAG_TYPE } from './planModel'
import { tr } from '../../i18n'

const DND_TYPE = 'application/x-dms-cylinders'

/**
 * SCR-03 order pool (T-080; FR-012a, FR-016a/c). Filters live in the URL; the count "Menampilkan N dari M order" is announced
 * politely. A cylinder item expands to per-unit cards (up to 50 units) and always offers the "Pindahkan N" form, so nothing
 * depends on dragging. Moves need a saved, unchanged draft: the server applies them to the saved version.
 *
 * `onMove(moves)` resolves with the status sentence or rejects with the API error; `onAdd(requestId)` puts a whole order on the plan.
 */
export default function OrderPool({ trips, canMove, blockedReason, onMove, onAdd, placed = [], onDragChange }) {
  const [params, setParams] = useSearchParams()
  const [expanded, setExpanded] = useState(null)
  const filters = Object.fromEntries(POOL_FILTER_KEYS.filter((k) => params.get(k)).map((k) => [k, params.get(k)]))
  const apiFilters = { ...filters, q: (filters.q || '').trim().length >= 2 ? filters.q.trim() : undefined } // API: q has 2+ characters
  const pool = useQuery({
    queryKey: ['pool', apiFilters],
    queryFn: () => fetchPool(apiFilters),
    placeholderData: (previous) => previous,
    retry: (count, err) => !err?.status && count < 2,
  })
  const types = useQuery({ queryKey: ['request-types'], queryFn: () => listRequestTypes().then((r) => r.data ?? r), staleTime: 300000 })
  const departments = useQuery({ queryKey: ['departments'], queryFn: listDepartments, staleTime: 300000 })

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  }, { replace: true })
  const clear = () => setParams((prev) => {
    const p = new URLSearchParams(prev)
    POOL_FILTER_KEYS.forEach((k) => p.delete(k))
    return p
  }, { replace: true })
  const activeCount = Object.keys(filters).length
  const rows = pool.data?.data || []
  const meta = pool.data?.meta

  return (
    <section aria-labelledby="pool-heading" className="card space-y-4 p-5 text-sm">
      <div>
        <h2 id="pool-heading" className="text-base font-semibold text-slate-900">{tr('Daftar request', 'Request list')}</h2>
        <p className="text-slate-600">{tr('Seret request ke armada di sebelah kanan. Buka satu request untuk memindahkan tabung satu per satu.', 'Drag a request onto a vehicle on the right. Open a request to move single cylinders.')}</p>
      </div>

      <form role="search" aria-label={tr('Filter order', 'Order filters')} onSubmit={(e) => e.preventDefault()} className="grid gap-3 sm:grid-cols-2">
        <Field label={tr('Cari (kode, ref, lokasi)', 'Search (code, ref, location)')}>
          <input type="search" value={params.get('q') || ''} onChange={(e) => setFilter('q', e.target.value)} className="input" placeholder="DR-…" />
        </Field>
        <Field label={tr('Prioritas', 'Priority')}>
          <select value={params.get('priority') || ''} onChange={(e) => setFilter('priority', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {Object.entries(PRIORITY_LABELS).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
          </select>
        </Field>
        <Field label={tr('Wilayah', 'Region')}>
          <input type="text" value={params.get('region') || ''} onChange={(e) => setFilter('region', e.target.value)} className="input" />
        </Field>
        <Field label={tr('Dibutuhkan dari', 'Needed from')}>
          <input type="date" value={params.get('neededFrom') || ''} onChange={(e) => setFilter('neededFrom', e.target.value)} className="input" />
        </Field>
        <details className="sm:col-span-2" open={['type', 'department', 'neededTo', 'cargoClass', 'source'].some((k) => params.get(k)) || undefined}>
          <summary className="cursor-pointer text-sm font-medium text-blue-600">{tr('Filter lainnya', 'More filters')}</summary>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
        <Field label={tr('Jenis', 'Type')}>
          <select value={params.get('type') || ''} onChange={(e) => setFilter('type', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {(types.data || []).map((t) => <option key={t.id || t.code} value={t.code}>{t.name}</option>)}
          </select>
        </Field>
        <Field label={tr('Departemen', 'Department')}>
          <select value={params.get('department') || ''} onChange={(e) => setFilter('department', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {(departments.data || []).map((d) => <option key={d.id} value={d.code || d.id}>{d.name}</option>)}
          </select>
        </Field>
        <Field label={tr('Dibutuhkan sampai', 'Needed until')}>
          <input type="date" value={params.get('neededTo') || ''} onChange={(e) => setFilter('neededTo', e.target.value)} className="input" />
        </Field>
        <Field label={tr('Kelas muatan', 'Cargo class')}>
          <select value={params.get('cargoClass') || ''} onChange={(e) => setFilter('cargoClass', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {CARGO_CLASSES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
          </select>
        </Field>
        <Field label={tr('Asal', 'Source')}>
          <select value={params.get('source') || ''} onChange={(e) => setFilter('source', e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {Object.entries(SOURCE_LABELS).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
          </select>
        </Field>
          </div>
        </details>
      </form>

      <div className="flex flex-wrap items-center justify-between gap-2">
        <p role="status" aria-live="polite" data-testid="pool-count" className="font-medium text-slate-700">
          {meta ? tr(`Menampilkan ${meta.shown} dari ${meta.total} order`, `Showing ${meta.shown} of ${meta.total} orders`) : pool.isLoading ? tr('Memuat order…', 'Loading orders…') : ''}
        </p>
        {activeCount > 0 && <button type="button" onClick={clear} className="btn btn-ghost btn-sm">{tr('Hapus filter', 'Clear filters')} ({activeCount})</button>}
      </div>

      {pool.error && <Alert tone="error">{tr('Order tidak dapat dimuat', 'Orders could not be loaded')}: {pool.error.message}</Alert>}
      {pool.isLoading ? <Loading label={tr('Memuat order…', 'Loading orders…')} /> : rows.length === 0 && !pool.error ? (
        <EmptyState icon="inbox" title={activeCount ? tr('Tidak ada order yang cocok', 'No matching orders') : tr('Tidak ada order siap direncanakan', 'No orders ready to plan')}>
          {activeCount ? tr('Ubah atau hapus filter.', 'Change or clear the filters.') : (
            <>
              {tr('Order yang sudah divalidasi dan masih bersisa muncul di sini. Order yang sudah dimasukkan ke draf rencana lain tidak tampil lagi.', 'Validated orders with quantity left appear here. Orders already placed in another draft plan no longer appear.')}{' '}
              <Link to="/plans?status=draft" className="font-medium text-blue-600 hover:text-blue-800">{tr('Lihat draf rencana', 'See draft plans')}</Link>
            </>
          )}
        </EmptyState>
      ) : (
        <ul className="space-y-3">
          {rows.map((r) => (
            <OrderRow key={r.id} order={r} trips={trips} canMove={canMove} blockedReason={blockedReason}
              open={expanded === r.id} onToggle={() => setExpanded((cur) => (cur === r.id ? null : r.id))} onMove={onMove} onAdd={onAdd} placed={placed.includes(r.id)} onDragChange={onDragChange} />
          ))}
        </ul>
      )}
    </section>
  )
}

function Field({ label, children }) {
  return <label className="block"><span className="field-label">{label}</span>{children}</label>
}

function OrderRow({ order, trips, canMove, blockedReason, open, onToggle, onMove, onAdd, placed, onDragChange }) {
  const panelId = useId()
  const codeId = useId()
  const cylinders = order.items.filter(isCylinderItem)
  const others = order.items.filter((i) => !isCylinderItem(i))
  const summary = order.items.map((i) => `${fmtNum(i.qty ?? 0)} ${unitWord(i)} ${i.description}`).join(', ')
  return (
    <li className="rounded-xl border border-slate-200 bg-white" data-testid="pool-order">
      <div draggable={Boolean(onDragChange)} className={`flex flex-wrap items-center gap-2 rounded-xl p-3 ${onDragChange ? 'cursor-grab hover:bg-slate-50 active:cursor-grabbing' : ''}`}
        onDragStart={(e) => {
          e.dataTransfer.setData(DRAG_TYPE, order.id)
          e.dataTransfer.setData('text/plain', order.code)
          e.dataTransfer.effectAllowed = 'copy'
          setTimeout(() => onDragChange(order.id), 0) // changing the page inside dragstart makes Chrome cancel the drag
        }}
        onDragEnd={() => onDragChange(null)}>
        {onDragChange && <span className="text-slate-300" aria-hidden="true">⋮⋮</span>}
        <button type="button" id={codeId} aria-expanded={open} aria-controls={panelId} onClick={onToggle} className="inline-flex items-center gap-1 font-mono font-medium text-slate-900">
          <Icon name="chevronRight" className={`size-4 transition-transform ${open ? 'rotate-90' : ''}`} />{order.code}
        </button>
        <Badge tone={order.priority === 'urgent' ? 'red' : 'slate'}>{PRIORITY_LABELS[order.priority] || order.priority}</Badge>
        {order.source && <Badge tone="slate">{SOURCE_LABELS[order.source] || order.source}</Badge>}
        <span className="min-w-0 flex-1 truncate text-slate-700">{summary}</span>
        {placed && <Badge tone="blue">{tr('Di rencana ini', 'In this plan')}</Badge>}
        {!placed && onAdd && <button type="button" onClick={() => onAdd(order.id)} aria-label={tr('Tambah ke rencana', 'Add to the plan')} aria-describedby={codeId} title={tr('Tambah ke rencana', 'Add to the plan')} className="btn btn-ghost btn-sm"><Icon name="plus" className="size-4" /></button>}
        {order.linkedPlan && <span className="text-xs text-slate-600">{tr('Sebagian di', 'Partly in')} {order.linkedPlan.code}</span>}
      </div>
      {order.urgentReason && <p className="px-3 pb-2 text-xs text-slate-700">{tr('Alasan urgent', 'Urgent reason')}: {order.urgentReason}</p>}
      {open && (
        <div id={panelId} className="space-y-4 border-t border-slate-100 p-3">
          {cylinders.map((item) => (
            <CylinderGroup key={item.id} order={order} item={item} trips={trips} canMove={canMove} blockedReason={blockedReason} onMove={onMove} />
          ))}
          {others.length > 0 && (
            <div>
              <p className="text-slate-700">{others.map((i) => `${fmtNum(i.qty ?? 0)} ${unitWord(i)} ${i.description}`).join(', ')} ({tr('satu kuantitas', 'one quantity')})</p>
            </div>
          )}
        </div>
      )}
    </li>
  )
}

/** One cylinder item: cards (<= 50 units), the "Pindahkan N" form, selection and drag. */
export function CylinderGroup({ order, item, trips, canMove, blockedReason, onMove }) {
  const id = useId()
  const remaining = remainingOf(item)
  const cards = cardsFor(item)
  const word = unitWord(item)
  const [selected, setSelected] = useState([])
  const [count, setCount] = useState('')
  const [tripKey, setTripKey] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [dropTarget, setDropTarget] = useState(false)
  const groupRef = useRef(null)
  const label = `${order.code}, ${item.description}, ${fmtNum(item.qty ?? 0)} ${word}, ${tr('sisa', 'left')} ${fmtNum(remaining)}`

  const run = async (n, toKey) => {
    const check = parseMoveCount(n, remaining, word)
    if (!check.ok) { setError(check.error); return }
    if (!toKey) { setError(tr('Pilih perjalanan tujuan', 'Choose the target trip')); return }
    setError('')
    setBusy(true)
    try {
      await onMove([buildMove(item, toKey, check.n)], { order, item, n: check.n, tripKey: toKey })
      setSelected([]); setCount('')
    } catch (e) {
      setError(moveErrorText(e))
    } finally {
      setBusy(false)
    }
  }
  const toggle = (i) => setSelected((s) => (s.includes(i) ? s.filter((x) => x !== i) : [...s, i]))
  const allSelected = cards.length > 0 && selected.length === cards.length
  const onKeyDown = (e) => {
    if (!['ArrowRight', 'ArrowLeft', 'ArrowDown', 'ArrowUp'].includes(e.key)) return
    const boxes = [...groupRef.current.querySelectorAll('input[type="checkbox"][data-card]')]
    const at = boxes.indexOf(document.activeElement)
    if (at < 0) return
    e.preventDefault()
    const next = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? at + 1 : at - 1
    boxes[Math.max(0, Math.min(boxes.length - 1, next))]?.focus()
  }
  const dragN = (i) => (selected.includes(i) ? selected.length : 1)
  const tripName = (key) => trips.find((t) => t.key === key)?.label || key
  const disabled = !canMove || busy || remaining <= 0

  return (
    <div role="group" aria-label={label} ref={groupRef} onKeyDown={onKeyDown} className="space-y-2">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <p className="font-medium text-slate-900">
          {fmtNum(item.qty ?? 0)} {word} {item.description}, {tr('sisa', 'left')} {fmtNum(remaining)}
          {cards.length === 0 && remaining > 0 && <span className="font-normal text-slate-600"> {tr('(tanpa kartu)', '(no cards)')}</span>}
        </p>
        {item.weightKg == null && <span className="text-xs text-amber-800">{tr('Berat belum diisi', 'Weight not filled in')}</span>}
        {cards.length > 0 && (
          <label className="inline-flex items-center gap-2 text-slate-700">
            <input type="checkbox" checked={allSelected} onChange={() => setSelected(allSelected ? [] : cards.map((c) => c.index))} />{tr('Pilih semua sisa', 'Select all remaining')}
          </label>
        )}
      </div>

      {cards.length > 0 && (
        <div className="flex flex-wrap gap-2">
          {cards.map((c) => (
            <label key={c.index} draggable={canMove && !busy}
              onDragStart={(e) => { e.dataTransfer.setData(DND_TYPE, JSON.stringify({ itemId: item.id, n: dragN(c.index) })); e.dataTransfer.effectAllowed = 'move' }}
              className={`inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-lg border px-2 text-sm select-none focus-within:ring-2 focus-within:ring-blue-500 ${selected.includes(c.index) ? 'border-blue-600 bg-blue-50 font-semibold text-blue-900' : 'border-slate-300 bg-white text-slate-800'}`}>
              <input type="checkbox" data-card className="sr-only" checked={selected.includes(c.index)} onChange={() => toggle(c.index)} aria-label={`${c.label}`} />
              {c.label}
            </label>
          ))}
        </div>
      )}

      <form onSubmit={(e) => { e.preventDefault(); run(count, tripKey) }} className="flex flex-wrap items-end gap-2">
        <label className="block">
          <span className="field-label">{tr(`Jumlah ${word}`, `Number of ${word}`)}</span>
          <input id={`${id}-n`} type="text" inputMode="numeric" value={count} onChange={(e) => setCount(e.target.value)} disabled={disabled}
            aria-invalid={Boolean(error)} aria-describedby={error ? `${id}-err` : undefined} className="input w-28" />
        </label>
        <label className="block">
          <span className="field-label">{tr('Ke perjalanan', 'To trip')}</span>
          <select value={tripKey} onChange={(e) => setTripKey(e.target.value)} disabled={disabled} className="input">
            <option value="">{tr('Pilih…', 'Choose…')}</option>
            {trips.map((t) => <option key={t.key} value={t.key}>{t.label}</option>)}
          </select>
        </label>
        <button type="submit" disabled={disabled} className="btn btn-primary btn-sm">{tr('Pindahkan', 'Move')}</button>
        {selected.length > 0 && (
          <button type="button" disabled={disabled} onClick={() => run(String(selected.length), tripKey)} className="btn btn-secondary btn-sm">
            {tr('Pindahkan terpilih', 'Move selected')} ({selected.length})
          </button>
        )}
        <button type="button" disabled={disabled} onClick={() => setCount(String(Math.floor(remaining)))} className="link text-sm">{tr('Pindahkan semua sisa', 'Move all remaining')}</button>
      </form>
      {error && <p id={`${id}-err`} role="alert" className="text-sm font-medium text-red-700">{error}</p>}
      {!canMove && blockedReason && <p className="text-xs text-slate-600">{blockedReason}</p>}

      {canMove && trips.length > 0 && cards.length > 0 && (
        <ul aria-label={tr('Lepas kartu di perjalanan', 'Drop cards on a trip')} className="flex flex-wrap gap-2">
          {trips.map((t) => (
            <li key={t.key}
              onDragOver={(e) => { if (e.dataTransfer.types.includes(DND_TYPE)) { e.preventDefault(); setDropTarget(t.key) } }}
              onDragLeave={() => setDropTarget(false)}
              onDrop={(e) => {
                e.preventDefault(); setDropTarget(false)
                try {
                  const data = JSON.parse(e.dataTransfer.getData(DND_TYPE))
                  if (data.itemId === item.id) run(String(data.n), t.key)
                } catch { /* not ours */ }
              }}
              className={`rounded-lg border border-dashed px-3 py-1.5 text-xs ${dropTarget === t.key ? 'border-blue-600 bg-blue-50 text-blue-900' : 'border-slate-300 text-slate-700'}`}>
              {dropTarget === t.key ? tr(`Lepas untuk memuat ${dragLabel(selected, word)} ke ${tripName(t.key)}`, `Drop to load ${dragLabel(selected, word)} onto ${tripName(t.key)}`) : tripName(t.key)}
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

const dragLabel = (selected, word) => `${selected.length || 1} ${word}`
