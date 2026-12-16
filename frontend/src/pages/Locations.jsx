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

/** Shown to a user who opens the master URL without the right (design 3.5: 403 state, no menu entry). */
export function LocationForbidden() {
  return (
    <Card>
      <div role="alert" className="flex flex-col items-center px-6 py-10 text-center">
        <span className="mb-3 flex size-12 items-center justify-center rounded-full bg-red-50 text-red-500"><Icon name="xCircle" className="size-6" /></span>
        <p className="font-medium text-slate-800">Anda tidak memiliki akses ke master lokasi</p>
        <p className="mt-1 max-w-md text-sm text-slate-500">Master lokasi dikelola Supervisor dan Super Admin. Admin Distribusi memilih atau menambah lokasi langsung dari formulir request.</p>
      </div>
    </Card>
  )
}

/** SCR-10: location master list (FR-008). Filters live in the URL; search waits for a pause in typing. */
export default function Locations() {
  const { hasRole } = useAuth()
  const canManage = hasRole(...LOCATION_MAINTAINERS)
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

  const addButton = canManage && <Link to="/locations/new" className="btn btn-primary"><Icon name="plus" />Tambah lokasi</Link>

  return (
    <div>
      <PageHeader title="Lokasi" description="Master lokasi pelanggan, pemasok, gudang dan lokasi proyek yang dipilih di request." actions={addButton} />
      {!canManage ? <LocationForbidden /> : (
        <>
          <section aria-label="Filter lokasi" className="mb-4 flex flex-wrap items-end gap-3 text-sm">
            <label className="flex min-w-60 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">Cari</span>
              <input type="search" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Kode, nama, kota, alamat" maxLength={100} className="border px-3 py-2" />
            </label>
            <label className="flex min-w-36 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">Jenis</span>
              <select value={params.get('type') || ''} onChange={(e) => setFilter('type', e.target.value)} className="border px-3 py-2">
                <option value="">Semua jenis</option>
                {LOCATION_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            </label>
            <label className="flex min-w-36 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">Wilayah</span>
              <input value={region} onChange={(e) => setRegion(e.target.value)} onBlur={() => region.trim() !== urlRegion && setFilter('region', region.trim(), { replace: true })}
                onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); setFilter('region', region.trim(), { replace: true }) } }}
                aria-describedby="region-hint" placeholder="mis. Jawa Timur" maxLength={80} className="border px-3 py-2" />
              <span id="region-hint" className="text-xs text-slate-500">Nama wilayah lengkap; tekan Enter</span>
            </label>
            <label className="flex min-w-32 flex-col gap-1">
              <span className="text-xs font-medium text-slate-500">Status</span>
              <select value={active} onChange={(e) => setFilter('active', e.target.value === '1' ? '' : e.target.value)} className="border px-3 py-2">
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
                <option value="all">Semua</option>
              </select>
            </label>
            {filtered && <button type="button" onClick={() => { setQ(''); setRegion(''); setParams({}) }} className="btn btn-ghost btn-sm mb-1">Hapus filter</button>}
          </section>

          <p aria-live="polite" className="sr-only">{result.isLoading ? 'Memuat lokasi' : `${rows.length} lokasi ditampilkan`}</p>
          <Card bodyClassName="">
            {result.isLoading ? <div className="px-5"><LoadingState label="Memuat lokasi…" /></div>
              : result.error ? <ErrorState error={result.error} onRetry={() => result.refetch()} title="Lokasi tidak dapat dimuat" />
                : rows.length === 0 ? (
                  <EmptyView icon="mapPin" title={filtered ? 'Tidak ada lokasi yang cocok' : 'Belum ada lokasi'} action={!filtered && addButton}>
                    {filtered ? 'Ubah kata kunci atau hapus filter.' : 'Tambahkan lokasi pertama agar bisa dipilih di request.'}
                  </EmptyView>
                ) : (
                  <div className="relative overflow-x-auto">
                    <table className="table">
                      <caption className="sr-only">Daftar lokasi</caption>
                      <thead>
                        <tr>
                          <th scope="col">Kode</th><th scope="col">Nama</th><th scope="col">Jenis</th><th scope="col">Kota</th>
                          <th scope="col">Wilayah</th><th scope="col">Jendela waktu</th><th scope="col">Status</th>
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
                            <td><Badge tone={l.isActive ? 'emerald' : 'gray'} dot>{l.isActive ? 'Aktif' : 'Nonaktif'}</Badge></td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
            {rows.length > 0 && <Pagination meta={result.data?.meta} onGo={goTo} summary={`Menampilkan ${rows.length} lokasi`} />}
          </Card>
        </>
      )}
    </div>
  )
}
