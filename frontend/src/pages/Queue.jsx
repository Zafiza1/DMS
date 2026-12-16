import { useQuery } from '@tanstack/react-query'
import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Badge, Card, EmptyState, PageHeader, Pagination, PriorityBadge, StatusBadge } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { formatDateTime } from '../format'
import { planStatus, priority as priorityInfo } from '../labels'
import { DEFAULTS, PRIORITIES, age, isOverdue, isPlannable, queueQuery } from './QueueModel'
import { cargoGap, originInfo } from './RequestModel'

/**
 * SCR-02 Antrean request (T-030, T-078, FR-009/010). Filters live in the URL so a view can be shared and survives
 * reload. Data: GET /requests (T-029, T-057): status, source, department, needed range, text search, cursor pages.
 */

const STATUS_OPTIONS = [
  ['in_review,validated', 'Antrean aktif'],
  ['in_review', 'Menunggu validasi'],
  ['validated', 'Siap direncanakan'],
  ['draft', 'Draf'],
  ['revision', 'Perlu revisi'],
  ['planned', 'Direncanakan'],
  ['', 'Semua status'],
]
const SOURCE_OPTIONS = [['', 'Semua asal'], ['manual', 'Manual'], ['erp', 'ERP']]

/** Origin badge: keyed in by Admin Distribusi (manual) or pulled from ERP. */
function OriginBadge({ source }) {
  const o = originInfo(source)
  return <Badge tone={o.tone} title={o.hint}>{o.label}</Badge>
}

/** A draft or request in review that still lacks cargo dimensions says so in the list. */
function Gaps({ r }) {
  const gaps = r.status === 'draft' || r.status === 'in_review' ? cargoGap(r) : []
  if (!gaps.length) return null
  return <p className="mt-0.5 text-xs text-amber-700">Belum lengkap: {gaps.join(', ')}</p>
}

