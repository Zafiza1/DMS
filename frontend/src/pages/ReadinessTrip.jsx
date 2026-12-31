import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useParams, useSearchParams } from 'react-router-dom'
import { checkInOnBehalf, getTripReadiness, recordLoadingCheck } from '../api/fleet'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { Alert, Badge, Card, Loading, PageHeader } from '../components/ui'
import { formatDateTime } from '../format'
import { roleLabel, violationTitle } from '../labels'
import { BLOCK_LABELS, loadErrorMessage, retryNetworkOnly } from './FleetModel'
import { tr } from '../i18n'
import TripLoading from './TripLoading'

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

  if (isLoading) return <Loading label={tr('Memuat kesiapan…', 'Loading readiness…')} />
  if (error) return <Alert tone="error" title={tr('Kesiapan tidak dapat dibuka', 'Readiness could not be opened')}>{loadErrorMessage(error)}</Alert>
  const r = data.data

  return (
    <div className="space-y-3">
      <PageHeader
        back={{ to: '/readiness', label: tr('Kesiapan perjalanan', 'Trip readiness') }}
        title={tr(`Kesiapan ${r.tripCode || 'perjalanan'}`, `Readiness ${r.tripCode || 'trip'}`)}
        meta={r.startable ? <Badge tone="emerald" dot>{tr('Siap berangkat', 'Ready to depart')}</Badge> : <Badge tone="red" dot>{tr('Belum siap', 'Not ready')}</Badge>}
      />

      {(r.reasons || []).length > 0 && (
        <Alert tone="error" title={tr('Penghalang keberangkatan', 'Departure blockers')}>
          <ul className="list-inside list-disc">{r.reasons.map((x, i) => <li key={i}>{violationTitle(codeOf(x))}</li>)}</ul>
        </Alert>
      )}
      {(r.warnings || []).length > 0 && (
        <Alert tone="warning" title={tr('Peringatan', 'Warning')}>
          <ul className="list-inside list-disc">{r.warnings.map((x, i) => <li key={i}>{violationTitle(codeOf(x))}</li>)}</ul>
        </Alert>
      )}
      {(r.blocks || []).length > 0 && (
        <Alert tone="warning" title={tr('Kendaraan sedang diblokir', 'Vehicle is blocked')}>
          <ul className="list-inside list-disc">{r.blocks.map((b) => <li key={b.id}>{BLOCK_LABELS[b.type] || b.type}{b.reason ? `: ${b.reason}` : ''}</li>)}</ul>
        </Alert>
      )}

      <Card title={tr('Kehadiran kru', 'Crew check-in')} bodyClassName="">
        {(r.checkIns || []).length === 0 ? <p className="p-4 text-sm text-slate-500">{tr('Belum ada kru pada perjalanan ini.', 'No crew on this trip yet.')}</p> : (
          <ul className="divide-y divide-slate-100 text-sm">
            {r.checkIns.map((c) => <CheckInRow key={c.crewMemberId} c={c} tripId={tripId} canRecord={canCheckIn} />)}
          </ul>
        )}
      </Card>

      <Card title={tr('Daftar periksa kendaraan', 'Vehicle checklist')} bodyClassName="">
        {!r.checklist ? <p className="p-4 text-sm text-slate-500">{tr('Daftar periksa belum dikirim oleh sopir.', 'The driver has not sent the checklist yet.')}</p> : (
          <TableColumns id="trip-checklist"><table className="table">
            <caption className="sr-only">{tr('Hasil daftar periksa', 'Checklist results')}</caption>
            <thead><tr><th scope="col">{tr('Barang', 'Item')}</th><th scope="col">{tr('Hasil', 'Result')}</th><th scope="col">{tr('Catatan', 'Note')}</th></tr></thead>
            <tbody>
              {r.checklist.results.map((i) => (
                <tr key={i.key}>
                  <td>{i.label}{i.critical && <Badge tone="red" className="ml-2">{tr('Kritis', 'Critical')}</Badge>}</td>
                  <td>{i.ok ? <Badge tone="emerald" dot>OK</Badge> : <Badge tone="red" dot>{tr('Gagal', 'Failed')}</Badge>}</td>
                  <td>{i.note || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table></TableColumns>
        )}
      </Card>

      <TripLoading tripId={tripId} />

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
    <li className="flex flex-wrap items-center gap-3 px-4 py-3">
      <span className="font-medium text-slate-800">{c.name}</span>
      <span className="text-xs text-slate-500">{roleLabel(c.role)}</span>
      {c.checkedIn
        ? <Badge tone="emerald" dot>{tr('Hadir', 'Checked in')} {formatDateTime(c.receivedAt)}{c.onBehalf ? tr(' (diwakilkan)', ' (by proxy)') : ''}</Badge>
        : <Badge tone="amber" dot>{tr('Belum lapor hadir', 'Not checked in')}</Badge>}
      {!c.checkedIn && canRecord && (
        <button type="button" className="btn btn-secondary" disabled={checkIn.isPending} onClick={() => checkIn.mutate()}>{tr('Catat kehadiran', 'Record check-in')}</button>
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
    <Card title={tr('Pengecekan muatan', 'Loading check')} description={tr('Wajib untuk muatan berbahaya (tabung gas, B3).', 'Required for dangerous goods (gas cylinders, B3).')}>
      {done && (
        <p className="mb-3 text-sm">
          {done.result === 'ok' ? <Badge tone="emerald" dot>{tr('Muatan sesuai', 'Load matches')}</Badge> : <Badge tone="red" dot>{tr('Muatan tidak sesuai', 'Load does not match')}</Badge>}
          <span className="ml-2 text-slate-500">{formatDateTime(done.checkedAt)}{done.note ? ` · ${done.note}` : ''}</span>
        </p>
      )}
      {canRecord ? (
        !planId ? <Alert tone="info">{tr('Buka halaman ini dari jadwal armada atau rencana agar pengecekan muatan dapat dicatat.', 'Open this page from the fleet schedule or a plan so the loading check can be recorded.')}</Alert> : (
          <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label={tr('Pengecekan muatan', 'Loading check')} className="flex max-w-xl flex-col gap-3 text-sm">
            <fieldset className="flex gap-3">
              <legend className="mb-1 text-xs font-medium text-slate-600">{tr('Hasil', 'Result')}</legend>
              <label className="flex items-center gap-2"><input type="radio" name="result" checked={result === 'ok'} onChange={() => setResult('ok')} />{tr('Sesuai', 'Matches')}</label>
              <label className="flex items-center gap-2"><input type="radio" name="result" checked={result === 'not_ok'} onChange={() => setResult('not_ok')} />{tr('Tidak sesuai', 'Does not match')}</label>
            </fieldset>
            <label className="flex flex-col gap-1">
              <span className="text-xs font-medium text-slate-600">{tr('Catatan', 'Note')}</span>
              <textarea value={note} onChange={(e) => setNote(e.target.value)} rows={2} maxLength={1000} className="border px-3 py-2" />
            </label>
            <div className="flex items-center gap-3">
              <button type="submit" className="btn btn-primary" disabled={save.isPending}>{done ? tr('Perbarui pengecekan', 'Update check') : tr('Simpan pengecekan', 'Save check')}</button>
              {save.isSuccess && <span role="status" className="font-medium text-emerald-700">{tr('Tersimpan', 'Saved')}</span>}
              {save.error && <span role="alert" className="text-xs font-medium text-red-600">{save.error.status === 403 ? tr('Anda tidak boleh mengecek rencana yang Anda buat, ajukan, atau setujui.', 'You may not check a plan you built, submitted or approved.') : save.error.message}</span>}
            </div>
          </form>
        )
      ) : !done && <p className="text-sm text-slate-500">{tr('Menunggu pengecekan oleh Supervisor.', 'Waiting for the Supervisor\'s check.')}</p>}
    </Card>
  )
}
