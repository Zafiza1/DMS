import { useState } from 'react'

/** `mode` 'set' (first login: choose + confirm a 6-digit PIN, separate from the password) or 'unlock'. */
export default function PinPage({ mode, pin, session, onDone, onAssist }) {
  const [value, setValue] = useState('')
  const [confirm, setConfirm] = useState('')
  const [error, setError] = useState('')

  async function submit(e) {
    e.preventDefault()
    setError('')
    if (mode === 'set') {
      if (value !== confirm) return setError('PIN tidak sama')
      try {
        await pin.set(value, { username: session.user?.username || session.user?.email || '', userId: session.userId })
        onDone()
      } catch (err) {
        setError(err.message)
      }
      return undefined
    }
    const res = await pin.verify(value)
    if (res.ok) onDone()
    else if (res.locked) onDone()
    else setError(res.retryAfterMs ? `PIN salah. Coba lagi dalam ${Math.ceil(res.retryAfterMs / 1000)} detik.` : 'PIN salah')
    setValue('')
    return undefined
  }

  return (
    <form onSubmit={submit} className="space-y-3">
      <h1 className="text-xl font-semibold">{mode === 'set' ? 'Buat PIN' : 'Masukkan PIN'}</h1>
      {mode === 'set' && <p className="text-sm text-gray-600">PIN 6 angka ini hanya disimpan di perangkat dan berbeda dari kata sandi.</p>}
      <input aria-label="PIN" className="w-full rounded border p-2 tracking-widest" type="password" inputMode="numeric" autoComplete="off" maxLength={6} value={value} onChange={(e) => setValue(e.target.value)} />
      {mode === 'set' && <input aria-label="Ulangi PIN" className="w-full rounded border p-2 tracking-widest" type="password" inputMode="numeric" autoComplete="off" maxLength={6} value={confirm} onChange={(e) => setConfirm(e.target.value)} />}
      {error && <p role="alert" className="text-sm text-red-700">{error}</p>}
      <button className="w-full rounded bg-blue-700 p-2 text-white">{mode === 'set' ? 'Simpan PIN' : 'Buka'}</button>
      {mode === 'unlock' && onAssist && (
        <button type="button" className="min-h-11 w-full text-sm font-medium text-blue-700 underline" onClick={onAssist}>
          Bukan {session.user?.name || 'Anda'}? Bantuan Supervisor
        </button>
      )}
    </form>
  )
}
