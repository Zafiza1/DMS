import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { getVehicle } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import { Alert, Badge, Card, Details, Loading, PageHeader, StatusBadge } from '../components/ui'
import { formatDate, formatDateTime } from '../format'
import { BLOCK_LABELS, DOCUMENT_LABELS, FLEET_MAINTAINERS, OWNERSHIP, documentStatus, formatNumber, loadErrorMessage, retryNetworkOnly } from './FleetModel'

const ownershipLabel = Object.fromEntries(OWNERSHIP)

/** Vehicle detail SCR-12 (FR-020, CR-03): identity, documents, capacity, active blocks and history. */
export default function FleetVehicleDetail() {
  const { id } = useParams()
  const { hasRole } = useAuth()
  const canEdit = hasRole(...FLEET_MAINTAINERS)
  const { data, isLoading, error } = useQuery({ queryKey: ['vehicle', id], queryFn: () => getVehicle(id), retry: retryNetworkOnly })

  if (isLoading) return <Loading label="Memuat kendaraan…" />
  if (error) return <Alert tone="error" title="Kendaraan tidak dapat dibuka">{loadErrorMessage(error)}</Alert>
  const v = data.data
  const idn = v.identity || {}
  const cap = v.capacity || {}
  const dims = cap.dims || {}

  return (
    <div className="space-y-5">
      <PageHeader
        back={{ to: '/fleet/vehicles', label: 'Kendaraan' }}
        title={v.plateNo}
        description={[idn.brand, idn.model, idn.year].filter(Boolean).join(' ') || v.type}
        meta={<StatusBadge kind="vehicle" status={v.status} />}
        actions={canEdit && <Link to={`/fleet/vehicles/${v.id}/edit`} className="btn btn-secondary">Ubah</Link>}
      />

      {(v.activeBlocks || []).length > 0 && (
        <Alert tone="warning" title="Kendaraan sedang diblokir">
          <ul className="list-inside list-disc">
            {v.activeBlocks.map((b) => (
              <li key={b.id}>{BLOCK_LABELS[b.type] || b.type}: {formatDateTime(b.startsAt)} – {b.endsAt ? formatDateTime(b.endsAt) : 'belum ditentukan'}{b.reason ? ` (${b.reason})` : ''}</li>
            ))}
          </ul>
        </Alert>
      )}

      <Card title="Identitas">
        <Details columns="sm:grid-cols-3" items={[
          ['Plat', idn.plateNo], ['Jenis', idn.type], ['Kepemilikan', ownershipLabel[v.ownership] || v.ownership],
          ['Merek', idn.brand], ['Model', idn.model], ['Tahun', idn.year],
          ['Warna', idn.colour], ['No. rangka', idn.chassisNo], ['No. mesin', idn.engineNo],
          ['Bahan bakar', idn.fuelType], ['Odometer (km)', formatNumber(v.odometerKm)], ['Golongan SIM', v.requiredLicenseClass],
        ]} />
      </Card>

      <Card title="Dokumen" description={`Peringatan ${v.warningWindowDays ?? 30} hari sebelum kedaluwarsa.`} bodyClassName="">
        <table className="table">
          <caption className="sr-only">Dokumen kendaraan</caption>
          <thead><tr><th scope="col">Dokumen</th><th scope="col">Nomor</th><th scope="col">Berlaku sampai</th><th scope="col">Status</th><th scope="col">Lampiran</th></tr></thead>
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
                    {d.status === 'expiring' && d.daysLeft != null && <span className="ml-2 text-xs text-slate-500">{d.daysLeft} hari lagi</span>}
                  </td>
                  <td>{(d.attachments || []).map((a) => a.name).join(', ') || '—'}</td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </Card>

      <Card title="Kapasitas">
        {v.capacityComplete === false && <Alert tone="warning" className="mb-4">Kapasitas belum lengkap; kendaraan ini tidak dapat dipakai pada perencanaan.</Alert>}
        <Details columns="sm:grid-cols-3" items={[
          ['Berat (kg)', formatNumber(cap.weightKg)], ['Volume (m³)', formatNumber(cap.volumeM3, 2)], ['Luas bak (m²)', formatNumber(cap.deckAreaM2, 2)],
          ['Dimensi bak (m)', dims.length_m || dims.width_m || dims.height_m ? [dims.length_m, dims.width_m, dims.height_m].map((x) => x ?? '—').join(' × ') : '—'],
          ['Perlengkapan', (v.equipment || []).join(', ') || '—'], ['Muatan diizinkan', (v.eligibleCargo || []).join(', ') || '—'],
        ]} />
      </Card>

      <div className="grid gap-5 lg:grid-cols-2">
        <Card title="Perjalanan terakhir" bodyClassName="">
          {(v.history?.trips || []).length === 0 ? <p className="p-5 text-sm text-slate-500">Belum ada perjalanan.</p> : (
            <table className="table">
              <caption className="sr-only">Perjalanan terakhir</caption>
              <thead><tr><th scope="col">Tanggal</th><th scope="col">Kode</th><th scope="col">Status</th></tr></thead>
              <tbody>
                {v.history.trips.map((t, i) => (
                  <tr key={t.id || i}><td>{formatDate(t.tripDate)}</td><td>{t.code || '—'}</td><td><StatusBadge kind="trip" status={t.status} /></td></tr>
                ))}
              </tbody>
            </table>
          )}
        </Card>
        <Card title="Riwayat status" bodyClassName="">
          {(v.history?.statusChanges || []).length === 0 ? <p className="p-5 text-sm text-slate-500">Belum ada perubahan status.</p> : (
            <ul className="divide-y divide-slate-100 text-sm">
              {v.history.statusChanges.map((c, i) => (
                <li key={i} className="px-5 py-3">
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
