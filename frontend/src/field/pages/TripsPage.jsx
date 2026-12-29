import { Link } from 'react-router-dom'
import Icon from '../../components/Icon'
import SyncStatus from '../components/SyncStatus.jsx'
import { Badge, BottomNav, TopBar } from '../components/FieldUi.jsx'
import { finishState, groupTrips, stopViews, timeOf, tripStatus, viewOf } from '../tripView'

/** SCR-20: own trips, today and the coming days, readable offline from the device copy. */
export default function TripsPage({ session, sync, data, actions }) {
  const groups = groupTrips(data.trips, data.now)
  const user = session.user
  const refreshed = data.syncedAt ? new Date(data.syncedAt).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : null

  return (
    <div>
      <TopBar title="Perjalanan saya" subtitle={`${user?.name || ''} · ${user?.role === 'driver' ? 'Sopir' : 'Kernet'}`} />
      <div className="space-y-4 pb-20">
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
          <div className="card rounded-2xl px-6 py-10 text-center">
            <Icon name="truck" className="mx-auto size-8 text-slate-300" />
            <p className="mt-2 font-medium text-slate-800">Belum ada perjalanan</p>
            <p className="mt-1 text-sm text-slate-500">Perjalanan yang ditugaskan kepada Anda untuk 7 hari ke depan muncul di sini.</p>
          </div>
        )}

        {groups.map((g) => (
          <section key={g.label} aria-label={g.label}>
            <h2 className="mb-2 text-base font-semibold text-slate-900">{g.label}</h2>
            <ul className="space-y-3">
              {g.trips.map((t) => <TripCard key={t.id} trip={t} view={viewOf(t, data.outbox, user, data.now, data.template)} stops={stopViews(t, data.outbox)} finished={finishState(t, data.outbox, user, []).finished} />)}
            </ul>
          </section>
        ))}
      </div>
      <BottomNav unsent={sync.counts?.unsent ?? 0} />
    </div>
  )
}

function TripCard({ trip, view, stops, finished }) {
  const status = tripStatus(trip.status)
  let next = null
  if (!view.cancelled && !view.started) {
    if (!view.checkin.open && view.checkin.opensAt) next = `Lapor hadir dibuka ${timeOf(view.checkin.opensAt.toISOString())}`
    else if (view.checkin.can) next = 'Perlu lapor hadir'
    else if (view.checklist.can) next = 'Isi daftar periksa kendaraan'
    else if (view.start.can) next = 'Siap dimulai'
  } else if (view.started && !finished) {
    const current = stops.find((s) => s.current)
    next = current ? `Titik ${current.index}/${current.total}: ${current.label}` : 'Semua titik dicatat — selesaikan perjalanan'
  }
  const total = stops.length
  const done = stops.filter((x) => x.done).length
  return (
    <li>
      <Link to={`/trips/${trip.id}`} className={`card block overflow-hidden rounded-2xl ${next && !view.cancelled ? 'border-blue-200' : ''}`}>
        <div className="p-4">
          <div className="flex items-start justify-between gap-3">
            <div className="min-w-0">
              <p className="text-2xl font-semibold text-slate-900 tabular-nums">{timeOf(trip.plannedStart) || '--.--'}</p>
              <p className="text-sm text-slate-500">{timeOf(trip.plannedStart) ? 'Jam berangkat' : 'Jam belum ditentukan'}</p>
            </div>
            <Badge tone={status.tone}>{status.label}</Badge>
          </div>
          <dl className="mt-3 space-y-1.5 text-sm text-slate-700">
            <Fact icon="truck" label="Kendaraan">{trip.vehicle?.plate || 'Kendaraan belum ditentukan'}</Fact>
            <Fact icon="mapPin" label="Titik singgah">{total} titik singgah{trip.shift ? ` · shift ${trip.shift}` : ''}</Fact>
            <Fact icon="clipboard" label="Kode"><span className="font-mono">{trip.code}</span></Fact>
          </dl>
          {view.started && total > 0 && (
            <div className="mt-3">
              <p className="mb-1 text-xs font-medium text-slate-600">{done} dari {total} titik selesai</p>
              <div aria-hidden="true" className="h-2 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-emerald-500" style={{ width: `${(done / total) * 100}%` }} /></div>
            </div>
          )}
          {view.failed.length > 0 && <p className="mt-3 flex items-center gap-2 text-sm font-medium text-red-700"><Icon name="alert" className="size-5" />{view.failed.length} data ditolak server</p>}
        </div>
        <p className={`flex min-h-12 items-center justify-between gap-3 px-4 py-2 text-sm font-semibold ${next ? 'bg-blue-600 text-white' : 'border-t border-line text-slate-600'}`}>
          <span className="min-w-0 truncate">{next || 'Lihat rincian'}</span><Icon name="chevronRight" className="size-5" />
        </p>
      </Link>
    </li>
  )
}

function Fact({ icon, label, children }) {
  return <div className="flex items-center gap-2.5"><dt className="flex"><Icon name={icon} className="size-5 text-slate-400" /><span className="sr-only">{label}</span></dt><dd className="min-w-0 truncate">{children}</dd></div>
}
