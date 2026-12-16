import { useMutation, useQuery } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { getCrewMember, listCrewLeaves, revealCrewPii } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Badge, Card, Details, Loading, PageHeader } from '../components/ui'
import { formatDate } from '../format'
import { CREW_ROLES, FLEET_MAINTAINERS, PII_FIELDS, PII_VIEWERS, documentStatus, loadErrorMessage, retryNetworkOnly } from './FleetModel'

/** The revealed value is hidden again after this long (PC-03: shortest possible exposure). */
export const REVEAL_SECONDS = 30

/**
 * Crew detail SCR-13 (FR-021, PC-03). KTP and SIM numbers arrive masked and only for Supervisor and
 * Super Admin; "Tampilkan" asks the server for one field at a time (audited, 30 per hour). The
 * revealed value lives in component state only, never in the query cache, and hides again by itself.
 */
export default function FleetCrewDetail() {
  const { id } = useParams()
  const { hasRole } = useAuth()
  const canEdit = hasRole(...FLEET_MAINTAINERS)
  const canSeePii = hasRole(...PII_VIEWERS)
  const { data, isLoading, error } = useQuery({
    queryKey: ['crew-member', id], queryFn: () => getCrewMember(id), retry: retryNetworkOnly,
  })
  const leaves = useQuery({
    queryKey: ['crew-leaves', id], queryFn: () => listCrewLeaves(id), retry: retryNetworkOnly,
  })

  if (isLoading) return <Loading label="Memuat data kru…" />
  if (error) return <Alert tone="error" title="Data kru tidak dapat dibuka">{loadErrorMessage(error)}</Alert>
  const m = data.data
  const license = documentStatus(m.licenseStatus)
  const roleLabel = Object.fromEntries(CREW_ROLES)[m.role] || m.role

  return (
    <div className="space-y-5">
      <PageHeader
        back={{ to: '/fleet/crew', label: 'Pengemudi & kru' }}
        title={m.name}
        meta={m.isActive ? <Badge tone="emerald" dot>Aktif</Badge> : <Badge tone="slate" dot>Nonaktif</Badge>}
        actions={canEdit && <Link to={`/fleet/crew/${m.id}/edit`} className="btn btn-secondary">Ubah</Link>}
      />

      <Card title="Identitas">
        <Details items={[
          ['Peran', roleLabel],
          ['Aplikasi pengemudi', m.hasLogin ? 'Tertaut' : 'Belum tertaut'],
          ['Status SIM', <Badge key="s" tone={license.tone} dot>{license.label}</Badge>],
          m.licenseClass !== undefined && ['Golongan SIM', m.licenseClass || '—'],
          m.licenseExpiresOn !== undefined && ['SIM berlaku sampai', formatDate(m.licenseExpiresOn)],
          canSeePii && ['Telepon', m.phone || '—'],
        ]} />
      </Card>

      {canSeePii ? (
        <Card title="Data pribadi" description="Disamarkan. Setiap penayangan dicatat dalam jejak audit.">
          <ul className="space-y-3 text-sm">
            <PiiRow crewId={m.id} field="id_number" masked={m.idNumberMasked} />
            <PiiRow crewId={m.id} field="license_no" masked={m.licenseNoMasked} />
          </ul>
        </Card>
      ) : (
        <Alert tone="info">Nomor KTP, SIM, dan telepon hanya tersedia untuk Supervisor dan Super Admin.</Alert>
      )}

      <Card title="Cuti dan ketidaktersediaan" bodyClassName="">
        {leaves.isLoading ? <div className="px-5"><Loading /></div> : leaves.error ? (
          <p className="p-5 text-sm text-slate-500">Cuti tidak dapat dimuat.</p>
        ) : (leaves.data?.data || []).length === 0 ? (
          <p className="p-5 text-sm text-slate-500">Tidak ada cuti tercatat.</p>
        ) : (
          <table className="table">
            <caption className="sr-only">Daftar cuti</caption>
            <thead><tr><th scope="col">Dari</th><th scope="col">Sampai</th><th scope="col">Keterangan</th></tr></thead>
            <tbody>
              {leaves.data.data.map((l) => (
                <tr key={l.id}><td>{formatDate(l.from)}</td><td>{formatDate(l.to)}</td><td>{canSeePii && l.reason ? l.reason : l.label}</td></tr>
              ))}
            </tbody>
          </table>
        )}
      </Card>
    </div>
  )
}

/** One masked field with an explicit reveal action; the value is held in state and wiped on a timer and on unmount. */
export function PiiRow({ crewId, field, masked }) {
  const [value, setValue] = useState(null)
  const timer = useRef(null)
  const hide = () => { clearTimeout(timer.current); setValue(null) }
  useEffect(() => () => clearTimeout(timer.current), [])
  const reveal = useMutation({
    mutationFn: () => revealCrewPii(crewId, field),
    onSuccess: (res) => {
      setValue(res.data.value)
      clearTimeout(timer.current)
      timer.current = setTimeout(() => setValue(null), REVEAL_SECONDS * 1000)
    },
  })
  const label = PII_FIELDS[field]
  const limited = reveal.error?.status === 429
  return (
    <li className="flex flex-wrap items-center gap-3">
      <span className="w-12 text-xs font-medium tracking-wide text-slate-500 uppercase">{label}</span>
      <span className="font-mono" data-testid={`pii-${field}`}>{value ?? masked ?? '—'}</span>
      {value == null ? (
        <button type="button" className="btn btn-secondary" disabled={reveal.isPending} onClick={() => reveal.mutate()}
          aria-label={`Tampilkan nomor ${label}`}>
          <Icon name="eye" />{reveal.isPending ? 'Memuat…' : 'Tampilkan'}
        </button>
      ) : (
        <button type="button" className="btn btn-secondary" onClick={hide} aria-label={`Sembunyikan nomor ${label}`}>
          Sembunyikan
        </button>
      )}
      {value != null && <span className="text-xs text-slate-500">Disembunyikan otomatis dalam {REVEAL_SECONDS} detik.</span>}
      {reveal.error && (
        <span role="alert" className="text-xs font-medium text-red-600">
          {limited ? 'Batas penayangan per jam tercapai. Coba lagi nanti.' : reveal.error.status === 403 ? 'Anda tidak berhak menampilkan data ini.' : 'Data tidak dapat ditampilkan.'}
        </span>
      )}
    </li>
  )
}
