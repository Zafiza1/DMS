import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useParams, useSearchParams } from 'react-router-dom'
import { checkInOnBehalf, getTripReadiness, recordLoadingCheck } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import { Alert, Badge, Card, Loading, PageHeader } from '../components/ui'
import { formatDateTime } from '../format'
import { violationTitle } from '../labels'
import { BLOCK_LABELS, loadErrorMessage, retryNetworkOnly } from './FleetModel'

const codeOf = (r) => (typeof r === 'string' ? r : r?.code)

/**
 * Trip readiness SCR-16 (FR-025a): can the trip start, what is blocking it, who has checked in, the
 * checklist result, and the loading check form for the Supervisor (not the plan's creator, submitter
 * or approver: the server refuses those with SOD_LOADING_CHECK). The plan id comes from `?plan=`
 * because the readiness answer does not carry it.
 */
export default function ReadinessTrip() {
  const { tripId } = useParams()
  const [params] = useSearchParams()
  const planId = params.get('plan')
  const { can } = useAuth()
  const canCheckIn = can('readiness:record-on-behalf')
  const canLoadingCheck = can('plan:loading-check')
  const { data, isLoading, error } = useQuery({
    queryKey: ['trip-readiness', tripId], queryFn: () => getTripReadiness(tripId), retry: retryNetworkOnly,
  })

  if (isLoading) return <Loading label="Memuat kesiapan…" />
  if (error) return <Alert tone="error" title="Kesiapan tidak dapat dibuka">{loadErrorMessage(error)}</Alert>
  const r = data.data

  return (
    <div className="space-y-5">
      <PageHeader
        back={{ to: '/schedule', label: 'Jadwal armada' }}
        title={`Kesiapan ${r.tripCode || 'perjalanan'}`}
        meta={r.startable ? <Badge tone="emerald" dot>Siap berangkat</Badge> : <Badge tone="red" dot>Belum siap</Badge>}
      />

      {(r.reasons || []).length > 0 && (
        <Alert tone="error" title="Penghalang keberangkatan">
          <ul className="list-inside list-disc">{r.reasons.map((x, i) => <li key={i}>{violationTitle(codeOf(x))}</li>)}</ul>
        </Alert>
      )}
      {(r.warnings || []).length > 0 && (
        <Alert tone="warning" title="Peringatan">
          <ul className="list-inside list-disc">{r.warnings.map((x, i) => <li key={i}>{violationTitle(codeOf(x))}</li>)}</ul>
        </Alert>
      )}
      {(r.blocks || []).length > 0 && (
        <Alert tone="warning" title="Kendaraan sedang diblokir">
          <ul className="list-inside list-disc">{r.blocks.map((b) => <li key={b.id}>{BLOCK_LABELS[b.type] || b.type}{b.reason ? `: ${b.reason}` : ''}</li>)}</ul>
        </Alert>
      )}

      <Card title="Check-in kru" bodyClassName="">
        {(r.checkIns || []).length === 0 ? <p className="p-5 text-sm text-slate-500">Belum ada kru pada perjalanan ini.</p> : (
          <ul className="divide-y divide-slate-100 text-sm">
            {r.checkIns.map((c) => <CheckInRow key={c.crewMemberId} c={c} tripId={tripId} canRecord={canCheckIn} />)}
          </ul>
        )}
      </Card>

      <Card title="Checklist kendaraan" bodyClassName="">
        {!r.checklist ? <p className="p-5 text-sm text-slate-500">Checklist belum dikirim oleh pengemudi.</p> : (
          <table className="table">
            <caption className="sr-only">Hasil checklist</caption>
            <thead><tr><th scope="col">Item</th><th scope="col">Hasil</th><th scope="col">Catatan</th></tr></thead>
            <tbody>
              {r.checklist.results.map((i) => (
                <tr key={i.key}>
                  <td>{i.label}{i.critical && <Badge tone="red" className="ml-2">Kritis</Badge>}</td>
                  <td>{i.ok ? <Badge tone="emerald" dot>OK</Badge> : <Badge tone="red" dot>Gagal</Badge>}</td>
                  <td>{i.note || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </Card>

      <LoadingCheck readiness={r} tripId={tripId} planId={planId} canRecord={canLoadingCheck} />
    </div>
  )
}

function CheckInRow({ c, tripId, canRecord }) {
  const qc = useQueryClient()
  const checkIn = useMutation({
    mutationFn: () => checkInOnBehalf(tripId, c.crewMemberId),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['trip-readiness', tripId] }),
  })
  return (
    <li className="flex flex-wrap items-center gap-3 px-5 py-3">
      <span className="font-medium text-slate-800">{c.name}</span>
      <span className="text-xs text-slate-500">{c.role}</span>
      {c.checkedIn
        ? <Badge tone="emerald" dot>Check-in {formatDateTime(c.receivedAt)}{c.onBehalf ? ' (diwakilkan)' : ''}</Badge>
        : <Badge tone="amber" dot>Belum check-in</Badge>}
      {!c.checkedIn && canRecord && (
        <button type="button" className="btn btn-secondary" disabled={checkIn.isPending} onClick={() => checkIn.mutate()}>Catat check-in</button>
      )}
      {checkIn.error && <span role="alert" className="text-xs font-medium text-red-600">{checkIn.error.message}</span>}
    </li>
  )
}

function LoadingCheck({ readiness: r, tripId, planId, canRecord }) {
  const qc = useQueryClient()
  const [result, setResult] = useState('ok')
  const [note, setNote] = useState('')
  const save = useMutation({
    mutationFn: () => recordLoadingCheck(planId, { trip_id: tripId, result, note: note.trim() || null }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['trip-readiness', tripId] }),
  })
  if (!r.loadingCheckRequired && !r.loadingCheck) return null
  const done = r.loadingCheck
  return (
    <Card title="Pengecekan muatan" description="Wajib untuk muatan berbahaya (tabung gas, B3).">
      {done && (
        <p className="mb-3 text-sm">
          {done.result === 'ok' ? <Badge tone="emerald" dot>Muatan sesuai</Badge> : <Badge tone="red" dot>Muatan tidak sesuai</Badge>}
          <span className="ml-2 text-slate-500">{formatDateTime(done.checkedAt)}{done.note ? ` · ${done.note}` : ''}</span>
        </p>
      )}
      {canRecord ? (
        !planId ? <Alert tone="info">Buka halaman ini dari jadwal armada atau rencana agar pengecekan muatan dapat dicatat.</Alert> : (
          <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label="Pengecekan muatan" className="flex max-w-xl flex-col gap-3 text-sm">
            <fieldset className="flex gap-4">
              <legend className="mb-1 text-xs font-medium text-slate-600">Hasil</legend>
              <label className="flex items-center gap-2"><input type="radio" name="result" checked={result === 'ok'} onChange={() => setResult('ok')} />Sesuai</label>
              <label className="flex items-center gap-2"><input type="radio" name="result" checked={result === 'not_ok'} onChange={() => setResult('not_ok')} />Tidak sesuai</label>
            </fieldset>
            <label className="flex flex-col gap-1">
              <span className="text-xs font-medium text-slate-600">Catatan</span>
              <textarea value={note} onChange={(e) => setNote(e.target.value)} rows={2} maxLength={1000} className="border px-3 py-2" />
            </label>
            <div className="flex items-center gap-3">
              <button type="submit" className="btn btn-primary" disabled={save.isPending}>{done ? 'Perbarui pengecekan' : 'Simpan pengecekan'}</button>
              {save.isSuccess && <span role="status" className="font-medium text-emerald-700">Tersimpan</span>}
              {save.error && <span role="alert" className="text-xs font-medium text-red-600">{save.error.status === 403 ? 'Anda tidak boleh mengecek rencana yang Anda buat, ajukan, atau setujui.' : save.error.message}</span>}
            </div>
          </form>
        )
      ) : !done && <p className="text-sm text-slate-500">Menunggu pengecekan oleh Supervisor.</p>}
    </Card>
  )
}