export default function Queue() {
  const [params, setParams] = useSearchParams()
  const navigate = useNavigate()
  const { hasRole } = useAuth()
  const canPlan = hasRole('supervisor', 'manager')
  const canReview = hasRole('supervisor', 'manager')
  // id -> code. Cleared when a filter changes, because the selection must describe requests still visible and plannable.
  const [selected, setSelected] = useState({})
  const urlQ = params.get('q') || ''
  const [text, setText] = useState(urlQ)
  // Keep the search box in step with the URL when it changes for another reason (Back/Forward, a link);
  // `appliedQ` is what this page wrote itself, so its own delayed writes never overwrite what is being typed.
  const [seenUrlQ, setSeenUrlQ] = useState(urlQ)
  const [appliedQ, setAppliedQ] = useState(urlQ)
  if (urlQ !== seenUrlQ) {
    setSeenUrlQ(urlQ)
    if (urlQ !== appliedQ) {
      setAppliedQ(urlQ)
      setText(urlQ)
    }
  }

  const value = (key) => (params.has(key) ? params.get(key) : (DEFAULTS[key] ?? ''))

  /** Changing a filter returns to the first page and clears the selection; typed filters replace the history entry. */
  const setFilter = (key, next, { replace = false } = {}) => {
    setSelected({})
    setParams((prev) => {
      const p = new URLSearchParams(prev)
      p.delete('cursor')
      if (next === '' || next === false || next == null) {
        if (key in DEFAULTS) p.set(key, '')
        else p.delete(key)
      } else {
        p.set(key, next === true ? '1' : next)
      }
      return p
    }, { replace })
  }

  // The search waits for typing to settle; one character is too short (API: 2+), so it clears the filter.
  const typingTimer = useRef(null)
  useEffect(() => () => clearTimeout(typingTimer.current), [])
  const typeText = (next) => {
    setText(next)
    clearTimeout(typingTimer.current)
    typingTimer.current = setTimeout(() => {
      const trimmed = next.trim()
      const applied = trimmed.length >= 2 ? trimmed : ''
      setAppliedQ(applied)
      if (applied !== (params.get('q') || '')) setFilter('q', applied, { replace: true })
    }, 400)
  }
  const textTooShort = text.trim().length === 1

  const query = queueQuery(params)
  const result = useQuery({
    queryKey: ['requests', 'queue', query],
    queryFn: () => api(`/requests?${query}`),
    placeholderData: (previous) => previous,
    retry: (count, err) => !err?.status && count < 2, // retry network failures only, never 4xx/5xx
  })
  const { data, isLoading, isFetching, error } = result
  const { data: types } = useQuery({ queryKey: ['request-types'], queryFn: () => api('/request-types'), staleTime: 300000 })

  const rows = useMemo(() => data?.data || [], [data])
  const unplannableInView = new Set(rows.filter((r) => !isPlannable(r)).map((r) => r.id))
  const selectedIds = Object.keys(selected).filter((id) => !unplannableInView.has(id))
  const statusKnown = STATUS_OPTIONS.some(([v]) => v === value('status'))
  const priorities = value('priority') ? value('priority').split(',') : []

  const togglePriority = (p) => {
    const next = priorities.includes(p) ? priorities.filter((x) => x !== p) : [...priorities, p]
    setFilter('priority', PRIORITIES.filter((x) => next.includes(x)).join(','))
  }
  const toggleRow = (r) => setSelected((s) => {
    const next = { ...s }
    if (next[r.id]) delete next[r.id]
    else next[r.id] = r.code
    return next
  })
  const pageSelectable = rows.filter(isPlannable)
  const allOnPage = pageSelectable.length > 0 && pageSelectable.every((r) => selected[r.id])
  const togglePage = () => setSelected((s) => {
    const next = { ...s }
    pageSelectable.forEach((r) => { if (allOnPage) delete next[r.id]; else next[r.id] = r.code })
    return next
  })
  const plan = (ids) => navigate(`/plans/new?requests=${ids.join(',')}`)
  const goTo = (cursor) => {
    const p = new URLSearchParams(params)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    setParams(p)
  }
  const reset = () => {
    clearTimeout(typingTimer.current)
    setText('')
    setAppliedQ('')
    setSelected({})
    setParams(new URLSearchParams())
  }

  const moreActive = ['type', 'department', 'neededFrom', 'neededTo', 'cargoClass', 'inPlan', 'overdue'].filter((k) => params.get(k)).length
  const typeName = Object.fromEntries((types || []).map((t) => [t.code, t.name]))
  const reviewLink = (r) => (r.status === 'in_review' && canReview
    ? <Link to={`/requests/${r.id}`} aria-label={`Validasi ${r.code}`} className="btn btn-secondary btn-sm">Validasi</Link> : null)
  const planButton = (r) => (canPlan && isPlannable(r)
    ? <button type="button" onClick={() => plan([r.id])} aria-label={`Rencanakan ${r.code}`} className="btn btn-primary btn-sm">Rencanakan</button> : null)

  return (
    <div className={selectedIds.length ? 'pb-20' : ''}>
      <PageHeader
        title="Antrean request"
        description={canPlan
          ? 'Request yang menunggu Distribusi. Validasi yang masih ditinjau, lalu pilih request yang siap dan rencanakan menjadi perjalanan.'
          : 'Semua request yang dapat Anda lihat. Filter tersimpan di alamat halaman sehingga bisa dibagikan.'}
      />

      <Card className="mb-4" bodyClassName="p-4">
        <section aria-label="Filter" className="space-y-4">
          <div className="flex flex-wrap items-end gap-3">
            <label className="flex min-w-44 flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Tampilkan</span>
              <select value={value('status')} onChange={(e) => setFilter('status', e.target.value)} className="border px-3 py-2">
                {STATUS_OPTIONS.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
                {!statusKnown && <option value={value('status')}>Kustom: {value('status')}</option>}
              </select>
            </label>
            <label className="flex min-w-36 flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Asal</span>
              <select value={value('source')} onChange={(e) => setFilter('source', e.target.value)} className="border px-3 py-2">
                {SOURCE_OPTIONS.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
              </select>
            </label>
            <label className="flex min-w-56 flex-1 flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Cari</span>
              <span className="relative">
                <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input value={text} onChange={(e) => typeText(e.target.value)} placeholder="Kode, nomor referensi, pemohon, atau lokasi" maxLength={100}
                  aria-describedby={textTooShort ? 'q-hint' : undefined} className="w-full border py-2 pr-3 pl-9" />
              </span>
              {textTooShort && <span id="q-hint" className="text-xs text-amber-700">Ketik minimal 2 karakter</span>}
            </label>
            <label className="flex flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Urutkan</span>
              <select value={value('sort')} onChange={(e) => setFilter('sort', e.target.value)} className="border px-3 py-2">
                <option value="priority">Prioritas</option>
                <option value="needed_by">Dibutuhkan (terdekat)</option>
                <option value="created">Terbaru</option>
              </select>
            </label>
            <div className="flex flex-col gap-1 text-sm">
              <span className="text-xs font-medium text-slate-500">Prioritas</span>
              <div className="flex flex-wrap gap-1">
                {PRIORITIES.map((p) => (
                  <button key={p} type="button" aria-pressed={priorities.includes(p)} onClick={() => togglePriority(p)}
                    className={`rounded-full border px-3 py-1.5 text-xs font-medium transition-colors ${priorities.includes(p) ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'}`}>
                    {priorityInfo(p).label}
                  </button>
                ))}
              </div>
            </div>
          </div>

          <details className="group" open={moreActive > 0 || undefined}>
            <summary className="inline-flex items-center gap-1 text-sm font-medium text-slate-600 select-none hover:text-slate-900">
              <Icon name="chevronRight" className="size-4 transition-transform group-open:rotate-90" />
              Filter lain{moreActive > 0 && <Badge tone="blue">{moreActive} aktif</Badge>}
            </summary>
            <div className="mt-3 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Jenis request</span>
                <select value={value('type')} onChange={(e) => setFilter('type', e.target.value)} className="border px-3 py-2">
                  <option value="">Semua jenis</option>
                  {(types || []).map((t) => <option key={t.id} value={t.code}>{t.name}</option>)}
                </select>
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Kode departemen</span>
                <input value={value('department')} onChange={(e) => setFilter('department', e.target.value.toUpperCase(), { replace: true })} placeholder="Mis. SALES" maxLength={60} className="border px-3 py-2" />
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Kelas muatan</span>
                <select value={value('cargoClass')} onChange={(e) => setFilter('cargoClass', e.target.value)} className="border px-3 py-2">
                  <option value="">Semua kelas</option>
                  {CARGO_CLASSES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Perencanaan</span>
                <select value={value('inPlan')} onChange={(e) => setFilter('inPlan', e.target.value)} className="border px-3 py-2">
                  <option value="">Semua</option>
                  <option value="0">Belum masuk rencana</option>
                  <option value="1">Sudah masuk rencana</option>
                </select>
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Dibutuhkan dari</span>
                <input type="date" value={value('neededFrom')} onChange={(e) => setFilter('neededFrom', e.target.value)} className="border px-3 py-2" />
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs font-medium text-slate-500">Dibutuhkan sampai</span>
                <input type="date" value={value('neededTo')} onChange={(e) => setFilter('neededTo', e.target.value)} className="border px-3 py-2" />
              </label>
              <div className="flex items-center sm:col-span-2">
                <label className="flex items-center gap-2">
                  <input type="checkbox" checked={value('overdue') === '1'} onChange={(e) => setFilter('overdue', e.target.checked)} /> Hanya yang terlambat
                </label>
              </div>
            </div>
          </details>
          <div className="flex justify-end border-t border-slate-100 pt-3">
            <button type="button" onClick={reset} className="btn btn-ghost btn-sm"><Icon name="refresh" className="size-3.5" />Atur ulang filter</button>
          </div>
        </section>
      </Card>

      <p aria-live="polite" className="sr-only">
        {isLoading ? 'Memuat request' : `${rows.length} request ditampilkan${data?.meta?.next_cursor ? ', ada halaman berikutnya' : ''}`}
      </p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><LoadingState label="Memuat request…" /></div>
          : error && !data ? <ErrorState error={error} title="Antrean tidak dapat dimuat" onRetry={() => result.refetch()} />
          : rows.length === 0 ? (
            <EmptyState icon="queue" title="Tidak ada request" action={<button type="button" onClick={reset} className="btn btn-secondary">Atur ulang filter</button>}>
              Tidak ada request yang cocok dengan filter ini. Coba status lain atau atur ulang filter.
            </EmptyState>
          ) : (
            <>
              <ul aria-label="Request" className="divide-y divide-slate-100 md:hidden">
                {rows.map((r) => {
                  const overdue = isOverdue(r)
                  return (
                    <li key={r.id} className={`flex gap-3 px-4 py-4 ${selected[r.id] ? 'bg-blue-50/60' : ''}`}>
                      {canPlan && (
                        <input type="checkbox" className="mt-1" aria-label={`Pilih ${r.code}`} checked={Boolean(selected[r.id])} disabled={!isPlannable(r)} onChange={() => toggleRow(r)} />
                      )}
                      <div className="min-w-0 flex-1 space-y-2">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <Link to={`/requests/${r.id}`} className="link font-mono">{r.code}</Link>
                          <span className="flex items-center gap-1"><OriginBadge source={r.source} /><StatusBadge status={r.status} /></span>
                        </div>
                        <p className="text-xs text-slate-500">{typeName[r.type?.code] || r.type?.code} · {r.department} · menunggu {age(r.submittedAt || r.createdAt)}</p>
                        <div className="flex flex-wrap items-center gap-2 text-xs">
                          <PriorityBadge priority={r.priority} />
                          <span className={overdue ? 'font-medium text-red-700' : 'text-slate-600'}>Dibutuhkan {formatDateTime(r.neededBy)}</span>
                          {overdue && <Badge tone="red">Terlambat</Badge>}
                        </div>
                        {r.urgentReason && <p className="text-xs text-red-700">Urgent: {r.urgentReason}</p>}
                        <Gaps r={r} />
                        {r.linkedPlan && <p className="text-xs text-slate-600">Di rencana <span className="font-mono">{r.linkedPlan.code}</span> ({planStatus(r.linkedPlan.status).label})</p>}
                        <div className="flex gap-2">{reviewLink(r)}{planButton(r)}</div>
                      </div>
                    </li>
                  )
                })}
              </ul>
              <div className="relative hidden overflow-x-auto md:block">
                <table className="table">
                  <caption className="sr-only">Request distribusi sesuai filter</caption>
                  <thead>
                    <tr>
                      {canPlan && (
                        <th scope="col" className="w-10">
                          <input type="checkbox" aria-label="Pilih semua request yang bisa direncanakan di halaman ini" checked={allOnPage} disabled={pageSelectable.length === 0} onChange={togglePage} />
                        </th>
                      )}
                      <th scope="col">Request</th>
                      <th scope="col">Asal</th>
                      <th scope="col">Prioritas</th>
                      <th scope="col">Dibutuhkan</th>
                      <th scope="col">Status</th>
                      <th scope="col">Rencana</th>
                      <th scope="col" className="text-right">Menunggu</th>
                      <th scope="col" className="text-right"><span className="sr-only">Tindakan</span></th>
                    </tr>
                  </thead>
                  <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
                    {rows.map((r) => {
                      const overdue = isOverdue(r)
                      return (
                        <tr key={r.id} data-testid="queue-row" className={selected[r.id] ? 'bg-blue-50/60' : ''}>
                          {canPlan && (
                            <td>
                              <input type="checkbox" aria-label={`Pilih ${r.code}`} checked={Boolean(selected[r.id])} disabled={!isPlannable(r)} onChange={() => toggleRow(r)}
                                title={isPlannable(r) ? 'Pilih untuk direncanakan bersama' : 'Hanya request tervalidasi yang belum masuk rencana yang bisa dipilih'} />
                            </td>
                          )}
                          <td>
                            <Link to={`/requests/${r.id}`} className="link font-mono">{r.code}</Link>
                            <p className="text-xs text-slate-500">{typeName[r.type?.code] || r.type?.code} · {r.department}</p>
                            <Gaps r={r} />
                          </td>
                          <td><OriginBadge source={r.source} /></td>
                          <td>
                            <PriorityBadge priority={r.priority} />
                            {r.requestedPriority && r.requestedPriority !== r.priority && (
                              <p className="mt-0.5 text-xs text-slate-500" title="Prioritas yang diminta pemohon">diminta: {priorityInfo(r.requestedPriority).label}</p>
                            )}
                            {r.urgentReason && <p className="mt-0.5 max-w-48 truncate text-xs text-red-700" title={r.urgentReason}>{r.urgentReason}</p>}
                          </td>
                          <td className={overdue ? 'font-medium text-red-700' : 'text-slate-700'}>
                            {formatDateTime(r.neededBy)}
                            {overdue && <p><Badge tone="red">Terlambat</Badge></p>}
                          </td>
                          <td><StatusBadge status={r.status} /></td>
                          <td>
                            {r.linkedPlan
                              ? <span className="text-sm"><span className="font-mono">{r.linkedPlan.code}</span><span className="block text-xs text-slate-500">{planStatus(r.linkedPlan.status).label}</span></span>
                              : <span className="text-slate-400">—</span>}
                          </td>
                          <td className="text-right text-slate-500" title="Waktu sejak request diajukan">{age(r.submittedAt || r.createdAt)}</td>
                          <td className="text-right whitespace-nowrap">{reviewLink(r)}{planButton(r)}</td>
                        </tr>
                      )
                    })}
                  </tbody>
                </table>
              </div>
            </>
          )}
        <Pagination meta={data?.meta} onGo={goTo} />
      </Card>

      {canPlan && selectedIds.length > 0 && (
        <div className="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 shadow-lg backdrop-blur lg:left-64">
          <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <p className="text-sm text-slate-700">
              <span className="font-semibold">{selectedIds.length} dipilih</span>{' '}
              <span className="ml-2 hidden font-mono text-xs text-slate-500 sm:inline">{selectedIds.map((id) => selected[id]).join(', ')}</span>
            </p>
            <div className="ml-auto flex gap-2">
              <button type="button" onClick={() => setSelected({})} className="btn btn-secondary">Hapus pilihan</button>
              <button type="button" onClick={() => plan(selectedIds)} className="btn btn-primary">
                <Icon name="clipboard" />Rencanakan yang dipilih ({selectedIds.length})
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
