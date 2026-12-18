import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { Navigate, Route, Routes, useNavigate } from 'react-router-dom'
import { requestPersistence } from './register'
import { createSyncRunner } from './syncRunner'
import LoginPage from './pages/LoginPage.jsx'
import PinPage from './pages/PinPage.jsx'
import QueuePage from './pages/QueuePage.jsx'
import StopPage from './pages/StopPage.jsx'
import ChecklistPage from './pages/ChecklistPage.jsx'
import TripDetailPage from './pages/TripDetailPage.jsx'
import TripsPage from './pages/TripsPage.jsx'

const TRIP_POLL_MS = 60_000 // ADR-0006 D11

/**
 * Field shell (T-082). Gate order: no session -> login; no PIN -> set PIN; locked or idle 8 h -> unlock PIN;
 * then the screens: trips (SCR-20), trip detail and day-of steps (SCR-21..24), checklist, stops with evidence (SCR-25);
 * the queue is still the T-082 list.
 */
export default function FieldApp({ services }) {
  const { session: sessions, pin, queue, trips, evidence } = services
  const [boot, setBoot] = useState({ ready: false, session: null, hasPin: false, needsUnlock: false, locked: false })
  const [sync, setSync] = useState({ state: 'idle', counts: { unsent: 0 } })
  const [persisted, setPersisted] = useState(true)
  const [data, setData] = useState(() => ({ trips: [], outbox: [], template: [], syncedAt: null, refreshing: false, tripError: null, now: new Date() }))
  const navigate = useNavigate()
  const runner = useRef(null)

  const refresh = useCallback(async () => {
    const [session, hasPin, needsUnlock, locked] = await Promise.all([sessions.current(), pin.isSet(), pin.needsUnlock(), pin.isLocked()])
    setBoot({ ready: true, session: session || null, hasPin, needsUnlock, locked })
    setSync((s) => ({ ...s, counts: s.counts }))
  }, [sessions, pin])

  useEffect(() => {
    refresh()
    requestPersistence().then(setPersisted)
  }, [refresh])

  /** Re-read the device copy (trips, outbox, checklist template) into state. */
  const reload = useCallback(async () => {
    const [list, outbox, template, syncedAt] = await Promise.all([trips.list(), queue.list(), trips.template(), trips.syncedAt()])
    setData((d) => ({ ...d, trips: list, outbox, template, syncedAt, now: new Date() }))
  }, [trips, queue])

  const refreshTrips = useCallback(async () => {
    setData((d) => ({ ...d, refreshing: true }))
    const res = await trips.sync()
    const tripError = res.ok ? null : res.offline ? 'Tidak ada koneksi. Data yang tampil adalah salinan terakhir di perangkat.' : `Gagal memperbarui perjalanan: ${res.error?.message || ''}`
    setData((d) => ({ ...d, refreshing: false, tripError }))
    await reload()
  }, [trips, reload])

  const unlocked = boot.ready && boot.session && boot.hasPin && !boot.needsUnlock && !boot.locked
  useEffect(() => {
    if (!unlocked) return undefined
    const r = createSyncRunner({
      queue,
      onState: (state) => {
        setSync(state)
        // Accepted events leave the outbox: fetch the server's view of the trips again.
        reload().then(() => (state.state === 'idle' ? refreshTrips() : null))
      },
    })
    runner.current = r
    r.start()
    refreshTrips()
    const poll = setInterval(() => {
      setData((d) => ({ ...d, now: new Date() })) // check-in opening time and day labels follow the clock
      refreshTrips()
    }, TRIP_POLL_MS)
    globalThis.window?.addEventListener('online', refreshTrips)
    return () => {
      r.stop()
      clearInterval(poll)
      globalThis.window?.removeEventListener('online', refreshTrips)
    }
  }, [unlocked, queue, reload, refreshTrips])

  const actions = useMemo(
    () => ({
      async login(credentials) {
        const s = await sessions.login(credentials)
        if (await pin.isLocked()) await pin.clearLock() // online password login lifts the PIN lock (D4)
        await refresh()
        return s
      },
      async logout(opts) {
        const result = await sessions.logout(opts)
        if (!result.blocked) {
          await refresh()
          navigate('/login')
        }
        return result
      },
      refresh,
      syncNow: () => runner.current?.run(),
      refreshTrips,
      async refreshTrip(id) {
        await trips.refresh(id)
        await reload()
      },
      /** Record a day-of event for the signed-in user, show it at once, then try to send it. */
      async record(trip, type, payload = {}) {
        const s = await sessions.current()
        await queue.enqueue({ userId: s?.user?.id, tripId: trip.id, planVersion: trip.planVersion, type, payload })
        await reload()
        runner.current?.run()
      },
      /** Keep a compressed photo or a signature on the device and queue its `evidence.attach` (ADR-0006 D7). */
      async addEvidence(trip, stopId, kind, { bytes, type }) {
        const s = await sessions.current()
        await evidence.add({ userId: s?.user?.id, trip, stopId, kind, bytes, type })
        await reload()
        runner.current?.run()
      },
    }),
    [sessions, pin, refresh, navigate, refreshTrips, trips, queue, reload, evidence],
  )

  if (!boot.ready) return <p className="p-6 text-sm text-gray-500">Memuat...</p>
  const { session, hasPin, needsUnlock, locked } = boot
  let gate = null
  if (!session) gate = <LoginPage actions={actions} />
  else if (!hasPin) gate = <PinPage mode="set" pin={pin} session={session} onDone={refresh} />
  else if (locked) gate = <LoginPage actions={actions} lockedNotice />
  else if (needsUnlock) gate = <PinPage mode="unlock" pin={pin} session={session} onDone={refresh} />
  if (gate) return <main className="mx-auto max-w-sm p-6">{gate}</main>

  return (
    <main className="mx-auto min-h-screen max-w-xl bg-canvas px-4 pb-8">
      {!persisted && <p role="alert" className="mb-3 rounded bg-amber-50 p-2 text-sm text-amber-800">Penyimpanan tidak permanen: data bisa terhapus oleh browser. Pasang aplikasi ke layar utama.</p>}
      <Routes>
        <Route path="/trips" element={<TripsPage session={session} sync={sync} data={data} actions={actions} />} />
        <Route path="/trips/:id" element={<TripDetailPage session={session} data={data} actions={actions} />} />
        <Route path="/trips/:id/checklist" element={<ChecklistPage session={session} data={data} actions={actions} />} />
        <Route path="/trips/:id/stops/:stopId" element={<StopPage session={session} data={data} actions={actions} />} />
        <Route path="/queue" element={<QueuePage queue={queue} sync={sync} actions={actions} session={session} />} />
        <Route path="*" element={<Navigate to="/trips" replace />} />
      </Routes>
    </main>
  )
}
