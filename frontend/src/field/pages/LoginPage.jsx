import { useEffect, useState } from 'react'
import Icon from '../../components/Icon'
import { BigButton } from '../components/FieldUi'

/** Online/offline from the browser: login needs the network, so the page says so before the user tries. */
function useOnline() {
  const [online, setOnline] = useState(() => globalThis.navigator?.onLine ?? true)
  useEffect(() => {
    const on = () => setOnline(true)
    const off = () => setOnline(false)
    globalThis.window?.addEventListener('online', on)
    globalThis.window?.addEventListener('offline', off)
    return () => {
      globalThis.window?.removeEventListener('online', on)
      globalThis.window?.removeEventListener('offline', off)
    }
  }, [])
  return online
}

export default function LoginPage({ actions, lockedNotice = false, onAssist }) {
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState('')
  const [otherQueue, setOtherQueue] = useState(false)
  const [busy, setBusy] = useState(false)
  const online = useOnline()

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await actions.login({ username, password })
    } catch (err) {
      setError(err.network ? 'Tidak ada koneksi. Masuk memerlukan jaringan.' : err.code === 'QUEUE_OTHER_USER' ? 'Antrean milik orang lain masih ada di perangkat ini. Minta bantuan Supervisor untuk mengirim dan mengosongkannya.' : err.message)
      setOtherQueue(err.code === 'QUEUE_OTHER_USER')
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="space-y-4">
      <header className="flex items-center gap-3 pb-2">
        <span className="grid size-14 place-items-center rounded-2xl bg-navy-900 text-white"><Icon name="truck" className="size-7" /></span>
        <div>
          <h1 className="text-2xl font-semibold text-slate-900">DMS Lapangan</h1>
          <p className="text-sm text-slate-500">Aplikasi sopir &amp; kernet</p>
        </div>
      </header>
      <p className={`flex items-center gap-2 text-sm ${online ? 'text-emerald-700' : 'text-amber-700'}`} aria-live="polite">
        <span className={`size-2 rounded-full ${online ? 'bg-emerald-500' : 'bg-amber-500'}`} aria-hidden="true" />
        {online ? 'Terhubung' : 'Tanpa internet — masuk memerlukan jaringan'}
      </p>
      {lockedNotice && <p role="alert" className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">PIN terkunci. Masuk dengan kata sandi untuk membuka kembali; antrean tetap tersimpan.</p>}
      <label className="block text-sm text-slate-700">Nama pengguna
        <input className="input mt-1 min-h-12 text-base" type="text" autoCapitalize="none" autoComplete="username" value={username} onChange={(e) => setUsername(e.target.value)} required />
      </label>
      <label className="block text-sm text-slate-700">Kata sandi
        <span className="relative mt-1 block">
          <input className="input min-h-12 pr-12 text-base" type={showPassword ? 'text' : 'password'} autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} required />
          <button type="button" className="absolute inset-y-0 right-0 grid w-12 place-items-center text-slate-500" onClick={() => setShowPassword((v) => !v)}
            aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'} aria-pressed={showPassword}>
            <Icon name="eye" className="size-5" />
          </button>
        </span>
      </label>
      {error && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</p>}
      <BigButton type="submit" disabled={busy}>{busy ? 'Masuk…' : 'Masuk'}</BigButton>
      {otherQueue && onAssist && <BigButton tone="secondary" onClick={onAssist}>Bantuan Supervisor</BigButton>}
    </form>
  )
}
