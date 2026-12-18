import { Link } from 'react-router-dom'
import Icon from '../../components/Icon'
import SyncStatus from '../components/SyncStatus.jsx'
import { Badge, TopBar } from '../components/FieldUi.jsx'
import { finishState, groupTrips, stopViews, timeOf, tripStatus, viewOf } from '../tripView'

/** SCR-20: own trips, today and the coming days, readable offline from the device copy. */
export default function TripsPage({ session, sync, data, actions }) {
  const groups = groupTrips(data.trips, data.now)
  const user = session.user
  const refreshed = data.syncedAt ? new Date(data.syncedAt).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : null

  return (
    <div>
      <TopBar title="Perjalanan saya" subtitle={`${user?.name || ''} · ${user?.role === 'driver' ? 'Sopir' : 'Helper'}`}
        right={<Link to="/queue" aria-label="Antrean data" className="flex size-12 items-center justify-center rounded-full text-slate-700 hover:bg-canvas"><Icon name="inbox" className="size-5" /></Link>} />
      <div className="space-y-4">
        <SyncStatus sync={sync} />
        {session.mustChangePassword && <p role="alert" className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Anda harus mengganti kata sandi sebelum memakai data perjalanan.</p>}
        {data.tripError && <p role="alert" className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{data.tripError}</p>}

        <div className="flex items-center justify-between gap-3 text-xs text-slate-500">
          <span>{refreshed ? `Diperbarui ${refreshed}` : 'Belum pernah diperbarui'}</span>
          <button type="button" className="btn btn-secondary min-h-11" onClick={() => actions.refreshTrips()} disabled={data.refreshing}>
            <Icon name="refresh" className={`size-4 ${data.refreshing ? 'animate-spin' : ''}`} />{data.refreshing ? 'Memperbarui…' : 'Perbarui'}
          </button>
        </div>

        {groups.length === 0 && (
          <div className="card p-6 text-center">
            <Icon name="truck" className="mx-auto size-8 text-slate-300" />
            <p className="mt-2 font-medium text-slate-800">Belum ada perjalanan</p>
            <p className="mt-1 text-sm text-slate-500">Perjalanan yang ditugaskan kepada Anda untuk 7 hari ke depan muncul di sini.</p>
          </div>
        )}

        {groups.map((g) => (
          <section key={g.label} aria-label={g.label}>
            <h2 className="mb-2 text-sm font-semibold text-slate-600">{g.label}</h2>
            <ul className="space-y-2">
              {g.trips.map((t) => <TripCard key={t.id} trip={t} view={viewOf(t, data.outbox, user, data.now, data.template)} stops={stopViews(t, data.outbox)} finished={finishState(t, data.outbox, user, []).finished} />)}
            </ul>
          </section>
        ))}
      </div>
    </div>
  )
}

function TripCard({ trip, view, stops, finished }) {
  const status = tripStatus(trip.status)
  let next = null
  if (!view.cancelled && !view.started) {
    if (!view.checkin.open && view.checkin.opensAt) next = `Check-in dibuka ${timeOf(view.checkin.opensAt.toISOString())}`
    else if (view.checkin.can) next = 'Perlu check-in'
    else if (view.checklist.can) next = 'Isi checklist kendaraan'
    else if (view.start.can) next = 'Siap dimulai'
  } else if (view.started && !finished) {
    const current = stops.find((s) => s.current)
    next = current ? `Titik ${current.index}/${current.total}: ${current.label}` : 'Semua titik dicatat — selesaikan perjalanan'
  }
  return (
    <li>
      <Link to={`/trips/${trip.id}`} className="card flex items-center gap-3 p-4 hover:border-blue-200">
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <span className="font-mono text-base font-semibold text-slate-900">{trip.code}</span>
            <Badge tone={status.tone}>{status.label}</Badge>
          </div>
          <p className="mt-1 text-sm text-slate-600">
            {timeOf(trip.plannedStart) ? `Berangkat ${timeOf(trip.plannedStart)}` : 'Jam belum ditentukan'} · {trip.vehicle?.plate || 'Kendaraan belum ditentukan'}
          </p>
          <p className="text-sm text-slate-500">{(trip.stops || []).length} titik singgah{trip.shift ? ` · shift ${trip.shift}` : ''}</p>
          {next && <p className="mt-1.5 text-sm font-medium text-blue-700">{next}</p>}
          {view.failed.length > 0 && <p className="mt-1.5 text-sm font-medium text-red-700">{view.failed.length} data ditolak server</p>}
        </div>
        <Icon name="chevronRight" className="size-5 shrink-0 text-slate-400" />
      </Link>
    </li>
  )
}
