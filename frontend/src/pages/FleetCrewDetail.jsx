import { useMutation, useQuery } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { getCrewMember, listCrewLeaves, revealCrewPii } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import Icon from '../components/Icon'
import { Alert, Badge, Card, Details, Loading, PageHeader } from '../components/ui'
import { formatDate } from '../format'
import { CREW_ROLES, FLEET_MAINTAINERS, PII_FIELDS, PII_VIEWERS, documentStatus, loadErrorMessage, retryNetworkOnly } from './FleetModel'
import { tr } from '../i18n'

/** The revealed value is hidden again after this long (PC-03: shortest possible exposure). */
export const REVEAL_SECONDS = 30

/**
 * Crew detail SCR-13 (FR-021, PC-03). KTP and SIM numbers arrive masked and only for Supervisor and
 * Super Admin; "Tampilkan" asks the server for one field at a time (audited, 30 per hour). The
 * revealed value lives in component state only, never in the query cache, and hides again by itself.
 */
export default function FleetCrewDetail() {
  const { id } = useParams()
  const { can } = useAuth()
  const canEdit = can(...FLEET_MAINTAINERS)
  const canSeePii = can(...PII_VIEWERS)
  const { data, isLoading, error } = useQuery({
    queryKey: ['crew-member', id], queryFn: () => getCrewMember(id), retry: retryNetworkOnly,
  })
  const leaves = useQuery({
    queryKey: ['crew-leaves', id], queryFn: () => listCrewLeaves(id), retry: retryNetworkOnly,
  })

  if (isLoading) return <Loading label={tr('Memuat data kru…', 'Loading crew data…')} />
  if (error) return <Alert tone="error" title={tr('Data kru tidak dapat dibuka', 'Crew data could not be opened')}>{loadErrorMessage(error)}</Alert>
  const m = data.data
  const license = documentStatus(m.licenseStatus)
  const roleLabel = Object.fromEntries(CREW_ROLES)[m.role] || m.role

  return (
    <div className="space-y-3">
      <PageHeader
        back={{ to: '/fleet/crew', label: tr('Sopir & kru', 'Drivers & crew') }}
        title={m.name}
        meta={m.isActive ? <Badge tone="emerald" dot>{tr('Aktif', 'Active')}</Badge> : <Badge tone="slate" dot>{tr('Nonaktif', 'Inactive')}</Badge>}
        actions={<>
          {m.employeeId && can('employee:view') && <Link to={`/employees/${m.employeeId}`} className="btn btn-secondary">{tr('Data karyawan', 'Employee data')}</Link>}
          {canEdit && <Link to={`/fleet/crew/${m.id}/edit`} className="btn btn-secondary">{tr('Ubah', 'Edit')}</Link>}
        </>}
      />

      <Card title={tr('Identitas', 'Identity')}>
        <Details items={[
          [tr('Peran', 'Role'), roleLabel],
          [tr('Aplikasi sopir', 'Driver app'), m.hasLogin ? tr('Tertaut', 'Linked') : tr('Belum tertaut', 'Not linked')],
          [tr('Status SIM', 'Licence status'), <Badge key="s" tone={license.tone} dot>{license.label}</Badge>],
          m.licenseClass !== undefined && [tr('Golongan SIM', 'Licence class'), m.licenseClass || '—'],
          m.licenseExpiresOn !== undefined && [tr('SIM berlaku sampai', 'Licence valid until'), formatDate(m.licenseExpiresOn)],
          canSeePii && [tr('Telepon', 'Phone'), m.phone || '—'],
        ]} />
      </Card>

      {canSeePii ? (
        <Card title={tr('Data pribadi', 'Personal data')} description={tr('Disamarkan. Setiap penayangan dicatat dalam jejak audit.', 'Masked. Every reveal is recorded in the audit trail.')}>
          <ul className="space-y-3 text-sm">
            <PiiRow crewId={m.id} field="id_number" masked={m.idNumberMasked} />
            <PiiRow crewId={m.id} field="license_no" masked={m.licenseNoMasked} />
          </ul>
        </Card>
      ) : (
        <Alert tone="info">{tr('Nomor KTP, SIM, dan telepon hanya tersedia untuk Supervisor dan Super Admin.', 'KTP, licence and phone numbers are only available to Supervisors and Super Admins.')}</Alert>
      )}

      <Card title={tr('Cuti dan ketidaktersediaan', 'Leave and unavailability')} bodyClassName="">
        {leaves.isLoading ? <div className="px-4"><Loading /></div> : leaves.error ? (
          <p className="p-4 text-sm text-slate-500">{tr('Cuti tidak dapat dimuat.', 'Leave could not be loaded.')}</p>
        ) : (leaves.data?.data || []).length === 0 ? (
          <p className="p-4 text-sm text-slate-500">{tr('Tidak ada cuti tercatat.', 'No leave recorded.')}</p>
        ) : (
          <TableColumns id="crew-leave"><table className="table">
            <caption className="sr-only">{tr('Daftar cuti', 'Leave list')}</caption>
            <thead><tr><th scope="col">{tr('Dari', 'From')}</th><th scope="col">{tr('Sampai', 'To')}</th><th scope="col">{tr('Keterangan', 'Notes')}</th></tr></thead>
            <tbody>
              {leaves.data.data.map((l) => (
                <tr key={l.id}><td>{formatDate(l.from)}</td><td>{formatDate(l.to)}</td><td>{canSeePii && l.reason ? l.reason : l.label}</td></tr>
              ))}
            </tbody>
          </table></TableColumns>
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
          aria-label={tr(`Tampilkan nomor ${label}`, `Show ${label} number`)}>
          <Icon name="eye" />{reveal.isPending ? tr('Memuat…', 'Loading…') : tr('Tampilkan', 'Show')}
        </button>
      ) : (
        <button type="button" className="btn btn-secondary" onClick={hide} aria-label={tr(`Sembunyikan nomor ${label}`, `Hide ${label} number`)}>
          {tr('Sembunyikan', 'Hide')}
        </button>
      )}
      {value != null && <span className="text-xs text-slate-500">{tr(`Disembunyikan otomatis dalam ${REVEAL_SECONDS} detik.`, `Hidden again in ${REVEAL_SECONDS} seconds.`)}</span>}
      {reveal.error && (
        <span role="alert" className="text-xs font-medium text-red-600">
          {limited ? tr('Batas penayangan per jam tercapai. Coba lagi nanti.', 'Hourly reveal limit reached. Try again later.') : reveal.error.status === 403 ? tr('Anda tidak berhak menampilkan data ini.', 'You are not allowed to reveal this data.') : tr('Data tidak dapat ditampilkan.', 'The data could not be shown.')}
        </span>
      )}
    </li>
  )
}
