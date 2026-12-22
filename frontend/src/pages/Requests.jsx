import { useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { listDepartments, listRequestTypes } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import { EmptyView, ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Badge, Card, PageHeader, Pagination, PriorityBadge, StatusBadge } from '../components/ui'
import { formatDate } from '../format'
import { tr } from '../i18n'
import { ENTRY_ROLES, cargoGap, originInfo } from './RequestModel'
import { KPI_LEAD, STATUS_TABS, destinationOf, filterQuery, summaryCards, tabCount } from './RequestListModel'

const priorityOptions = () => [['', tr('Semua prioritas', 'All priorities')], ['urgent', 'Urgent'], ['high', tr('Tinggi', 'High')], ['normal', 'Normal'], ['low', tr('Rendah', 'Low')]]
const sourceOptions = () => [['', tr('Semua asal', 'All sources')], ['manual', 'Manual'], ['erp', 'ERP']]
/** Filters other than the tab and search; they open the advanced panel when set. */
const ADVANCED = ['type', 'priority', 'source', 'department', 'neededFrom', 'neededTo', 'createdFrom', 'createdTo']

/** SCR-02a Requests: summary cards, status tabs, search and filters (all in the URL), then the list. */
export default function Requests() {
  const { can } = useAuth()
  const canEnter = can(...ENTRY_ROLES)
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') || 'all'
  const cursor = params.get('cursor') || ''
  const q = params.get('q') || ''
  const [search, setSearch] = useState(q)
  const [showAdvanced, setShowAdvanced] = useState(() => ADVANCED.some((k) => params.get(k)))

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    if (value && !(key === 'tab' && value === 'all')) p.set(key, value)
    else p.delete(key)
    return p
  })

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
  listQs.set('sort', 'created')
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
  const reset = () => { setSearch(''); setParams(new URLSearchParams()) }
  const newButton = canEnter && <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />{tr('Request baru', 'New request')}</Link>
  const typeList = Array.isArray(types.data) ? types.data : types.data?.data || []

  return (
    <div>
      <PageHeader title={tr('Request', 'Requests')} description={tr('Kelola dan pantau semua request distribusi.', 'Manage and monitor all distribution requests.')} actions={newButton} />

      <section aria-label={tr('Ringkasan', 'Summary')} className="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        {summaryCards(counts).map((c, i) => (
          <button key={c.key} type="button" onClick={() => setFilter('tab', c.tab)} aria-pressed={tab === c.tab}
            className={`kpi flex flex-col items-stretch justify-start text-left transition-colors hover:border-blue-200 ${i === 0 ? KPI_LEAD : ''} ${tab === c.tab ? 'border-blue-300 ring-1 ring-blue-200' : ''}`}>
            <span className="flex items-center justify-between text-xs font-medium text-slate-500">
              {c.label}<span className={`size-2 rounded-full ${c.dot}`} aria-hidden="true" />
            </span>
            <span className="mt-2 block text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{c.value ?? '–'}</span>
            {c.hint && <span className={`mt-1 block text-xs ${c.hintTone || 'text-slate-500'}`}>{c.hint}</span>}
          </button>
        ))}
      </section>

      <Card bodyClassName="">
        <div className="flex flex-col gap-3 border-b border-line px-4 py-4 sm:px-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-base font-semibold text-slate-900">{STATUS_TABS.find((t) => t.key === tab)?.title}</h2>
              <p className="text-xs text-slate-500">{counts ? tr(`${tabCount(counts, tab)} data`, `${tabCount(counts, tab)} records`) : ' '}</p>
            </div>
            <div className="flex flex-1 flex-wrap items-center justify-end gap-2">
              <label className="relative min-w-56 flex-1 sm:max-w-80">
                <span className="sr-only">{tr('Cari request', 'Search requests')}</span>
                <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={tr('Cari ID request, pemohon, lokasi…', 'Search request ID, requester, location…')} className="input pl-9" />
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
          <section id="request-filters" aria-label={tr('Filter lanjutan', 'More filters')} className="grid gap-3 border-b border-line bg-canvas px-4 py-4 sm:grid-cols-2 sm:px-5 lg:grid-cols-4">
            <FilterSelect label={tr('Jenis request', 'Request type')} value={params.get('type') || ''} onChange={(v) => setFilter('type', v)}
              options={[['', tr('Semua jenis', 'All types')], ...typeList.map((t) => [t.code, `${t.code} · ${t.name}`])]} />
            <FilterSelect label={tr('Prioritas', 'Priority')} value={params.get('priority') || ''} onChange={(v) => setFilter('priority', v)} options={priorityOptions()} />
            <FilterSelect label={tr('Departemen', 'Department')} value={params.get('department') || ''} onChange={(v) => setFilter('department', v)}
              options={[['', tr('Semua departemen', 'All departments')], ...(departments.data || []).map((d) => [d.id, d.name])]} />
            <FilterSelect label={tr('Asal', 'Source')} value={params.get('source') || ''} onChange={(v) => setFilter('source', v)} options={sourceOptions()} />
            <DateRange label={tr('Tanggal dibutuhkan', 'Needed date')} from={params.get('neededFrom') || ''} to={params.get('neededTo') || ''}
              onFrom={(v) => setFilter('neededFrom', v)} onTo={(v) => setFilter('neededTo', v)} />
            <DateRange label={tr('Tanggal request', 'Request date')} from={params.get('createdFrom') || ''} to={params.get('createdTo') || ''}
              onFrom={(v) => setFilter('createdFrom', v)} onTo={(v) => setFilter('createdTo', v)} />
          </section>
        )}

        {list.isLoading ? <div className="px-5"><LoadingState label={tr('Memuat request…', 'Loading requests…')} /></div>
          : list.error && !list.data ? <ErrorState error={list.error} onRetry={() => list.refetch()} title={tr('Request tidak dapat dimuat', 'Requests could not be loaded')} />
          : items.length === 0 ? (
            <EmptyView icon="inbox" title={filtered ? tr('Tidak ada request yang cocok', 'No matching requests') : tr('Belum ada request', 'No requests yet')}
              action={filtered ? <button type="button" className="btn btn-secondary" onClick={reset}>{tr('Atur ulang filter', 'Reset filters')}</button> : newButton}>
              {filtered ? tr('Coba kata kunci, status atau filter lain.', 'Try another keyword, status or filter.') : canEnter ? tr('Input permintaan pertama dari pemohon untuk memulai.', 'Enter the first request from a requester to get started.') : tr('Request akan muncul di sini setelah Admin Distribusi menginputnya atau ERP menariknya.', 'Requests appear here once Distribution Admin enters them or the ERP sync pulls them.')}
            </EmptyView>
          ) : (
            <>
            <ul className="divide-y divide-line md:hidden" aria-label={tr('Request distribusi', 'Distribution requests')}>
              {items.map((r) => {
                const dest = destinationOf(r)
                return (
                  <li key={r.id}>
                    <Link to={`/requests/${r.id}`} className="block px-4 py-3.5 hover:bg-canvas">
                      <div className="flex items-start justify-between gap-3">
                        <span className="font-mono text-sm font-semibold text-slate-900">{r.code}</span>
                        <StatusBadge status={r.status} />
                      </div>
                      <p className="mt-1 truncate text-sm text-slate-700">
                        {r.type?.code && <span className="mr-1.5 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">{r.type.code}</span>}
                        {r.type?.name}{dest ? ` · ${dest}` : ''}
                      </p>
                      <div className="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span className="truncate">{r.requesterName || r.requester?.name || '—'}</span>
                        <span>{tr('Dibutuhkan', 'Needed')} {r.neededBy ? formatDate(r.neededBy) : '—'}</span>
                        <PriorityBadge priority={r.priority} />
                      </div>
                    </Link>
                  </li>
                )
              })}
            </ul>
            <div className="relative hidden overflow-x-auto md:block">
              <table className="table">
                <caption className="sr-only">{tr('Request distribusi', 'Distribution requests')}</caption>
                <thead>
                  <tr>
                    <th scope="col">Request ID</th><th scope="col">{tr('Pemohon', 'Requester')}</th><th scope="col">{tr('Jenis', 'Type')}</th><th scope="col">{tr('Tujuan', 'Destination')}</th>
                    <th scope="col">{tr('Dibutuhkan', 'Needed by')}</th><th scope="col">{tr('Prioritas', 'Priority')}</th><th scope="col">Status</th><th scope="col"><span className="sr-only">{tr('Aksi', 'Action')}</span></th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((r) => {
                    const o = originInfo(r.source)
                    const gaps = ['draft', 'revision'].includes(r.status) ? cargoGap(r) : []
                    const dest = destinationOf(r)
                    return (
                      <tr key={r.id}>
                        <td>
                          <div className="flex items-center gap-2">
                            <Link to={`/requests/${r.id}`} className="font-mono text-sm font-semibold whitespace-nowrap text-slate-900 hover:text-blue-700">{r.code}</Link>
                            {r.source === 'erp' && <Badge tone={o.tone} title={o.hint}>{o.label}</Badge>}
                          </div>
                          {gaps.length > 0 && <p className="text-xs text-amber-700">{tr('Belum lengkap', 'Incomplete')}: {gaps.join(', ')}</p>}
                        </td>
                        <td>
                          <p className="whitespace-nowrap text-slate-800">{r.requesterName || r.requester?.name || '—'}</p>
                          {r.department && <p className="text-xs text-slate-500">{r.department}</p>}
                        </td>
                        <td>
                          {r.type?.code && <span className="mr-1.5 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">{r.type.code}</span>}
                          <span className="text-slate-700">{r.type?.name}</span>
                        </td>
                        <td className="max-w-48">
                          {dest ? <p className="truncate text-slate-700" title={dest}>{dest}</p> : <span className="text-slate-500">—</span>}
                        </td>
                        <td className="whitespace-nowrap text-slate-700">{r.neededBy ? formatDate(r.neededBy) : '—'}</td>
                        <td><PriorityBadge priority={r.priority} /></td>
                        <td><StatusBadge status={r.status} /></td>
                        <td className="text-right">
                          <Link to={`/requests/${r.id}`} className="inline-flex items-center gap-1 text-sm font-medium whitespace-nowrap text-blue-600 hover:text-blue-800" aria-label={tr(`Lihat detail ${r.code}`, `View details ${r.code}`)}>
                            Detail<Icon name="arrowRight" className="size-3.5" />
                          </Link>
                        </td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
            </>
          )}
        <Pagination meta={list.data?.meta} onGo={(c) => setParams((prev) => { const p = new URLSearchParams(prev); if (c) p.set('cursor', c); else p.delete('cursor'); return p })} />
      </Card>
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
