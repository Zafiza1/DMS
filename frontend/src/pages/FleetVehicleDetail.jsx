import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { getVehicle } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { Alert, Badge, Card, Details, Loading, PageHeader, StatusBadge } from '../components/ui'
import { formatDate, formatDateTime } from '../format'
import { BLOCK_LABELS, DOCUMENT_LABELS, FLEET_MAINTAINERS, OWNERSHIP, documentStatus, formatNumber, loadErrorMessage, retryNetworkOnly } from './FleetModel'
import { tr } from '../i18n'
import { titleCase, vehicleType } from '../labels'
import { cargoClassLabel } from '../constants'

const ownershipLabel = Object.fromEntries(OWNERSHIP)

/** Vehicle detail SCR-12 (FR-020, CR-03): identity, documents, capacity, active blocks and history. */
export default function FleetVehicleDetail() {
  const { id } = useParams()
  const { can } = useAuth()
  const canEdit = can(...FLEET_MAINTAINERS)
  const { data, isLoading, error } = useQuery({ queryKey: ['vehicle', id], queryFn: () => getVehicle(id), retry: retryNetworkOnly })

  if (isLoading) return <Loading label={tr('Memuat kendaraan…', 'Loading vehicles…')} />
  if (error) return <Alert tone="error" title={tr('Kendaraan tidak dapat dibuka', 'Vehicle could not be opened')}>{loadErrorMessage(error)}</Alert>
  const v = data.data
  const idn = v.identity || {}
  const cap = v.capacity || {}
  const dims = cap.dims || {}

  return (
    <div className="space-y-3">
      <PageHeader
        back={{ to: '/fleet/vehicles', label: tr('Kendaraan', 'Vehicle') }}
        title={v.plateNo}
        description={[idn.brand, idn.model, idn.year].filter(Boolean).join(' ') || v.type}
        meta={<StatusBadge kind="vehicle" status={v.status} />}
        actions={canEdit && <Link to={`/fleet/vehicles/${v.id}/edit`} className="btn btn-secondary">{tr('Ubah', 'Edit')}</Link>}
      />

      {(v.activeBlocks || []).length > 0 && (
        <Alert tone="warning" title={tr('Kendaraan sedang diblokir', 'Vehicle is blocked')}>
          <ul className="list-inside list-disc">
            {v.activeBlocks.map((b) => (
              <li key={b.id}>{BLOCK_LABELS[b.type] || b.type}: {formatDateTime(b.startsAt)} – {b.endsAt ? formatDateTime(b.endsAt) : tr('belum ditentukan', 'not set')}{b.reason ? ` (${b.reason})` : ''}</li>
            ))}
          </ul>
        </Alert>
      )}

      <Card title={tr('Identitas', 'Identity')}>
        <Details columns="sm:grid-cols-3" items={[
          [tr('Plat', 'Plate'), idn.plateNo], [tr('Jenis', 'Type'), vehicleType(idn.type)], [tr('Kepemilikan', 'Ownership'), ownershipLabel[v.ownership] || v.ownership],
          [tr('Merek', 'Brand'), idn.brand], [tr('Model', 'Model'), idn.model], [tr('Tahun', 'Year'), idn.year],
          [tr('Warna', 'Colour'), idn.colour], [tr('No. rangka', 'Chassis no.'), idn.chassisNo], [tr('No. mesin', 'Engine no.'), idn.engineNo],
          [tr('Bahan bakar', 'Fuel'), idn.fuelType], [tr('Konsumsi BBM (km/liter)', 'Fuel consumption (km/litre)'), formatNumber(v.kmPerLiter)], [tr('Odometer (km)', 'Odometer (km)'), formatNumber(v.odometerKm)], [tr('Golongan SIM', 'Licence class'), v.requiredLicenseClass],
        ]} />
      </Card>

      <Card title={tr('Dokumen', 'Documents')} description={tr(`Peringatan ${v.warningWindowDays ?? 30} hari sebelum kedaluwarsa.`, `Warning ${v.warningWindowDays ?? 30} days before expiry.`)} bodyClassName="">
        <TableColumns id="vehicle-documents">
        <table className="table">
          <caption className="sr-only">{tr('Dokumen kendaraan', 'Vehicle documents')}</caption>
          <thead><tr><th scope="col">{tr('Dokumen', 'Documents')}</th><th scope="col">{tr('Nomor', 'Number')}</th><th scope="col">{tr('Berlaku sampai', 'Valid until')}</th><th scope="col">Status</th><th scope="col">{tr('Lampiran', 'Attachment')}</th></tr></thead>
          <tbody>
            {(v.documents || []).map((d) => {
              const s = documentStatus(d.status)
              return (
                <tr key={d.type}>
                  <td>{DOCUMENT_LABELS[d.type] || d.type}</td>
                  <td className="font-mono text-xs">{d.no || '—'}</td>
                  <td>{formatDate(d.expiresOn)}</td>
                  <td>
                    <Badge tone={s.tone} dot>{s.label}</Badge>
                    {d.status === 'expiring' && d.daysLeft != null && <span className="ml-2 text-xs text-slate-500">{tr(`${d.daysLeft} hari lagi`, `${d.daysLeft} days left`)}</span>}
                  </td>
                  <td>{(d.attachments || []).map((a) => a.name).join(', ') || '—'}</td>
                </tr>
              )
            })}
          </tbody>
        </table>
        </TableColumns>
      </Card>

      <Card title={tr('Kapasitas', 'Capacity')}>
        {v.capacityComplete === false && <Alert tone="warning" className="mb-3">{tr('Kapasitas belum lengkap; kendaraan ini tidak dapat dipakai pada perencanaan.', 'Capacity is incomplete; this vehicle cannot be used in planning.')}</Alert>}
        <Details columns="sm:grid-cols-3" items={[
          [tr('Berat (kg)', 'Weight (kg)'), formatNumber(cap.weightKg)], [tr('Volume (m³)', 'Volume (m³)'), formatNumber(cap.volumeM3, 2)], [tr('Luas bak (m²)', 'Deck area (m²)'), formatNumber(cap.deckAreaM2, 2)],
          [tr('Dimensi bak (m)', 'Deck dimensions (m)'), dims.length_m || dims.width_m || dims.height_m ? [dims.length_m, dims.width_m, dims.height_m].map((x) => x ?? '—').join(' × ') : '—'],
          [tr('Perlengkapan', 'Equipment'), (v.equipment || []).map(titleCase).join(', ') || '—'], [tr('Muatan diizinkan', 'Allowed cargo'), (v.eligibleCargo || []).map(cargoClassLabel).join(', ') || '—'],
        ]} />
      </Card>

      <div className="grid gap-3 lg:grid-cols-2">
        <Card title={tr('Perjalanan terakhir', 'Recent trips')} bodyClassName="">
          {(v.history?.trips || []).length === 0 ? <p className="p-4 text-sm text-slate-500">{tr('Belum ada perjalanan.', 'No trips yet.')}</p> : (
            <TableColumns id="vehicle-trips"><table className="table">
              <caption className="sr-only">{tr('Perjalanan terakhir', 'Recent trips')}</caption>
              <thead><tr><th scope="col">{tr('Tanggal', 'Date')}</th><th scope="col">{tr('Kode', 'Code')}</th><th scope="col">Status</th></tr></thead>
              <tbody>
                {v.history.trips.map((t, i) => (
                  <tr key={t.id || i}><td>{formatDate(t.tripDate)}</td><td>{t.code || '—'}</td><td><StatusBadge kind="trip" status={t.status} /></td></tr>
                ))}
              </tbody>
            </table></TableColumns>
          )}
        </Card>
        <Card title={tr('Riwayat status', 'Status history')} bodyClassName="">
          {(v.history?.statusChanges || []).length === 0 ? <p className="p-4 text-sm text-slate-500">{tr('Belum ada perubahan status.', 'No status changes yet.')}</p> : (
            <ul className="divide-y divide-slate-100 text-sm">
              {v.history.statusChanges.map((c, i) => (
                <li key={i} className="px-4 py-3">
                  <p className="font-medium text-slate-800">{c.from || '—'} → {c.to || '—'}</p>
                  <p className="text-xs text-slate-500">{formatDateTime(c.at)}{c.note ? ` · ${c.note}` : ''}</p>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </div>
  )
}
