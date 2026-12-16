import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useLocation, useNavigate, useParams } from 'react-router-dom'
import { createLocation, getLocation, updateLocation } from '../api/locations'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Dialog, ErrorState, LoadingState } from '../components/feedback'
import LocationForm from '../components/LocationForm'
import { Badge, Card, PageHeader } from '../components/ui'
import { retryNetworkOnly } from './FleetModel'
import { EMPTY_LOCATION, LOCATION_MAINTAINERS, mapUrl, toForm } from './LocationModel'
import { LocationForbidden } from './Locations'

function DeactivateDialog({ location, onClose, onDone }) {
  const mutation = useMutation({ mutationFn: () => updateLocation(location.id, { is_active: false }), onSuccess: onDone })
  const used = location.usedByRequests ?? 0
  return (
    <Dialog title="Nonaktifkan lokasi?" onClose={onClose} busy={mutation.isPending}
      footer={(
        <>
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={mutation.isPending}>Batal</button>
          <button type="button" className="btn btn-danger" onClick={() => mutation.mutate()} disabled={mutation.isPending}>
            {mutation.isPending ? 'Memproses…' : 'Nonaktifkan lokasi'}
          </button>
        </>
      )}>
      <ApiError error={mutation.error} focus />
      <p>
        {used > 0 ? `Lokasi ini dipakai oleh ${used} request. ` : 'Lokasi ini belum dipakai request mana pun. '}
        Lokasi nonaktif tidak bisa dipilih di request baru; request lama tidak berubah.
      </p>
    </Dialog>
  )
}

/** SCR-11: location detail and form (`/locations/new`, `/locations/:id`). Code is fixed after creation; there is no delete. */
export default function LocationDetail() {
  const { id } = useParams()
  const isNew = !id
  const { hasRole } = useAuth()
  const canManage = hasRole(...LOCATION_MAINTAINERS)
  const navigate = useNavigate()
  const client = useQueryClient()
  const [notice, setNotice] = useState(useLocation().state?.created ? 'Lokasi dibuat.' : '')
  const [confirmOff, setConfirmOff] = useState(false)

  const query = useQuery({
    queryKey: ['location', id],
    queryFn: () => getLocation(id),
    enabled: canManage && !isNew,
    retry: retryNetworkOnly,
  })
  const location = query.data?.data
  const refresh = (saved) => {
    client.invalidateQueries({ queryKey: ['locations'] })
    if (saved?.id) client.setQueryData(['location', saved.id], (old) => ({ ...(old || {}), data: { ...(old?.data || {}), ...saved } }))
    if (saved?.id) client.invalidateQueries({ queryKey: ['location', saved.id] })
  }

  if (!canManage) {
    return <div><PageHeader title="Lokasi" back={{ to: '/locations', label: 'Lokasi' }} /><LocationForbidden /></div>
  }

  if (isNew) {
    return (
      <div className="mx-auto max-w-3xl">
        <PageHeader title="Tambah lokasi" back={{ to: '/locations', label: 'Lokasi' }} description="Kode harus unik dan tidak bisa diubah setelah disimpan." />
        <Card>
          <LocationForm initial={EMPTY_LOCATION} withCode save={createLocation} submitLabel="Simpan lokasi"
            onCancel={() => navigate('/locations')}
            onSaved={(saved) => { refresh(saved); navigate(`/locations/${saved.id}`, { state: { created: true } }) }} />
        </Card>
      </div>
    )
  }

  if (query.isLoading) return <LoadingState label="Memuat lokasi…" />
  if (query.error) {
    return <ErrorState error={query.error} onRetry={() => query.refetch()} title={query.error.status === 404 ? 'Lokasi tidak ditemukan' : 'Lokasi tidak dapat dimuat'} />
  }

  const map = mapUrl(location)
  return (
    <div className="mx-auto max-w-3xl">
      <PageHeader title={location.name} back={{ to: '/locations', label: 'Lokasi' }}
        meta={<><span className="font-mono text-sm text-slate-500">{location.code}</span><Badge tone={location.isActive ? 'emerald' : 'gray'} dot>{location.isActive ? 'Aktif' : 'Nonaktif'}</Badge></>}
        actions={location.isActive && <button type="button" className="btn btn-danger-outline" onClick={() => setConfirmOff(true)}>Nonaktifkan</button>} />
      {notice && <Banner tone="success" onDismiss={() => setNotice('')} className="mb-4">{notice}</Banner>}
      {!location.isActive && <Banner tone="warning" className="mb-4">Lokasi nonaktif tidak bisa dipilih di request baru. Aktifkan kembali dengan mencentang &quot;Lokasi aktif&quot; lalu simpan.</Banner>}

      <div className="space-y-4">
        <Card title="Pemakaian" description="Jumlah request yang memakai lokasi ini.">
          <p className="text-sm text-slate-800"><span className="text-2xl font-semibold" data-testid="used-by">{location.usedByRequests ?? 0}</span> request</p>
          {map && <p className="mt-2 text-sm"><a href={map} target="_blank" rel="noopener noreferrer" className="link">Buka di peta<span className="sr-only"> (tab baru)</span></a></p>}
        </Card>
        <Card title="Ubah lokasi">
          <LocationForm key={location.updatedAt} initial={toForm(location)} withActive save={(body) => updateLocation(id, body)} submitLabel="Simpan perubahan"
            onSaved={(saved) => { refresh(saved); setNotice('Perubahan lokasi disimpan.') }} />
        </Card>
      </div>
      {confirmOff && (
        <DeactivateDialog location={location} onClose={() => setConfirmOff(false)}
          onDone={(res) => { setConfirmOff(false); refresh(res?.data); setNotice('Lokasi dinonaktifkan.') }} />
      )}
    </div>
  )
}
