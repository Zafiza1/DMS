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
import { tr } from '../i18n'

function DeactivateDialog({ location, onClose, onDone }) {
  const mutation = useMutation({ mutationFn: () => updateLocation(location.id, { is_active: false }), onSuccess: onDone })
  const used = location.usedByRequests ?? 0
  return (
    <Dialog title={tr('Nonaktifkan lokasi?', 'Deactivate location?')} onClose={onClose} busy={mutation.isPending}
      footer={(
        <>
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={mutation.isPending}>{tr('Batal', 'Cancel')}</button>
          <button type="button" className="btn btn-danger" onClick={() => mutation.mutate()} disabled={mutation.isPending}>
            {mutation.isPending ? tr('Memproses…', 'Processing…') : tr('Nonaktifkan lokasi', 'Deactivate location')}
          </button>
        </>
      )}>
      <ApiError error={mutation.error} focus />
      <p>
        {used > 0 ? tr(`Lokasi ini dipakai oleh ${used} permintaan. `, `This location is used by ${used} request(s). `) : tr('Lokasi ini belum dipakai permintaan mana pun. ', 'This location is not used by any request yet.')}
        {tr('Lokasi nonaktif tidak bisa dipilih di permintaan baru; permintaan lama tidak berubah.', 'An inactive location cannot be picked in new requests; existing requests do not change.')}
      </p>
    </Dialog>
  )
}

/** SCR-11: location detail and form (`/locations/new`, `/locations/:id`). Code is fixed after creation; there is no delete. */
export default function LocationDetail() {
  const { id } = useParams()
  const isNew = !id
  const { can } = useAuth()
  const canManage = can(...LOCATION_MAINTAINERS)
  const navigate = useNavigate()
  const client = useQueryClient()
  const [notice, setNotice] = useState(useLocation().state?.created ? tr('Lokasi dibuat.', 'Location created.') : '')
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
    return <div><PageHeader title={tr('Lokasi', 'Locations')} back={{ to: '/locations', label: tr('Lokasi', 'Locations') }} /><LocationForbidden /></div>
  }

  if (isNew) {
    return (
      <div className="mx-auto max-w-3xl">
        <PageHeader title={tr('Tambah lokasi', 'Add location')} back={{ to: '/locations', label: tr('Lokasi', 'Locations') }} description={tr('Kode harus unik dan tidak bisa diubah setelah disimpan.', 'The code must be unique and cannot be changed once saved.')} />
        <Card>
          <LocationForm initial={EMPTY_LOCATION} withCode save={createLocation} submitLabel={tr('Simpan lokasi', 'Save location')}
            onCancel={() => navigate('/locations')}
            onSaved={(saved) => { refresh(saved); navigate(`/locations/${saved.id}`, { state: { created: true } }) }} />
        </Card>
      </div>
    )
  }

  if (query.isLoading) return <LoadingState label={tr('Memuat lokasi…', 'Loading locations…')} />
  if (query.error) {
    return <ErrorState error={query.error} onRetry={() => query.refetch()} title={query.error.status === 404 ? tr('Lokasi tidak ditemukan', 'Location not found') : tr('Lokasi tidak dapat dimuat', 'Locations could not be loaded')} />
  }

  const map = mapUrl(location)
  return (
    <div className="mx-auto max-w-3xl">
      <PageHeader title={location.name} back={{ to: '/locations', label: tr('Lokasi', 'Locations') }}
        meta={<><span className="font-mono text-sm text-slate-500">{location.code}</span><Badge tone={location.isActive ? 'emerald' : 'gray'} dot>{location.isActive ? tr('Aktif', 'Active') : tr('Nonaktif', 'Inactive')}</Badge></>}
        actions={location.isActive && <button type="button" className="btn btn-danger-outline" onClick={() => setConfirmOff(true)}>{tr('Nonaktifkan', 'Deactivate')}</button>} />
      {notice && <Banner tone="success" onDismiss={() => setNotice('')} className="mb-3">{notice}</Banner>}
      {!location.isActive && <Banner tone="warning" className="mb-3">{tr('Lokasi nonaktif tidak bisa dipilih di permintaan baru. Aktifkan kembali dengan mencentang "Lokasi aktif" lalu simpan.', 'An inactive location cannot be picked in new requests. Reactivate it by ticking "Active location" and saving.')}</Banner>}

      <div className="space-y-3">
        <Card title={tr('Pemakaian', 'Usage')} description={tr('Jumlah permintaan yang memakai lokasi ini.', 'Number of requests using this location.')}>
          <p className="text-sm text-slate-800"><span className="text-2xl font-semibold" data-testid="used-by">{location.usedByRequests ?? 0}</span> {tr('permintaan', 'request(s)')}</p>
          {map && <p className="mt-2 text-sm"><a href={map} target="_blank" rel="noopener noreferrer" className="link">{tr('Buka di peta', 'Open in map')}<span className="sr-only"> {tr('(tab baru)', '(new tab)')}</span></a></p>}
        </Card>
        <Card title={tr('Ubah lokasi', 'Edit location')}>
          <LocationForm key={location.updatedAt} initial={toForm(location)} withActive save={(body) => updateLocation(id, body)} submitLabel={tr('Simpan perubahan', 'Save changes')}
            onSaved={(saved) => { refresh(saved); setNotice(tr('Perubahan lokasi disimpan.', 'Location changes saved.')) }} />
        </Card>
      </div>
      {confirmOff && (
        <DeactivateDialog location={location} onClose={() => setConfirmOff(false)}
          onDone={(res) => { setConfirmOff(false); refresh(res?.data); setNotice(tr('Lokasi dinonaktifkan.', 'Location deactivated.')) }} />
      )}
    </div>
  )
}
