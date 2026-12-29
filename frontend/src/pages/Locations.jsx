import { useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { listLocations } from '../api/locations'
import { useAuth } from '../auth/AuthContext'
import { EmptyView, ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Badge, Card, PageHeader, Pagination } from '../components/ui'
import { retryNetworkOnly } from './FleetModel'
import { LOCATION_MAINTAINERS, LOCATION_TYPES, formatWindow, typeLabel } from './LocationModel'
import { tr } from '../i18n'

/** Shown to a user who opens the master URL without the right (design 3.5: 403 state, no menu entry). */
export function LocationForbidden() {
  return (
    <Card>
      <div role="alert" className="flex flex-col items-center px-4 py-10 text-center">
        <span className="mb-3 flex size-12 items-center justify-center rounded-full bg-red-50 text-red-500"><Icon name="xCircle" className="size-6" /></span>
        <p className="font-medium text-slate-800">{tr('Anda tidak memiliki akses ke data induk lokasi', 'You do not have access to the location master')}</p>
        <p className="mt-1 max-w-md text-sm text-slate-500">{tr('Data induk lokasi dikelola Supervisor dan Super Admin. Admin Distribusi memilih atau menambah lokasi langsung dari formulir permintaan.', 'The location master is maintained by Supervisors and Super Admins. Distribution Admin picks or adds locations straight from the request form.')}</p>
      </div>
    </Card>
  )
}

/** SCR-10: location master list (FR-008). Filters live in the URL; search waits for a pause in typing. */
export default function Locations() {
  const { can } = useAuth()
  const canManage = can(...LOCATION_MAINTAINERS)
  const [params, setParams] = useSearchParams()
  const active = params.get('active') ?? '1'
  const urlQ = params.get('q') || ''
  const [q, setQ] = useState(urlQ)
  const urlRegion = params.get('region') || ''
  const [region, setRegion] = useState(urlRegion)

  const setFilter = (key, value, { replace = false } = {}) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    if (value) p.set(key, value)
    else p.delete(key)
    return p
  }, { replace })

  useEffect(() => {
    if (q === urlQ) return undefined
    const t = setTimeout(() => setFilter('q', q.trim(), { replace: true }), 300)
    return () => clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [q])

  const query = { limit: 25 }
  for (const k of ['q', 'type', 'region', 'cursor']) if (params.get(k)) query[k] = params.get(k)
  if (active !== 'all') query.active = active

  const result = useQuery({
    queryKey: ['locations', query],
    queryFn: () => listLocations(query),
    enabled: canManage,
    placeholderData: (previous) => previous,
    retry: retryNetworkOnly,
  })
  const rows = result.data?.data || []
  const filtered = Boolean(params.get('q') || params.get('type') || params.get('region') || active !== '1')
  const goTo = (cursor) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    return p
  })

  const addButton = canManage && <Link to="/locations/new" className="btn btn-primary"><Icon name="plus" />{tr('Tambah lokasi', 'Add location')}</Link>

  return (
    <div>
      <PageHeader title={tr('Lokasi', 'Locations')} description={tr('Data induk lokasi pelanggan, pemasok, gudang dan lokasi proyek yang dipilih di permintaan.', 'Master of customer, supplier, warehouse and project locations picked in requests.')} actions={addButton} />
      {!canManage ? <LocationForbidden /> : (
        <>
          <section aria-label={tr('Filter lokasi', 'Location filters')} className="mb-3 flex flex-wrap items-end gap-3 text-sm">
            <label className="flex min-w-60 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">{tr('Cari', 'Search')}</span>
              <input type="search" value={q} onChange={(e) => setQ(e.target.value)} placeholder={tr('Kode, nama, kota, alamat', 'Code, name, city, address')} maxLength={100} className="border px-3 py-2" />
            </label>
            <label className="flex min-w-36 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">{tr('Jenis', 'Type')}</span>
              <select value={params.get('type') || ''} onChange={(e) => setFilter('type', e.target.value)} className="border px-3 py-2">
                <option value="">{tr('Semua jenis', 'All types')}</option>
                {LOCATION_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            </label>
            <label className="flex min-w-36 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">{tr('Wilayah', 'Region')}</span>
              <input value={region} onChange={(e) => setRegion(e.target.value)} onBlur={() => region.trim() !== urlRegion && setFilter('region', region.trim(), { replace: true })}
                onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); setFilter('region', region.trim(), { replace: true }) } }}
                aria-describedby="region-hint" placeholder={tr('mis. Jawa Timur', 'e.g. Jawa Timur')} maxLength={80} className="border px-3 py-2" />
              <span id="region-hint" className="text-xs text-slate-500">{tr('Nama wilayah lengkap; tekan Enter', 'Full region name; press Enter')}</span>
            </label>
            <label className="flex min-w-32 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">Status</span>
              <select value={active} onChange={(e) => setFilter('active', e.target.value === '1' ? '' : e.target.value)} className="border px-3 py-2">
                <option value="1">{tr('Aktif', 'Active')}</option>
                <option value="0">{tr('Nonaktif', 'Inactive')}</option>
                <option value="all">{tr('Semua', 'All')}</option>
              </select>
            </label>
            {filtered && <button type="button" onClick={() => { setQ(''); setRegion(''); setParams({}) }} className="btn btn-ghost btn-sm mb-1">{tr('Hapus filter', 'Clear filters')}</button>}
          </section>

          <p aria-live="polite" className="sr-only">{result.isLoading ? tr('Memuat lokasi', 'Loading locations') : tr(`${rows.length} lokasi ditampilkan`, `${rows.length} locations shown`)}</p>
          <Card bodyClassName="">
            {result.isLoading ? <div className="px-4"><LoadingState label={tr('Memuat lokasi…', 'Loading locations…')} /></div>
              : result.error ? <ErrorState error={result.error} onRetry={() => result.refetch()} title={tr('Lokasi tidak dapat dimuat', 'Locations could not be loaded')} />
                : rows.length === 0 ? (
                  <EmptyView icon="mapPin" title={filtered ? tr('Tidak ada lokasi yang cocok', 'No matching locations') : tr('Belum ada lokasi', 'No locations yet')} action={!filtered && addButton}>
                    {filtered ? tr('Ubah kata kunci atau hapus filter.', 'Change the keyword or clear the filters.') : tr('Tambahkan lokasi pertama agar bisa dipilih di permintaan.', 'Add the first location so it can be picked in requests.')}
                  </EmptyView>
                ) : (
                  <div className="relative overflow-x-auto">
                    <table className="table">
                      <caption className="sr-only">{tr('Daftar lokasi', 'Location list')}</caption>
                      <thead>
                        <tr>
                          <th scope="col">{tr('Kode', 'Code')}</th><th scope="col">{tr('Nama', 'Name')}</th><th scope="col">{tr('Jenis', 'Type')}</th><th scope="col">{tr('Kota', 'City')}</th>
                          <th scope="col">{tr('Wilayah', 'Region')}</th><th scope="col">{tr('Jendela waktu', 'Time window')}</th><th scope="col">Status</th>
                        </tr>
                      </thead>
                      <tbody className={result.isFetching ? 'opacity-60' : ''}>
                        {rows.map((l) => (
                          <tr key={l.id} data-testid="location-row">
                            <td><Link to={`/locations/${l.id}`} className="link font-mono">{l.code}</Link></td>
                            <td className="text-slate-800">{l.name}</td>
                            <td className="text-slate-700">{typeLabel(l.type)}</td>
                            <td>{l.city}</td>
                            <td>{l.region}</td>
                            <td className="whitespace-nowrap">{formatWindow(l)}</td>
                            <td><Badge tone={l.isActive ? 'emerald' : 'gray'} dot>{l.isActive ? tr('Aktif', 'Active') : tr('Nonaktif', 'Inactive')}</Badge></td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
            {rows.length > 0 && <Pagination meta={result.data?.meta} onGo={goTo} summary={tr(`Menampilkan ${rows.length} lokasi`, `Showing ${rows.length} locations`)} />}
          </Card>
        </>
      )}
    </div>
  )
}
