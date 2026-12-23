import { useState } from 'react'
import Icon from '../../components/Icon'
import { BigButton } from '../components/FieldUi'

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
    <form onSubmit={submit} className="space-y-4">
      <span className="grid size-14 place-items-center rounded-2xl bg-navy-900 text-white"><Icon name="lock" className="size-7" /></span>
      <h1 className="text-2xl font-semibold text-slate-900">{mode === 'set' ? 'Buat PIN' : 'Masukkan PIN'}</h1>
      {mode === 'set' && <p className="text-sm text-slate-600">PIN 6 angka ini hanya disimpan di perangkat dan berbeda dari kata sandi.</p>}
      {mode === 'set' && <p aria-hidden="true" className="field-label mb-1">PIN baru</p>}
      <input aria-label="PIN" className="input min-h-14 text-center text-2xl tracking-[0.5em]" type="password" inputMode="numeric" autoComplete="off" maxLength={6} value={value} onChange={(e) => setValue(e.target.value)} />
      {mode === 'set' && <p aria-hidden="true" className="field-label mb-1">Ulangi PIN</p>}
      {mode === 'set' && <input aria-label="Ulangi PIN" className="input min-h-14 text-center text-2xl tracking-[0.5em]" type="password" inputMode="numeric" autoComplete="off" maxLength={6} value={confirm} onChange={(e) => setConfirm(e.target.value)} />}
      {error && <p role="alert" className="text-sm text-red-700">{error}</p>}
      <BigButton type="submit">{mode === 'set' ? 'Simpan PIN' : 'Buka'}</BigButton>
      {mode === 'unlock' && onAssist && (
        <button type="button" className="min-h-11 w-full text-sm font-medium text-blue-700 underline" onClick={onAssist}>
          Bukan {session.user?.name || 'Anda'}? Bantuan Supervisor
        </button>
      )}
    </form>
  )
}
