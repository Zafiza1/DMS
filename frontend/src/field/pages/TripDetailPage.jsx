import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import Icon from '../../components/Icon'
import { formatQty } from '../../format'
import { Badge, BigButton, Section, TopBar } from '../components/FieldUi.jsx'
import { RESULT_LABELS, STOP_ROLES, dayLabel, finishState, reasonText, stopViews, timeOf, tripStatus, viewOf } from '../tripView'

/** SCR-21/22: trip detail with the day-of steps (check-in, checklist, start) and the ordered stops with cargo. */
export default function TripDetailPage({ session, data, actions }) {
  const { id } = useParams()
  const trip = data.trips.find((t) => t.id === id)
  const [confirmStart, setConfirmStart] = useState(false)
  const [confirmFinish, setConfirmFinish] = useState(false)
  const [busy, setBusy] = useState(null)
  const refreshTrip = actions.refreshTrip

  useEffect(() => { refreshTrip(id) }, [id, refreshTrip])

  if (!trip) {
    return (
      <div>
        <TopBar title="Perjalanan" back="/trips" />
        <p className="card p-6 text-center text-sm text-slate-600">Perjalanan tidak ditemukan di perangkat ini. Mungkin sudah tidak ditugaskan kepada Anda.</p>
      </div>
    )
  }

  const view = viewOf(trip, data.outbox, session.user, data.now, data.template)
  const stops = stopViews(trip, data.outbox)
  const finish = finishState(trip, data.outbox, session.user, stops)
  const unsent = data.outbox.filter((r) => r.tripId === trip.id && ['pending', 'sending'].includes(r.status)).length
  const status = tripStatus(trip.status)
  const record = async (key, type) => {
    setBusy(key)
    try { await actions.record(trip, type) } finally { setBusy(null) }
  }

  return (
    <div>
      <TopBar title={trip.code} subtitle={`${dayLabel(trip.date, data.now)}${timeOf(trip.plannedStart) ? ` · berangkat ${timeOf(trip.plannedStart)}` : ''}`} back="/trips"
        right={<span className="pr-2"><Badge tone={status.tone}>{status.label}</Badge></span>} />

      <div className="space-y-4">
        {view.cancelled && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-800">Perjalanan ini dibatalkan. Tidak perlu berangkat.</p>}
        {view.failed.length > 0 && (
          <div role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-800">
            <p className="font-medium">Ada data yang ditolak server:</p>
            <ul className="mt-1 list-disc pl-5">{view.failed.map((r) => <li key={r.seq}>{r.lastError?.message || r.lastError?.code || r.type}</li>)}</ul>
            <Link to="/queue" className="mt-2 inline-block font-medium underline">Buka antrean</Link>
          </div>
        )}

        <Section title="Kendaraan & kru">
          <p className="flex items-center gap-2 text-base font-medium text-slate-900"><Icon name="truck" className="size-5 text-slate-400" />{trip.vehicle ? `${trip.vehicle.plate} · ${trip.vehicle.type}` : 'Kendaraan belum ditentukan'}</p>
          <ul className="mt-3 divide-y divide-line">
            {view.crew.map((c) => (
              <li key={c.id} className="flex items-center justify-between gap-3 py-2 text-sm">
                <span className="min-w-0"><span className="font-medium text-slate-800">{c.name}</span>{c.id === view.me?.id && <span className="text-slate-500"> (Anda)</span>}<span className="block text-xs text-slate-500">{c.role === 'driver' ? 'Sopir' : 'Helper'}</span></span>
                {c.checkedIn ? <Badge tone="emerald">Sudah check-in</Badge> : c.pending ? <Badge tone="amber">Menunggu terkirim</Badge> : <Badge>Belum check-in</Badge>}
              </li>
            ))}
          </ul>
        </Section>

        {!view.cancelled && (
          <Section title="Persiapan berangkat">
            <ol className="space-y-3">
              <Step n={1} title="Check-in" done={view.checkin.done} pending={view.checkin.pending}
                hint={!view.me ? 'Anda tidak terdaftar sebagai kru perjalanan ini.' : !view.checkin.open && view.checkin.opensAt ? `Check-in dibuka pukul ${timeOf(view.checkin.opensAt.toISOString())}${dayLabel(trip.date, data.now) === 'Hari ini' ? '' : `, ${dayLabel(trip.date, data.now).toLowerCase()}`}.` : null}>
                {view.checkin.can && <BigButton onClick={() => record('checkin', 'checkin')} disabled={busy !== null}><Icon name="checkCircle" className="size-5" />{busy === 'checkin' ? 'Menyimpan…' : 'Check-in sekarang'}</BigButton>}
              </Step>
              {view.isDriver && (
                <Step n={2} title="Checklist kendaraan" done={view.checklist.done} pending={view.checklist.pending}
                  hint={!trip.vehicle ? 'Kendaraan belum ditentukan oleh Supervisor.' : !view.checkin.open ? 'Checklist dibuka bersamaan dengan check-in.' : null}>
                  {view.checklist.can && <Link to={`/trips/${trip.id}/checklist`} className="btn btn-primary min-h-12 w-full text-base"><Icon name="clipboard" className="size-5" />Isi checklist</Link>}
                </Step>
              )}
              <Step n={view.isDriver ? 3 : 2} title="Mulai perjalanan" done={view.started} pending={view.startPending}>
                {!view.started && view.start.reasons.length > 0 && (
                  <ul className="space-y-1 text-sm text-slate-600">{view.start.reasons.map((code) => <li key={code} className="flex gap-2"><Icon name="info" className="mt-0.5 size-4 shrink-0 text-slate-400" />{reasonText(code)}</li>)}</ul>
                )}
                {view.start.warnings.includes('CHECKLIST_NONCRITICAL_FAILED') && !view.started && <p className="text-sm text-amber-700">Ada item checklist non-kritis yang tidak baik. Perjalanan tetap boleh dimulai.</p>}
                {view.start.can && <BigButton tone="success" onClick={() => setConfirmStart(true)} disabled={busy !== null}><Icon name="send" className="size-5" />Mulai perjalanan</BigButton>}
              </Step>
            </ol>
          </Section>
        )}

        <Section title={`Titik singgah (${stops.length})`}>
          <ol className="space-y-4">
            {stops.map((s) => <Stop key={s.id} stop={s} tripId={trip.id} live={view.started && !view.cancelled} />)}
          </ol>
        </Section>

        {view.started && !view.cancelled && (
          <Section title="Selesaikan perjalanan">
            {finish.finished ? (
              <p className="flex items-center gap-2 text-sm text-slate-700"><Icon name="checkCircle" className="size-5 text-emerald-500" />Perjalanan selesai{finish.pending && <Badge tone="amber">Menunggu terkirim</Badge>}</p>
            ) : !view.isDriver ? (
              <p className="text-sm text-slate-600">Hanya sopir yang dapat menyelesaikan perjalanan.</p>
            ) : (
              <div className="space-y-2">
                {finish.open.length > 0 && <p className="text-sm text-slate-600">Belum ada hasil di: {finish.open.map((s) => s.label).join(', ')}.</p>}
                <BigButton tone="success" onClick={() => setConfirmFinish(true)} disabled={!finish.can || busy !== null}><Icon name="checkCircle" className="size-5" />Selesaikan perjalanan</BigButton>
              </div>
            )}
          </Section>
        )}
      </div>

      {confirmFinish && (
        <div role="alertdialog" aria-modal="true" aria-labelledby="finish-title" className="fixed inset-0 z-20 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center">
          <div className="card w-full max-w-sm p-5">
            <h2 id="finish-title" className="text-lg font-semibold text-slate-900">Selesaikan perjalanan?</h2>
            <p className="mt-1 text-sm text-slate-600">Semua titik singgah sudah dicatat.</p>
            {unsent > 0 && <p className="mt-2 text-sm text-amber-800">Masih ada {unsent} data belum terkirim. Perjalanan ditandai selesai di perangkat dan dikirim saat tersambung.</p>}
            <div className="mt-4 grid grid-cols-2 gap-2">
              <BigButton tone="secondary" onClick={() => setConfirmFinish(false)}>Belum</BigButton>
              <BigButton tone="success" onClick={async () => { setConfirmFinish(false); await record('finish', 'trip.finish') }}>Selesaikan</BigButton>
            </div>
          </div>
        </div>
      )}

      {confirmStart && (
        <div role="alertdialog" aria-modal="true" aria-labelledby="start-title" className="fixed inset-0 z-20 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center">
          <div className="card w-full max-w-sm p-5">
            <h2 id="start-title" className="text-lg font-semibold text-slate-900">Mulai perjalanan {trip.code}?</h2>
            <p className="mt-1 text-sm text-slate-600">Waktu berangkat dicatat sekarang dan tidak bisa dibatalkan dari aplikasi.</p>
            <div className="mt-4 grid grid-cols-2 gap-2">
              <BigButton tone="secondary" onClick={() => setConfirmStart(false)}>Batal</BigButton>
              <BigButton tone="success" onClick={async () => { setConfirmStart(false); await record('start', 'trip.start') }}>Ya, mulai</BigButton>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

function Step({ n, title, done, pending, hint, children }) {
  return (
    <li className="flex gap-3">
      <span className={`flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold ${done ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-600'}`} aria-hidden="true">
        {done ? <Icon name="check" className="size-4" /> : n}
      </span>
      <div className="min-w-0 flex-1 space-y-2">
        <p className="flex flex-wrap items-center gap-2 pt-1 font-medium text-slate-900">{title}
          {done && !pending && <span className="sr-only">selesai</span>}
          {pending && <Badge tone="amber">Menunggu terkirim</Badge>}
        </p>
        {hint && <p className="text-sm text-slate-500">{hint}</p>}
        {children}
      </div>
    </li>
  )
}

function Stop({ stop, tripId, live }) {
  const window = stop.window?.start || stop.window?.end ? `${(stop.window.start || '').slice(0, 5)}–${(stop.window.end || '').slice(0, 5)}` : null
  return (
    <li className={`border-l-2 pl-3 ${stop.current && live ? 'border-blue-600' : stop.done ? 'border-emerald-400' : 'border-line'}`}>
      <p className="text-xs font-medium text-slate-500">{stop.seq}. {STOP_ROLES[stop.role] || stop.role}{window ? ` · jam buka ${window}` : ''}</p>
      <p className="font-medium text-slate-900">{stop.label}</p>
      {stop.address && <p className="text-sm text-slate-600">{stop.address}</p>}
      {(stop.items || []).length > 0 && (
        <ul className="mt-1.5 space-y-0.5 text-sm text-slate-700">
          {stop.items.map((i) => <li key={i.id}><span className="font-semibold tabular-nums">{formatQty(i.qty)}</span> {i.uom} {i.description}</li>)}
        </ul>
      )}
      <div className="mt-2 flex flex-wrap gap-2">
        {stop.contactPhone && <a href={`tel:${stop.contactPhone}`} className="btn btn-secondary min-h-11"><Icon name="user" className="size-4" />{stop.contactName ? `Telepon ${stop.contactName}` : 'Telepon'}</a>}
        {stop.mapUrl && <a href={stop.mapUrl} target="_blank" rel="noopener noreferrer" className="btn btn-secondary min-h-11"><Icon name="mapPin" className="size-4" />Buka peta</a>}
      </div>
      {stop.arrivedAt && (
        <p className="mt-1 text-xs text-emerald-700">Tiba {timeOf(stop.arrivedAt)}{stop.departedAt ? ` · berangkat ${timeOf(stop.departedAt)}` : ''}
          {stop.completion ? ` · ${RESULT_LABELS[stop.completion.result] || stop.completion.result}` : ''}{stop.photos ? ` · ${stop.photos} foto` : ''}{stop.signature ? ' · ttd' : ''}
          {(stop.arrivePending || stop.departPending || stop.completion?.pending || stop.photosPending > 0 || stop.signaturePending) && <span className="text-amber-700"> · belum terkirim</span>}</p>
      )}
      {live && (
        <Link to={`/trips/${tripId}/stops/${stop.id}`} className={`btn mt-2 min-h-12 w-full text-base ${stop.current ? 'btn-primary' : 'btn-secondary'}`}>
          {stop.done ? 'Lihat catatan titik ini' : stop.current ? 'Catat di titik ini' : 'Buka titik ini'}<Icon name="chevronRight" className="size-4" />
        </Link>
      )}
    </li>
  )
}
