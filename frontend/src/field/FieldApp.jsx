import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { Navigate, Route, Routes, useNavigate } from 'react-router-dom'
import { requestPersistence } from './register'
import { createSyncRunner } from './syncRunner'
import ChangePasswordPage from './pages/ChangePasswordPage'
import LoginPage from './pages/LoginPage.jsx'
import PinPage from './pages/PinPage.jsx'
import QueuePage from './pages/QueuePage.jsx'
import ReviewPage from './pages/ReviewPage.jsx'
import StopPage from './pages/StopPage.jsx'
import AssistPage from './pages/AssistPage.jsx'
import ChecklistPage from './pages/ChecklistPage.jsx'
import TripDetailPage from './pages/TripDetailPage.jsx'
import TripsPage from './pages/TripsPage.jsx'

const TRIP_POLL_MS = 60_000 // ADR-0006 D11

/**
 * Field shell (T-082). Gate order: no session -> login; no PIN -> set PIN; locked or idle 8 h -> unlock PIN;
 * then the screens: trips (SCR-20), trip detail and day-of steps (SCR-21..24), checklist, stops with evidence (SCR-25);
 * queue with conflict cards (SCR-26), review at login and Supervisor assist (D9/D10).
 */
export default function FieldApp({ services }) {
  const { session: sessions, pin, queue, trips, evidence, assist, api } = services
  const [boot, setBoot] = useState({ ready: false, session: null, hasPin: false, needsUnlock: false, locked: false })
  const [sync, setSync] = useState({ state: 'idle', counts: { unsent: 0 } })
  const [persisted, setPersisted] = useState(true)
  const [assistMode, setAssistMode] = useState(false)
  const [hasQueue, setHasQueue] = useState(false)
  const [reviews, setReviews] = useState({ list: [], seen: false })
  const [data, setData] = useState(() => ({ trips: [], outbox: [], template: [], syncedAt: null, refreshing: false, tripError: null, now: new Date() }))
  const navigate = useNavigate()
  const runner = useRef(null)

  const refresh = useCallback(async () => {
    const [session, hasPin, needsUnlock, locked] = await Promise.all([sessions.current(), pin.isSet(), pin.needsUnlock(), pin.isLocked()])
    setBoot({ ready: true, session: session || null, hasPin, needsUnlock, locked })
    setHasQueue((await queue.list()).length > 0)
    setSync((s) => ({ ...s, counts: s.counts }))
  }, [sessions, pin, queue])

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
        // Accepted events leave the outbox: fetch the server's view first, also when a photo is still waiting. Showing the
        // old trip without them would offer a finished step again.
        if (['idle', 'retry'].includes(state.state)) refreshTrips()
        else reload()
      },
    })
    runner.current = r
    r.start()
    refreshTrips()
    // Review at login (D10 (d)): assisted uploads for this user are shown before anything else.
    api.getReviews().then((res) => setReviews({ list: res.reviews || [], seen: !(res.reviews || []).length })).catch(() => {})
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
  }, [unlocked, queue, reload, refreshTrips, api])

  const actions = useMemo(
    () => ({
      async login(credentials) {
        const s = await sessions.login(credentials)
        if (await pin.isLocked()) await pin.clearLock() // online password login lifts the PIN lock (D4)
        await refresh()
        return s
      },
      async changePassword(input) {
        await sessions.changePassword(input)
        await refresh()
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
      /** "Coba lagi" (D9): refresh the trip first so the event carries the current plan version. */
      async resend(record) {
        await trips.refresh(record.tripId)
        const trip = await trips.get(record.tripId)
        await queue.resend(record.seq, { planVersion: trip?.planVersion })
        await reload()
        await runner.current?.run() // also refreshes the unsent counter
        await reload()
      },
      async discard(record, input) {
        const res = await queue.discard(record.seq, input)
        await reload()
        queue.counts().then((counts) => setSync((s) => ({ ...s, counts })))
        return res
      },
      /** Shared phone: the Supervisor sends this user's queue and clears the device (D10). */
      startAssist: () => setAssistMode(true),
      confirmReview: (id) => api.confirmReview(id),
      disputeReview: (id, reason) => api.disputeReview(id, reason),
      /** Keep a compressed photo or a signature on the device and queue its `evidence.attach` (ADR-0006 D7). */
      async addEvidence(trip, stopId, kind, { bytes, type }) {
        const s = await sessions.current()
        await evidence.add({ userId: s?.user?.id, trip, stopId, kind, bytes, type })
        await reload()
        runner.current?.run()
      },
    }),
    [sessions, pin, refresh, navigate, refreshTrips, trips, queue, reload, evidence, api],
  )

  if (!boot.ready) return <p className="p-6 text-sm text-gray-500">Memuat...</p>
  const { session, hasPin, needsUnlock, locked } = boot
  const startAssist = () => setAssistMode(true)
  let gate = null
  if (assistMode) gate = <AssistPage assist={assist} onCancel={() => setAssistMode(false)} onWiped={async () => { setAssistMode(false); await refresh(); navigate('/login') }} />
  else if (!session) gate = <LoginPage actions={actions} onAssist={hasQueue ? startAssist : undefined} />
  else if (session.mustChangePassword) gate = <ChangePasswordPage actions={actions} />
  else if (!hasPin) gate = <PinPage mode="set" pin={pin} session={session} onDone={refresh} />
  else if (locked) gate = <LoginPage actions={actions} lockedNotice onAssist={hasQueue ? startAssist : undefined} />
  else if (needsUnlock) gate = <PinPage mode="unlock" pin={pin} session={session} onDone={refresh} onAssist={hasQueue ? startAssist : undefined} />
  else if (!reviews.seen && reviews.list.length) gate = <ReviewPage reviews={reviews.list} actions={actions} onDone={() => setReviews((r) => ({ ...r, seen: true }))} />
  if (gate) return <main className="min-h-screen bg-canvas"><div className="mx-auto max-w-sm px-5 pt-10 pb-6">{gate}</div></main>

  return (
    <main className="mx-auto min-h-screen max-w-xl bg-canvas px-4 pb-8">
      {!persisted && <p role="alert" className="mb-3 rounded bg-amber-50 p-2 text-sm text-amber-800">Penyimpanan tidak permanen: data bisa terhapus oleh peramban. Pasang aplikasi ke layar utama.</p>}
      <Routes>
        <Route path="/trips" element={<TripsPage session={session} sync={sync} data={data} actions={actions} />} />
        <Route path="/trips/:id" element={<TripDetailPage session={session} data={data} actions={actions} />} />
        <Route path="/trips/:id/checklist" element={<ChecklistPage session={session} data={data} actions={actions} />} />
        <Route path="/trips/:id/stops/:stopId" element={<StopPage session={session} data={data} actions={actions} />} />
        <Route path="/queue" element={<QueuePage sync={sync} data={data} actions={actions} />} />
        <Route path="*" element={<Navigate to="/trips" replace />} />
      </Routes>
    </main>
  )
}
