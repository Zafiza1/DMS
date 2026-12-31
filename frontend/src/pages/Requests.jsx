import { useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { listDepartments, listRequestTypes } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { EmptyView, ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import SourceBadge from '../components/SourceBadge'
import { Badge, Card, PageHeader, Pagination, PriorityBadge, StatusBadge } from '../components/ui'
import { formatDate } from '../format'
import { tr } from '../i18n'
import { CARGO_CLASSES } from '../constants'
import { planStatus, typeName } from '../labels'
import { ENTRY_ROLES, cargoGap } from './RequestModel'
import { KPI_LEAD, STATUS_TABS, defaultSort, destinationOf, filterQuery, isOverdue, isPlannable, summaryCards, tabCount } from './RequestListModel'

const priorityOptions = () => [['', tr('Semua prioritas', 'All priorities')], ['urgent', tr('Mendesak', 'Urgent')], ['high', tr('Tinggi', 'High')], ['normal', 'Normal'], ['low', tr('Rendah', 'Low')]]
const sourceOptions = () => [['', tr('Semua asal', 'All sources')], ['erp', tr('Dari ERP', 'From ERP')], ['manual', 'Manual']]
/** Filters other than the tab and search; they open the advanced panel when set. */
const ADVANCED = ['type', 'priority', 'department', 'neededFrom', 'neededTo', 'createdFrom', 'createdTo', 'cargoClass', 'inPlan', 'overdue']

/**
 * All requests in one place (SCR-02 and SCR-02a, merged 2026-12-23): summary cards, status tabs, search and filters
 * (all in the URL), then the list, where validators open a review and planners tick ready requests to plan together.
 */
export default function Requests() {
  const { can } = useAuth()
  const navigate = useNavigate()
  const canEnter = can(...ENTRY_ROLES)
  const canPlan = can('plan:build')
  const canReview = can('request:validate')
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') || 'all'
  const cursor = params.get('cursor') || ''
  const q = params.get('q') || ''
  const [search, setSearch] = useState(q)
  const [showAdvanced, setShowAdvanced] = useState(() => ADVANCED.some((k) => params.get(k)))

  // id -> code of the requests ticked for one plan; a filter change clears it, so it only holds requests still listed.
  const [selected, setSelected] = useState({})
  const setFilter = (key, value) => {
    setSelected({})
    setParams((prev) => {
      const p = new URLSearchParams(prev)
      p.delete('cursor')
      if (key === 'tab') p.delete('sort') // each tab starts with its own order
      if (value && !(key === 'tab' && value === 'all')) p.set(key, value)
      else p.delete(key)
      return p
    })
  }

  // Search as the user types (the API needs at least 2 characters).
  useEffect(() => {
    const text = search.trim()
    if (text === q || text.length === 1) return undefined
    const t = setTimeout(() => setFilter('q', text), 300)
    return () => clearTimeout(t)
  }, [search]) // only the typed text drives the URL; q/setFilter follow it

  const base = filterQuery(params)
  const listQs = new URLSearchParams(base)
  listQs.set('limit', '25')
  const sort = params.get('sort') || defaultSort(tab)
  listQs.set('sort', sort)
  const statuses = STATUS_TABS.find((t) => t.key === tab)?.statuses
  if (statuses) listQs.set('status', statuses.join(','))
  if (cursor) listQs.set('cursor', cursor)

  const list = useQuery({ queryKey: ['requests', 'list', listQs.toString()], queryFn: () => api(`/requests?${listQs}`), placeholderData: (p) => p })
  const summary = useQuery({ queryKey: ['requests', 'summary', base.toString()], queryFn: () => api(`/requests/summary?${base}`), placeholderData: (p) => p })
  const types = useQuery({ queryKey: ['request-types'], queryFn: listRequestTypes, staleTime: 300_000 })
  const departments = useQuery({ queryKey: ['departments'], queryFn: listDepartments, staleTime: 300_000 })

  const counts = summary.data?.data
  const items = list.data?.data || []
  const filtered = [...params.keys()].some((k) => k !== 'cursor')
  const notPlannable = new Set(items.filter((r) => !isPlannable(r)).map((r) => r.id))
  const selectedIds = Object.keys(selected).filter((id) => !notPlannable.has(id))
  const pageSelectable = items.filter(isPlannable)
  const showTicks = canPlan && pageSelectable.length > 0
  const allOnPage = showTicks && pageSelectable.every((r) => selected[r.id])
  const toggle = (rows, on) => setSelected((s) => {
    const next = { ...s }
    rows.forEach((r) => { if (on) next[r.id] = r.code; else delete next[r.id] })
    return next
  })
  const plan = (ids) => navigate(`/plans/new?requests=${ids.join(',')}`)
  const tick = (r) => (
    <input type="checkbox" aria-label={tr(`Pilih ${r.code}`, `Select ${r.code}`)} checked={Boolean(selected[r.id])} disabled={!isPlannable(r)} onChange={(e) => toggle([r], e.target.checked)}
      title={isPlannable(r) ? tr('Pilih untuk direncanakan bersama', 'Select to plan together') : tr('Hanya permintaan siap direncanakan yang belum masuk rencana', 'Only ready requests not yet in a plan')} />
  )
  /** The next step for this viewer: review, plan, or just open the request. */
  const action = (r) => {
    if (r.status === 'in_review' && canReview) return <Link to={`/requests/${r.id}`} aria-label={tr(`Validasi ${r.code}`, `Validate ${r.code}`)} className="btn btn-secondary btn-sm">{tr('Validasi', 'Validate')}</Link>
    if (canPlan && isPlannable(r)) return <button type="button" onClick={() => plan([r.id])} aria-label={tr(`Rencanakan ${r.code}`, `Plan ${r.code}`)} className="btn btn-primary btn-sm">{tr('Rencanakan', 'Plan')}</button>
    return null
  }
  const reset = () => { setSelected({}); setSearch(''); setParams(new URLSearchParams()) }
  const newButton = canEnter && <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />{tr('Permintaan baru', 'New request')}</Link>
  const typeList = Array.isArray(types.data) ? types.data : types.data?.data || []

  return (
    <div className={selectedIds.length ? 'pb-20' : ''}>
      <PageHeader title={tr('Semua permintaan', 'All requests')} description={tr('Pantau, tinjau dan rencanakan semua permintaan distribusi di satu tempat.', 'Monitor, review and plan all distribution requests in one place.')} actions={newButton} />

      <section aria-label={tr('Ringkasan', 'Summary')} className="mb-3 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        {summaryCards(counts).map((c, i) => (
          <button key={c.key} type="button" onClick={() => setFilter('tab', c.tab)} aria-pressed={tab === c.tab}
            className={`kpi flex flex-col items-stretch justify-start text-left transition-colors hover:border-blue-200 ${i === 0 ? KPI_LEAD : ''} ${tab === c.tab ? 'border-blue-300 ring-1 ring-blue-200' : ''}`}>
            <span className="flex items-center justify-between text-xs font-medium text-slate-500">
              {c.label}<span className={`size-2 rounded-full ${c.dot}`} aria-hidden="true" />
            </span>
            <span className="mt-0.5 block text-xl font-semibold tracking-tight text-slate-900 tabular-nums">{c.value ?? '–'}</span>
            {c.hint && <span className={`block text-xs ${c.hintTone || 'text-slate-500'}`}>{c.hint}</span>}
          </button>
        ))}
      </section>

      <Card bodyClassName="">
        <div className="flex flex-col gap-3 border-b border-line px-4 py-4 sm:px-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-base font-semibold text-slate-900">{STATUS_TABS.find((t) => t.key === tab)?.title}</h2>
              <p className="text-xs text-slate-500">{counts ? tr(`${tabCount(counts, tab)} data`, `${tabCount(counts, tab)} records`) : ' '}</p>
            </div>
            <div className="flex flex-1 flex-wrap items-center justify-end gap-2">
              <div role="group" aria-label={tr('Asal permintaan', 'Request source')} className="flex rounded-lg border border-line p-0.5">
                {sourceOptions().map(([v, label]) => (
                  <button key={v} type="button" aria-pressed={(params.get('source') || '') === v} onClick={() => setFilter('source', v)}
                    className={`rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors ${(params.get('source') || '') === v ? 'bg-blue-50 text-blue-700' : 'text-slate-500 hover:text-slate-800'}`}>{label}</button>
                ))}
              </div>
              <label className="relative min-w-56 flex-1 sm:max-w-80">
                <span className="sr-only">{tr('Cari permintaan', 'Search requests')}</span>
                <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={tr('Cari ID permintaan, pemohon, lokasi…', 'Search request ID, requester, location…')} className="input pl-9" />
              </label>
              <label>
                <span className="sr-only">{tr('Urutkan', 'Sort by')}</span>
                <select value={sort} onChange={(e) => setFilter('sort', e.target.value)} className="border px-3 py-2 text-sm">
                  <option value="created">{tr('Terbaru', 'Newest')}</option>
                  <option value="priority">{tr('Prioritas', 'Priority')}</option>
                  <option value="needed_by">{tr('Dibutuhkan terdekat', 'Needed soonest')}</option>
                </select>
              </label>
              <button type="button" className={`btn btn-secondary ${showAdvanced ? 'border-blue-300 text-blue-700' : ''}`} aria-expanded={showAdvanced} aria-controls="request-filters" onClick={() => setShowAdvanced((v) => !v)}>
                <Icon name="filter" />Filter
              </button>
              {filtered && <button type="button" className="btn btn-ghost" onClick={reset}>{tr('Atur ulang', 'Reset')}</button>}
            </div>
          </div>

          <div role="tablist" aria-label="Status" className="-mb-4 flex gap-1 overflow-x-auto">
            {STATUS_TABS.map((t) => (
              <button key={t.key} type="button" role="tab" aria-selected={tab === t.key} onClick={() => setFilter('tab', t.key)}
                className={`border-b-2 px-3 pt-1 pb-3 text-sm font-medium whitespace-nowrap transition-colors ${tab === t.key ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-800'}`}>
                {t.label}
                {counts && <span className={`ml-1.5 rounded-full px-1.5 text-[11px] tabular-nums ${tab === t.key ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500'}`}>{tabCount(counts, t.key)}</span>}
              </button>
            ))}
          </div>
        </div>

        {showAdvanced && (
          <section id="request-filters" aria-label={tr('Filter lanjutan', 'More filters')} className="grid gap-3 border-b border-line bg-canvas px-4 py-4 sm:grid-cols-2 sm:px-4 lg:grid-cols-4">
            <FilterSelect label={tr('Jenis permintaan', 'Request type')} value={params.get('type') || ''} onChange={(v) => setFilter('type', v)}
              options={[['', tr('Semua jenis', 'All types')], ...typeList.map((t) => [t.code, `${t.code} · ${typeName(t)}`])]} />
            <FilterSelect label={tr('Prioritas', 'Priority')} value={params.get('priority') || ''} onChange={(v) => setFilter('priority', v)} options={priorityOptions()} />
            <FilterSelect label={tr('Departemen', 'Department')} value={params.get('department') || ''} onChange={(v) => setFilter('department', v)}
              options={[['', tr('Semua departemen', 'All departments')], ...(departments.data || []).map((d) => [d.id, d.name])]} />
            <FilterSelect label={tr('Kelas muatan', 'Cargo class')} value={params.get('cargoClass') || ''} onChange={(v) => setFilter('cargoClass', v)} options={[['', tr('Semua kelas', 'All classes')], ...CARGO_CLASSES.map(([v, l]) => [v, l])]} />
            <FilterSelect label={tr('Perencanaan', 'Planning')} value={params.get('inPlan') || ''} onChange={(v) => setFilter('inPlan', v)}
              options={[['', tr('Semua', 'All')], ['0', tr('Belum masuk rencana', 'Not in a plan')], ['1', tr('Sudah masuk rencana', 'In a plan')]]} />
            <label className="flex items-center gap-2 self-end py-2 text-sm lg:col-span-2">
              <input type="checkbox" checked={params.get('overdue') === '1'} onChange={(e) => setFilter('overdue', e.target.checked ? '1' : '')} />{tr('Hanya yang terlambat', 'Overdue only')}
            </label>
            <DateRange label={tr('Tanggal dibutuhkan', 'Needed date')} from={params.get('neededFrom') || ''} to={params.get('neededTo') || ''}
              onFrom={(v) => setFilter('neededFrom', v)} onTo={(v) => setFilter('neededTo', v)} />
            <DateRange label={tr('Tanggal permintaan', 'Request date')} from={params.get('createdFrom') || ''} to={params.get('createdTo') || ''}
              onFrom={(v) => setFilter('createdFrom', v)} onTo={(v) => setFilter('createdTo', v)} />
          </section>
        )}

        {list.isLoading ? <div className="px-4"><LoadingState label={tr('Memuat permintaan…', 'Loading requests…')} /></div>
          : list.error && !list.data ? <ErrorState error={list.error} onRetry={() => list.refetch()} title={tr('Permintaan tidak dapat dimuat', 'Requests could not be loaded')} />
          : items.length === 0 ? (
            <EmptyView icon="inbox" title={filtered ? tr('Tidak ada permintaan yang cocok', 'No matching requests') : tr('Belum ada permintaan', 'No requests yet')}
              action={filtered ? <button type="button" className="btn btn-secondary" onClick={reset}>{tr('Atur ulang filter', 'Reset filters')}</button> : newButton}>
              {filtered ? tr('Coba kata kunci, status atau filter lain.', 'Try another keyword, status or filter.') : canEnter ? tr('Buat permintaan pertama dari pemohon untuk memulai.', 'Enter the first request from a requester to get started.') : tr('Permintaan akan muncul di sini setelah Admin Distribusi menginputnya atau ERP menariknya.', 'Requests appear here once Distribution Admin enters them or the ERP sync pulls them.')}
            </EmptyView>
          ) : (
            <>
            <ul className="divide-y divide-line md:hidden" aria-label={tr('Permintaan distribusi', 'Distribution requests')}>
              {items.map((r) => {
                const dest = destinationOf(r)
                return (
                  <li key={r.id} className={`flex items-start ${selected[r.id] ? 'bg-blue-50/60' : ''}`}>
                    {showTicks && <span className="pt-4 pl-4">{tick(r)}</span>}
                    <div className="min-w-0 flex-1">
                    <Link to={`/requests/${r.id}`} className="block px-4 py-3.5 hover:bg-canvas">
                      <div className="flex items-start justify-between gap-3">
                        <span className="flex items-center gap-2"><span className="font-mono text-sm font-semibold text-slate-900">{r.code}</span><SourceBadge source={r.source} /></span>
                        <StatusBadge status={r.status} />
                      </div>
                      <p className="mt-1 truncate text-sm text-slate-700">
                        {r.type?.code && <span className="mr-1.5 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">{r.type.code}</span>}
                        {typeName(r.type)}{dest ? ` · ${dest}` : ''}
                      </p>
                      <div className="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span className="truncate">{r.requesterName || r.requester?.name || '—'}</span>
                        <span>{tr('Dibutuhkan', 'Needed')} {r.neededBy ? formatDate(r.neededBy) : '—'}</span>
                        <PriorityBadge priority={r.priority} />
                        {isOverdue(r) && <Badge tone="red">{tr('Terlambat', 'Overdue')}</Badge>}
                      </div>
                    </Link>
                    {action(r) && <div className="px-4 pb-3.5">{action(r)}</div>}
                    </div>
                  </li>
                )
              })}
            </ul>
            <TableColumns id="requests" className="hidden md:block">
              <table className="table">
                <caption className="sr-only">{tr('Permintaan distribusi', 'Distribution requests')}</caption>
                <thead>
                  <tr>
                    {showTicks && (
                      <th scope="col" className="w-10">
                        <input type="checkbox" aria-label={tr('Pilih semua permintaan yang bisa direncanakan di halaman ini', 'Select all plannable requests on this page')} checked={allOnPage} onChange={(e) => toggle(pageSelectable, e.target.checked)} />
                      </th>
                    )}
                    <th scope="col">{tr('Kode permintaan', 'Request ID')}</th><th scope="col">{tr('Pemohon', 'Requester')}</th><th scope="col">{tr('Jenis', 'Type')}</th><th scope="col">{tr('Tujuan', 'Destination')}</th>
                    <th scope="col">{tr('Dibutuhkan', 'Needed by')}</th><th scope="col">{tr('Prioritas', 'Priority')}</th><th scope="col">Status</th><th scope="col"><span className="sr-only">{tr('Aksi', 'Action')}</span></th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((r) => {
                    const gaps = ['draft', 'revision', 'in_review'].includes(r.status) ? cargoGap(r) : []
                    const dest = destinationOf(r)
                    return (
                      <tr key={r.id} data-testid="request-row" className={selected[r.id] ? 'bg-blue-50/60' : ''}>
                        {showTicks && <td>{tick(r)}</td>}
                        <td>
                          <div className="flex items-center gap-2">
                            <Link to={`/requests/${r.id}`} className="font-mono text-sm font-semibold whitespace-nowrap text-slate-900 hover:text-blue-700">{r.code}</Link>
                            <SourceBadge source={r.source} />
                          </div>
                          {gaps.length > 0 && <p className="text-xs text-amber-700">{tr('Belum lengkap', 'Incomplete')}: {gaps.join(', ')}</p>}
                        </td>
                        <td>
                          <p className="whitespace-nowrap text-slate-800">{r.requesterName || r.requester?.name || '—'}</p>
                          {r.department && <p className="text-xs text-slate-500">{r.department}</p>}
                        </td>
                        <td>
                          {r.type?.code && <span className="mr-1.5 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">{r.type.code}</span>}
                          <span className="text-slate-700">{typeName(r.type)}</span>
                        </td>
                        <td className="max-w-48">
                          {dest ? <p className="truncate text-slate-700" title={dest}>{dest}</p> : <span className="text-slate-500">—</span>}
                        </td>
                        <td className={`whitespace-nowrap ${isOverdue(r) ? 'font-medium text-red-700' : 'text-slate-700'}`}>
                          {r.neededBy ? formatDate(r.neededBy) : '—'}
                          {isOverdue(r) && <p className="text-xs">{tr('Terlambat', 'Overdue')}</p>}
                        </td>
                        <td>
                          <PriorityBadge priority={r.priority} />
                          {r.urgentReason && <p className="mt-0.5 max-w-40 truncate text-xs text-red-700" title={r.urgentReason}>{r.urgentReason}</p>}
                        </td>
                        <td>
                          <StatusBadge status={r.status} />
                          {r.linkedPlan && <p className="mt-0.5 text-xs text-slate-500"><span className="font-mono">{r.linkedPlan.code}</span> · {planStatus(r.linkedPlan.status).label}</p>}
                        </td>
                        <td className="text-right whitespace-nowrap">
                          <span className="inline-flex items-center gap-3">
                          {action(r)}
                          <Link to={`/requests/${r.id}`} className="inline-flex items-center gap-1 text-sm font-medium whitespace-nowrap text-blue-600 hover:text-blue-800" aria-label={tr(`Lihat detail ${r.code}`, `View details ${r.code}`)}>
                            Detail<Icon name="arrowRight" className="size-3.5" />
                          </Link>
                          </span>
                        </td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </TableColumns>
            </>
          )}
        <Pagination meta={list.data?.meta} onGo={(c) => setParams((prev) => { const p = new URLSearchParams(prev); if (c) p.set('cursor', c); else p.delete('cursor'); return p })} />
      </Card>

      {canPlan && selectedIds.length > 0 && (
        <div className="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 shadow-lg backdrop-blur lg:left-[var(--sidebar-width)]">
          <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:px-4 lg:px-8">
            <p className="text-sm text-slate-700">
              <span className="font-semibold">{selectedIds.length} {tr('dipilih', 'selected')}</span>
              <span className="ml-2 hidden font-mono text-xs text-slate-500 sm:inline">{selectedIds.map((id) => selected[id]).join(', ')}</span>
            </p>
            <div className="ml-auto flex gap-2">
              <button type="button" onClick={() => setSelected({})} className="btn btn-secondary">{tr('Hapus pilihan', 'Clear selection')}</button>
              <button type="button" onClick={() => plan(selectedIds)} className="btn btn-primary"><Icon name="clipboard" />{tr('Rencanakan yang dipilih', 'Plan selected')} ({selectedIds.length})</button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

function FilterSelect({ label, value, onChange, options }) {
  return (
    <label className="flex flex-col gap-1 text-sm">
      <span className="text-xs font-medium text-slate-500">{label}</span>
      <select value={value} onChange={(e) => onChange(e.target.value)} className="border px-3 py-2">
        {options.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
      </select>
    </label>
  )
}

function DateRange({ label, from, to, onFrom, onTo }) {
  return (
    <fieldset className="flex flex-col gap-1 text-sm sm:col-span-1 lg:col-span-2">
      <legend className="mb-1 text-xs font-medium text-slate-500">{label}</legend>
      <div className="flex items-center gap-2">
        <input type="date" value={from} max={to || undefined} onChange={(e) => onFrom(e.target.value)} aria-label={tr(`${label} dari`, `${label} from`)} className="input" />
        <span className="text-slate-500">–</span>
        <input type="date" value={to} min={from || undefined} onChange={(e) => onTo(e.target.value)} aria-label={tr(`${label} sampai`, `${label} to`)} className="input" />
      </div>
    </fieldset>
  )
}
