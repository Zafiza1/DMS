import { useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, Navigate, useSearchParams } from 'react-router-dom'
import { buildQuery } from '../api/admin'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { EmptyView, ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Badge, Card, PageHeader, Pagination } from '../components/ui'
import { tr } from '../i18n'
import { retryNetworkOnly } from './FleetModel'
import { MASTERS, columnLabel } from './MasterModel'

/** List of one master (customers or employees): search, status filter and paging live in the URL. */
export default function MasterList({ kind }) {
  const master = MASTERS[kind]
  const { can } = useAuth()
  const allowed = can(master.view)
  const [params, setParams] = useSearchParams()
  const q = params.get('q') || ''
  const active = params.get('active') || '1'
  const department = (master.filters && params.get('department')) || ''
  const site = (master.filters && params.get('site')) || ''
  const [search, setSearch] = useState(q)

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (key !== 'cursor') p.delete('cursor')
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  }, { replace: key === 'q' })

  useEffect(() => {
    if (search.trim() === q) return undefined
    const t = setTimeout(() => setFilter('q', search.trim()), 300)
    return () => clearTimeout(t)
  }, [search]) // only the typed text drives the URL

  const query = { limit: 25, q: q || undefined, active: active === 'all' ? undefined : active, department: department || undefined, site: site || undefined, cursor: params.get('cursor') || undefined }
  const result = useQuery({
    queryKey: [kind, 'list', query],
    queryFn: () => api(`/${kind}${buildQuery(query)}`),
    enabled: allowed,
    placeholderData: (previous) => previous,
    retry: retryNetworkOnly,
  })
  if (!allowed) return <Navigate to="/" replace />

  const rows = result.data?.data || []
  const filtered = Boolean(q || department || site) || active !== '1'
  const addButton = can(master.manage) && <Link to={`/${kind}/new`} className="btn btn-primary"><Icon name="plus" />{tr(`Tambah ${master.one}`, `Add ${master.one}`)}</Link>

  return (
    <div>
      <PageHeader title={master.title} description={master.description} actions={addButton} />
      <Card bodyClassName="">
        <section aria-label="Filter" className="flex flex-wrap items-center gap-3 border-b border-line px-4 py-4 sm:px-4">
          <label className="relative min-w-56 flex-1 sm:max-w-96">
            <span className="sr-only">{tr('Cari', 'Search')}</span>
            <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={master.search} maxLength={100} className="input pl-9" />
          </label>
          {master.filters && (
            <>
              <select aria-label={tr('Departemen', 'Department')} value={department} onChange={(e) => setFilter('department', e.target.value)} className="border px-3 py-2 text-sm">
                <option value="">{tr('Semua departemen', 'All departments')}</option>
                {(result.data?.filters?.departments || []).map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
              </select>
              <select aria-label={tr('Lokasi kerja', 'Work site')} value={site} onChange={(e) => setFilter('site', e.target.value)} className="border px-3 py-2 text-sm">
                <option value="">{tr('Semua lokasi kerja', 'All work sites')}</option>
                {(result.data?.filters?.sites || []).map((s) => <option key={s.code} value={s.code}>{s.name}</option>)}
              </select>
            </>
          )}
          <label>
            <span className="sr-only">Status</span>
            <select value={active} onChange={(e) => setFilter('active', e.target.value === '1' ? '' : e.target.value)} className="border px-3 py-2 text-sm">
              <option value="1">{tr('Aktif', 'Active')}</option>
              <option value="0">{tr('Nonaktif', 'Inactive')}</option>
              <option value="all">{tr('Semua status', 'All statuses')}</option>
            </select>
          </label>
        </section>

        {result.isLoading ? <div className="px-4"><LoadingState label={tr('Memuat data…', 'Loading data…')} /></div>
          : result.error && !result.data ? <ErrorState error={result.error} onRetry={() => result.refetch()} title={tr('Data tidak dapat dimuat', 'The data could not be loaded')} />
          : rows.length === 0 ? (
            <EmptyView icon={master.icon} title={filtered ? tr('Tidak ada data yang cocok', 'No matching data') : tr(`Belum ada ${master.one}`, `No ${kind} yet`)} action={!filtered && addButton}>
              {filtered ? tr('Ubah kata kunci atau filter.', 'Change the keyword or the filters.') : tr('Data yang ditambahkan akan muncul di sini.', 'Records you add appear here.')}
            </EmptyView>
          ) : (
            <TableColumns id={`master-${kind}`}>
              <table className="table">
                <caption className="sr-only">{master.title}</caption>
                <thead><tr>{master.columns.map((c) => <th key={c} scope="col">{columnLabel(master, c)}</th>)}<th scope="col">Status</th></tr></thead>
                <tbody className={result.isFetching ? 'opacity-60' : ''}>
                  {rows.map((row) => (
                    <tr key={row.id}>
                      {master.columns.map((c, i) => (
                        <td key={c} className={c === 'name' ? 'font-medium text-slate-900' : 'text-slate-700'}>
                          {i === 0 ? <Link to={`/${kind}/${row.id}`} className={`link whitespace-nowrap ${c === 'name' ? '' : 'font-mono'}`}>{row[c]}</Link> : row[c] || '—'}
                          {i === 0 && row.crew?.licenseMissing && <Badge tone="red" className="ml-2">{tr('SIM belum diisi', 'Licence not entered')}</Badge>}
                        </td>
                      ))}
                      <td><Badge tone={row.isActive ? 'emerald' : 'gray'} dot>{row.isActive ? tr('Aktif', 'Active') : tr('Nonaktif', 'Inactive')}</Badge></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </TableColumns>
          )}
        <Pagination meta={result.data?.meta} onGo={(c) => setFilter('cursor', c)} />
      </Card>
    </div>
  )
}
