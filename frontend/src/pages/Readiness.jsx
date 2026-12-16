import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { clearReadinessWarning, listReadinessWarnings } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import { Alert, Badge, Card, EmptyState, Loading, PageHeader, Segmented } from '../components/ui'
import { formatDate, formatDateTime } from '../format'
import { SUPERVISOR_ONLY, retryNetworkOnly } from './FleetModel'

export const WARNING_LABELS = {
  VEHICLE_DOCUMENT_EXPIRED: 'Dokumen kendaraan kedaluwarsa',
  CREW_DOCUMENT_EXPIRED: 'Dokumen kru kedaluwarsa',
  CHECKLIST_NONCRITICAL_FAILED: 'Item checklist tidak kritis gagal',
}
const DOCUMENTS = { stnk: 'STNK', kir: 'KIR', insurance: 'Asuransi', license: 'SIM', checklist: 'Checklist' }
export const CLEARABLE = 'CHECKLIST_NONCRITICAL_FAILED'

/**
 * Readiness warnings SCR-16 (FR-025b): open warnings for approved trips that have not started.
 * Supervisor and Manager read them; only the Supervisor clears a failed non-critical checklist flag,
 * with a note of 10-500 characters that goes to the audit trail.
 */
export default function Readiness() {
  const { hasRole } = useAuth()
  const allowed = hasRole('supervisor', 'manager')
  const canClear = hasRole(...SUPERVISOR_ONLY)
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
    return <Alert tone="warning" title="Tidak ada akses">Anda tidak memiliki akses ke peringatan kesiapan. Halaman ini untuk Supervisor dan Manager.</Alert>
  }
  const rows = data?.data || []
  const next = data?.meta?.nextCursor
  const setStatus = (v) => setParams(v === 'open' ? {} : { status: v })

  return (
    <div className="space-y-4">
      <PageHeader title="Kesiapan perjalanan" description="Peringatan dari pengecekan harian untuk perjalanan yang sudah disetujui dan belum berangkat." />
      <Segmented label="Status" value={status} onChange={setStatus}
        options={[['open', 'Terbuka'], ['resolved', 'Selesai'], ['all', 'Semua']]} />
      {error && <Alert tone="error">Peringatan tidak dapat dimuat: {error.message}</Alert>}
      <Card bodyClassName="">
        {isLoading ? <div className="px-5"><Loading label="Memuat peringatan…" /></div> : rows.length === 0 ? (
          <EmptyState icon="checkCircle" title="Tidak ada peringatan">Semua perjalanan yang akan datang memenuhi syarat kesiapan.</EmptyState>
        ) : (
          <div className="overflow-x-auto">
            <table className="table">
              <caption className="sr-only">Peringatan kesiapan</caption>
              <thead>
                <tr><th scope="col">Perjalanan</th><th scope="col">Tanggal</th><th scope="col">Sumber daya</th><th scope="col">Peringatan</th><th scope="col">Berlaku sampai</th><th scope="col">Status</th>{canClear && <th scope="col"><span className="sr-only">Aksi</span></th>}</tr>
              </thead>
              <tbody>
                {rows.map((w) => <WarningRow key={w.id} w={w} canClear={canClear} />)}
              </tbody>
            </table>
          </div>
        )}
        {(next || cursor) && (
          <div className="flex justify-between border-t border-slate-100 px-5 py-3">
            <button type="button" className="btn btn-secondary" disabled={!cursor} onClick={() => setParams(status === 'open' ? {} : { status })}>Awal</button>
            <button type="button" className="btn btn-secondary" disabled={!next} onClick={() => setParams({ ...(status !== 'open' && { status }), cursor: next })}>Berikutnya</button>
          </div>
        )}
      </Card>
    </div>
  )
}

function WarningRow({ w, canClear }) {
  const [open, setOpen] = useState(false)
  const clearable = canClear && w.code === CLEARABLE && !w.resolvedAt
  return (
    <>
      <tr data-testid="warning-row">
        <td><Link to={`/readiness/trips/${w.tripId}`} className="link font-mono text-xs">{w.tripCode || 'Perjalanan'}</Link></td>
        <td>{formatDate(w.tripDate)}</td>
        <td>{w.resourceName || '—'} <span className="text-xs text-slate-500">({w.resourceType === 'vehicle' ? 'kendaraan' : 'kru'})</span></td>
        <td>{WARNING_LABELS[w.code] || w.code}{w.document && <span className="text-xs text-slate-500"> · {DOCUMENTS[w.document] || w.document}</span>}</td>
        <td>{formatDate(w.expiresOn)}</td>
        <td>{w.resolvedAt ? <Badge tone="emerald" dot>Selesai {formatDateTime(w.resolvedAt)}</Badge> : <Badge tone="amber" dot>Terbuka</Badge>}</td>
        {canClear && (
          <td>{clearable && <button type="button" className="btn btn-secondary" aria-expanded={open} onClick={() => setOpen(!open)}>Tutup peringatan</button>}</td>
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
    <form onSubmit={(e) => { e.preventDefault(); if (valid) clear.mutate() }} className="flex flex-col gap-2 py-2 text-sm" aria-label="Tutup peringatan kesiapan">
      <label className="flex flex-col gap-1">
        <span className="text-xs font-medium text-slate-600">Catatan penutupan (10-500 karakter) *</span>
        <textarea value={note} onChange={(e) => setNote(e.target.value)} rows={2} maxLength={500} className="border px-3 py-2" />
      </label>
      <div className="flex items-center gap-3">
        <button type="submit" className="btn btn-primary" disabled={!valid || clear.isPending}>{clear.isPending ? 'Menyimpan…' : 'Tutup peringatan'}</button>
        <span className="text-xs text-slate-500">{length}/500</span>
        {clear.error && <span role="alert" className="text-xs font-medium text-red-600">{clear.error.status === 409 ? 'Peringatan sudah ditutup.' : clear.error.message}</span>}
      </div>
    </form>
  )
}
