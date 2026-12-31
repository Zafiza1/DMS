import { tr } from '../i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { clearReadinessWarning, listReadinessWarnings } from '../api/fleet'
import { listWorkOrders } from '../api/workOrders'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { Alert, Badge, Card, EmptyState, Loading, PageHeader, Segmented } from '../components/ui'
import { formatDate, formatDateTime } from '../format'
import { violationTitle } from '../labels'
import { SUPERVISOR_ONLY, retryNetworkOnly } from './FleetModel'
import { crewNames, timeOf } from './WorkOrderModel'

export const WARNING_LABELS = {
  get VEHICLE_DOCUMENT_EXPIRED() { return tr('Dokumen kendaraan kedaluwarsa', 'Vehicle document expired') },
  get CREW_DOCUMENT_EXPIRED() { return tr('Dokumen kru kedaluwarsa', 'Crew document expired') },
  get CHECKLIST_NONCRITICAL_FAILED() { return tr('Butir pemeriksaan tidak kritis gagal', 'Non-critical checklist item failed') },
}
const DOCUMENTS = { stnk: 'STNK', kir: 'KIR', get insurance() { return tr('Asuransi', 'Insurance') }, get license() { return tr('SIM', 'Licence') }, get checklist() { return tr('Daftar periksa', 'Checklist') } }
export const CLEARABLE = 'CHECKLIST_NONCRITICAL_FAILED'

/**
 * Readiness warnings SCR-16 (FR-025b): open warnings for approved trips that have not started.
 * Supervisor and Manager read them; only the Supervisor clears a failed non-critical checklist flag,
 * with a note of 10-500 characters that goes to the audit trail.
 */
export default function Readiness() {
  const { can } = useAuth()
  const allowed = can('readiness:view')
  const canClear = can(...SUPERVISOR_ONLY)
  const [params, setParams] = useSearchParams()
  const status = params.get('status') || 'open'
  const cursor = params.get('cursor') || ''
  const { data, isLoading, error } = useQuery({
    queryKey: ['readiness-warnings', status, cursor],
    queryFn: () => listReadinessWarnings({ status, ...(cursor && { cursor }) }),
    enabled: allowed,
    retry: retryNetworkOnly,
  })

  if (!allowed) {
    return <Alert tone="warning" title={tr('Tidak ada akses', 'No access')}>{tr('Anda tidak memiliki akses ke peringatan kesiapan. Halaman ini untuk Supervisor dan Manajer.', 'You do not have access to readiness warnings. This page is for Supervisors and Managers.')}</Alert>
  }
  const rows = data?.data || []
  const next = data?.meta?.nextCursor
  const setStatus = (v) => setParams(v === 'open' ? {} : { status: v })

  return (
    <div className="space-y-3">
      <PageHeader title={tr('Kesiapan perjalanan', 'Trip readiness')} />
      {can('trip:view') && <Departures />}
      {error && <Alert tone="error">{tr('Peringatan tidak dapat dimuat', 'Warnings could not be loaded')}: {error.message}</Alert>}
      <Card bodyClassName="" title={tr('Peringatan dokumen dan pemeriksaan', 'Document and check warnings')}
        actions={<Segmented label="Status" value={status} onChange={setStatus}
          options={[['open', tr('Terbuka', 'Open')], ['resolved', tr('Selesai', 'Resolved')], ['all', tr('Semua', 'All')]]} />}>
        {isLoading ? <div className="px-4"><Loading label={tr('Memuat peringatan…', 'Loading warnings…')} /></div> : rows.length === 0 ? (
          <EmptyState icon="checkCircle" title={tr('Tidak ada peringatan', 'No warnings')}>{tr('Tidak ada dokumen kedaluwarsa atau butir pemeriksaan yang gagal.', 'No expired documents or failed checklist items.')}</EmptyState>
        ) : (
          <TableColumns id="readiness">
            <table className="table">
              <caption className="sr-only">{tr('Peringatan kesiapan', 'Readiness warnings')}</caption>
              <thead>
                <tr><th scope="col">{tr('Perjalanan', 'Trip')}</th><th scope="col">{tr('Tanggal', 'Date')}</th><th scope="col">{tr('Sumber daya', 'Resources')}</th><th scope="col">{tr('Peringatan', 'Warning')}</th><th scope="col">{tr('Berlaku sampai', 'Valid until')}</th><th scope="col">Status</th>{canClear && <th scope="col"><span className="sr-only">{tr('Aksi', 'Action')}</span></th>}</tr>
              </thead>
              <tbody>
                {rows.map((w) => <WarningRow key={w.id} w={w} canClear={canClear} />)}
              </tbody>
            </table>
          </TableColumns>
        )}
        {(next || cursor) && (
          <div className="flex justify-between border-t border-slate-100 px-4 py-3">
            <button type="button" className="btn btn-secondary" disabled={!cursor} onClick={() => setParams(status === 'open' ? {} : { status })}>{tr('Awal', 'First')}</button>
            <button type="button" className="btn btn-secondary" disabled={!next} onClick={() => setParams({ ...(status !== 'open' && { status }), cursor: next })}>{tr('Berikutnya', 'Next')}</button>
          </div>
        )}
      </Card>
    </div>
  )
}

