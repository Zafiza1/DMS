import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { Navigate, Route, Routes, useNavigate } from 'react-router-dom'
import { requestPersistence } from './register'
import { createSyncRunner } from './syncRunner'
import LoginPage from './pages/LoginPage.jsx'
import PinPage from './pages/PinPage.jsx'
import QueuePage from './pages/QueuePage.jsx'
import TripsPage from './pages/TripsPage.jsx'

/**
 * Field shell (T-082). Gate order: no session -> login; no PIN -> set PIN; locked or idle 8 h -> unlock PIN;
 * then the screens. SCR-20..26 are T-083; trips and queue here are placeholders with the sync status.
 */
export default function FieldApp({ services }) {
  const { session: sessions, pin, queue } = services
  const [boot, setBoot] = useState({ ready: false, session: null, hasPin: false, needsUnlock: false, locked: false })
  const [sync, setSync] = useState({ state: 'idle', counts: { unsent: 0 } })
  const [persisted, setPersisted] = useState(true)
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

  const unlocked = boot.ready && boot.session && boot.hasPin && !boot.needsUnlock && !boot.locked
  useEffect(() => {
    if (!unlocked) return undefined
    const r = createSyncRunner({ queue, onState: setSync })
    runner.current = r
    r.start()
    return () => r.stop()
  }, [unlocked, queue])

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
    }),
    [sessions, pin, refresh, navigate],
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
    <main className="mx-auto max-w-xl p-4">
      {!persisted && <p role="alert" className="mb-3 rounded bg-amber-50 p-2 text-sm text-amber-800">Penyimpanan tidak permanen: data bisa terhapus oleh browser. Pasang aplikasi ke layar utama.</p>}
      <Routes>
        <Route path="/trips" element={<TripsPage session={session} sync={sync} />} />
        <Route path="/queue" element={<QueuePage queue={queue} sync={sync} actions={actions} session={session} />} />
        <Route path="*" element={<Navigate to="/trips" replace />} />
      </Routes>
    </main>
  )
}
