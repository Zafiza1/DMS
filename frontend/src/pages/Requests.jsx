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
import { ENTRY_ROLES, cargoGap, originInfo } from './RequestModel'
import { STATUS_TABS, destinationOf, filterQuery, summaryCards, tabCount } from './RequestListModel'

const PRIORITY_OPTIONS = [['', 'Semua prioritas'], ['urgent', 'Urgent'], ['high', 'Tinggi'], ['normal', 'Normal'], ['low', 'Rendah']]
const SOURCE_OPTIONS = [['', 'Semua asal'], ['manual', 'Manual'], ['erp', 'ERP']]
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
  const newButton = canEnter && <Link to="/requests/new" className="btn btn-primary"><Icon name="plus" />New request</Link>
  const typeList = Array.isArray(types.data) ? types.data : types.data?.data || []

  return (
    <div>
      <PageHeader title="Requests" description="Kelola dan pantau semua request distribusi." actions={newButton} />

      <section aria-label="Ringkasan" className="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        {summaryCards(counts).map((c) => (
          <button key={c.key} type="button" onClick={() => setFilter('tab', c.tab)} aria-pressed={tab === c.tab}
            className={`kpi flex flex-col items-stretch justify-start text-left transition-colors hover:border-blue-200 ${tab === c.tab ? 'border-blue-300 ring-1 ring-blue-200' : ''}`}>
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
              <h2 className="text-base font-semibold text-slate-900">{STATUS_TABS.find((t) => t.key === tab)?.title || 'All requests'}</h2>
              <p className="text-xs text-slate-500">{counts ? `${tabCount(counts, tab)} records` : ' '}</p>
            </div>
            <div className="flex flex-1 flex-wrap items-center justify-end gap-2">
              <label className="relative min-w-56 flex-1 sm:max-w-80">
                <span className="sr-only">Cari request</span>
                <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari ID request, pemohon, lokasi…" className="input pl-9" />
              </label>
              <button type="button" className={`btn btn-secondary ${showAdvanced ? 'border-blue-300 text-blue-700' : ''}`} aria-expanded={showAdvanced} aria-controls="request-filters" onClick={() => setShowAdvanced((v) => !v)}>
                <Icon name="filter" />Filter
              </button>
              {filtered && <button type="button" className="btn btn-ghost" onClick={reset}>Atur ulang</button>}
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
          <section id="request-filters" aria-label="Filter lanjutan" className="grid gap-3 border-b border-line bg-canvas px-4 py-4 sm:grid-cols-2 sm:px-5 lg:grid-cols-4">
            <FilterSelect label="Jenis request" value={params.get('type') || ''} onChange={(v) => setFilter('type', v)}
              options={[['', 'Semua jenis'], ...typeList.map((t) => [t.code, `${t.code} · ${t.name}`])]} />
            <FilterSelect label="Prioritas" value={params.get('priority') || ''} onChange={(v) => setFilter('priority', v)} options={PRIORITY_OPTIONS} />
            <FilterSelect label="Departemen" value={params.get('department') || ''} onChange={(v) => setFilter('department', v)}
              options={[['', 'Semua departemen'], ...(departments.data || []).map((d) => [d.id, d.name])]} />
            <FilterSelect label="Asal" value={params.get('source') || ''} onChange={(v) => setFilter('source', v)} options={SOURCE_OPTIONS} />
            <DateRange label="Tanggal dibutuhkan" from={params.get('neededFrom') || ''} to={params.get('neededTo') || ''}
              onFrom={(v) => setFilter('neededFrom', v)} onTo={(v) => setFilter('neededTo', v)} />
            <DateRange label="Tanggal request" from={params.get('createdFrom') || ''} to={params.get('createdTo') || ''}
              onFrom={(v) => setFilter('createdFrom', v)} onTo={(v) => setFilter('createdTo', v)} />
          </section>
        )}

        {list.isLoading ? <div className="px-5"><LoadingState label="Memuat request…" /></div>
          : list.error && !list.data ? <ErrorState error={list.error} onRetry={() => list.refetch()} title="Request tidak dapat dimuat" />
          : items.length === 0 ? (
            <EmptyView icon="inbox" title={filtered ? 'Tidak ada request yang cocok' : 'Belum ada request'}
              action={filtered ? <button type="button" className="btn btn-secondary" onClick={reset}>Atur ulang filter</button> : newButton}>
              {filtered ? 'Coba kata kunci, status atau filter lain.' : canEnter ? 'Input permintaan pertama dari pemohon untuk memulai.' : 'Request akan muncul di sini setelah Admin Distribusi menginputnya atau ERP menariknya.'}
            </EmptyView>
          ) : (
            <div className="relative overflow-x-auto">
              <table className="table">
                <caption className="sr-only">Request distribusi</caption>
                <thead>
                  <tr>
                    <th scope="col">Request ID</th><th scope="col">Pemohon</th><th scope="col">Jenis</th><th scope="col">Tujuan</th>
                    <th scope="col">Dibutuhkan</th><th scope="col">Prioritas</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th>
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
                          {gaps.length > 0 && <p className="text-xs text-amber-700">Belum lengkap: {gaps.join(', ')}</p>}
                        </td>
                        <td>
                          <p className="text-slate-800">{r.requesterName || r.requester?.name || '—'}</p>
                          {r.department && <p className="text-xs text-slate-500">{r.department}</p>}
                        </td>
                        <td>
                          {r.type?.code && <span className="mr-1.5 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">{r.type.code}</span>}
                          <span className="text-slate-700">{r.type?.name}</span>
                        </td>
                        <td className="max-w-48">
                          {dest ? <p className="truncate text-slate-700" title={dest}>{dest}</p> : <span className="text-slate-400">—</span>}
                        </td>
                        <td className="whitespace-nowrap text-slate-700">{r.neededBy ? formatDate(r.neededBy) : '—'}</td>
                        <td><PriorityBadge priority={r.priority} /></td>
                        <td><StatusBadge status={r.status} /></td>
                        <td className="text-right">
                          <Link to={`/requests/${r.id}`} className="inline-flex items-center gap-1 text-sm font-medium whitespace-nowrap text-blue-600 hover:text-blue-800" aria-label={`Lihat detail ${r.code}`}>
                            Detail<Icon name="arrowRight" className="size-3.5" />
                          </Link>
                        </td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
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
        <input type="date" value={from} max={to || undefined} onChange={(e) => onFrom(e.target.value)} aria-label={`${label} dari`} className="input" />
        <span className="text-slate-400">–</span>
        <input type="date" value={to} min={from || undefined} onChange={(e) => onTo(e.target.value)} aria-label={`${label} sampai`} className="input" />
      </div>
    </fieldset>
  )
}