/** Approved trips that still have to depart, the next one first, with what is missing on each. */
function Departures() {
  const { data, isLoading, error } = useQuery({ queryKey: ['work-orders', 'open'], queryFn: () => listWorkOrders('open=1'), retry: retryNetworkOnly })
  const rows = data?.data || []
  return (
    <Card title={tr('Menunggu berangkat', 'Waiting to depart')} bodyClassName="">
      {error ? <div className="p-4"><Alert tone="error">{tr('Perjalanan tidak dapat dimuat', 'Trips could not be loaded')}: {error.message}</Alert></div>
        : isLoading ? <div className="px-4"><Loading /></div>
          : rows.length === 0 ? <EmptyState icon="truck" title={tr('Tidak ada perjalanan yang menunggu berangkat', 'No trips waiting to depart')} />
            : (
              <ul className="divide-y divide-line">
                {rows.map((w) => <Departure key={w.id} w={w} />)}
              </ul>
            )}
      {data?.meta?.next_cursor && <p className="border-t border-line px-5 py-3 text-sm text-slate-500">{tr(`Menampilkan ${rows.length} perjalanan terdekat. `, `Showing the next ${rows.length} trips. `)}<Link to="/work-orders" className="link">{tr('Semua surat perintah kerja', 'All work orders')}</Link></p>}
    </Card>
  )
}

function Departure({ w }) {
  const driver = crewNames(w.crew, true)
  // Without a driver nobody can check in, so choosing the crew is the one thing to do first.
  const missing = driver ? w.blockers : w.blockers.filter((code) => code !== 'CREW_NOT_CHECKED_IN')
  return (
    <li className="flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3.5" data-testid="departure-row">
      <div className="w-32 shrink-0">
        <p className="text-sm font-semibold text-slate-900">{formatDate(w.tripDate)}</p>
        <p className="text-xs text-slate-500">{timeOf(w.departAt)}</p>
      </div>
      <div className="min-w-48 flex-1">
        <p className="text-sm font-medium text-slate-900">{w.vehicle?.plateNo || '—'} · {driver || tr('Sopir belum dipilih', 'No driver chosen')}</p>
        <p className="text-xs text-slate-500">{w.spkNo} · {w.tripCode}</p>
      </div>
      <div className="flex flex-1 basis-72 flex-wrap gap-1.5">
        {!driver && <Badge tone="red">{tr('Belum punya sopir', 'No driver')}</Badge>}
        {missing.map((code) => <Badge key={code} tone="amber">{violationTitle(code)}</Badge>)}
        {w.blockers.length === 0 && <Badge tone="emerald">{tr('Siap berangkat', 'Ready to depart')}</Badge>}
      </div>
      {driver ? <Link to={`/readiness/trips/${w.id}?plan=${w.plan.id}`} className="btn btn-secondary">{tr('Lengkapi', 'Complete')}</Link>
        : <Link to={`/work-orders/${w.id}`} className="btn btn-secondary">{tr('Pilih sopir', 'Choose driver')}</Link>}
    </li>
  )
}

function WarningRow({ w, canClear }) {
  const [open, setOpen] = useState(false)
  const clearable = canClear && w.code === CLEARABLE && !w.resolvedAt
  return (
    <>
      <tr data-testid="warning-row">
        <td><Link to={`/readiness/trips/${w.tripId}`} className="link font-mono text-xs">{w.tripCode || tr('Perjalanan', 'Trip')}</Link></td>
        <td>{formatDate(w.tripDate)}</td>
        <td>{w.resourceName || '—'} <span className="text-xs text-slate-500">({w.resourceType === 'vehicle' ? tr('kendaraan', 'vehicle') : tr('kru', 'crew')})</span></td>
        <td>{WARNING_LABELS[w.code] || w.code}{w.document && <span className="text-xs text-slate-500"> · {DOCUMENTS[w.document] || w.document}</span>}</td>
        <td>{formatDate(w.expiresOn)}</td>
        <td>{w.resolvedAt ? <Badge tone="emerald" dot>{tr('Selesai', 'Resolved')} {formatDateTime(w.resolvedAt)}</Badge> : <Badge tone="amber" dot>{tr('Terbuka', 'Open')}</Badge>}</td>
        {canClear && (
          <td>{clearable && <button type="button" className="btn btn-secondary" aria-expanded={open} onClick={() => setOpen(!open)}>{tr('Tutup peringatan', 'Close warning')}</button>}</td>
        )}
      </tr>
      {open && clearable && <tr><td colSpan={7}><ClearForm warning={w} onDone={() => setOpen(false)} /></td></tr>}
    </>
  )
}

export function ClearForm({ warning, onDone }) {
  const qc = useQueryClient()
  const [note, setNote] = useState('')
  const clear = useMutation({
    mutationFn: () => clearReadinessWarning(warning.id, note.trim()),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['readiness-warnings'] })
      qc.invalidateQueries({ queryKey: ['trip-readiness'] })
      onDone()
    },
  })
  const length = note.trim().length
  const valid = length >= 10 && length <= 500
  return (
    <form onSubmit={(e) => { e.preventDefault(); if (valid) clear.mutate() }} className="flex flex-col gap-2 py-2 text-sm" aria-label={tr('Tutup peringatan kesiapan', 'Close readiness warning')}>
      <label className="flex flex-col gap-1">
        <span className="text-xs font-medium text-slate-600">{tr('Catatan penutupan (10-500 karakter) *', 'Closing note (10-500 characters) *')}</span>
        <textarea value={note} onChange={(e) => setNote(e.target.value)} rows={2} maxLength={500} className="border px-3 py-2" />
      </label>
      <div className="flex items-center gap-3">
        <button type="submit" className="btn btn-primary" disabled={!valid || clear.isPending}>{clear.isPending ? tr('Menyimpan…', 'Saving…') : tr('Tutup peringatan', 'Close warning')}</button>
        <span className="text-xs text-slate-500">{length}/500</span>
        {clear.error && <span role="alert" className="text-xs font-medium text-red-600">{clear.error.status === 409 ? tr('Peringatan sudah ditutup.', 'The warning is closed.') : clear.error.message}</span>}
      </div>
    </form>
  )
}
