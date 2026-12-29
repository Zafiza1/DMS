import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import InstallApp from '../components/InstallApp'
import LanguageSwitch from '../components/LanguageSwitch'
import { Alert } from '../components/ui'
import { tr } from '../i18n'

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await login(username.trim(), password)
      navigate('/')
    } catch (err) {
      setError(err.status === 429 ? tr('Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.', 'Too many attempts. Please wait a minute and try again.') : err.message || tr('Gagal masuk', 'Sign-in failed'))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="flex min-h-screen">
      <div className="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-700 p-12 text-white lg:flex">
        <div className="flex items-center gap-3">
          <span className="flex size-10 items-center justify-center rounded-lg bg-white/15"><Icon name="truck" className="size-6" /></span>
          <span className="text-lg font-semibold">DMS</span>
        </div>
        <div className="max-w-md">
          <h2 className="text-3xl leading-tight font-semibold">{tr('Sistem Manajemen Distribusi', 'Distribution Management System')}</h2>
          <p className="mt-3 text-blue-100">{tr('Ajukan pengiriman, rencanakan perjalanan, dan pantau setiap pengiriman dari permintaan sampai selesai — dalam satu tempat.', 'Request deliveries, plan trips and follow every shipment from request to closing — in one place.')}</p>
          <ul className="mt-8 space-y-3 text-sm text-blue-50">
            {[['filePlus', tr('Ajukan dan pantau permintaan distribusi', 'Submit and track distribution requests')], ['clipboard', tr('Rencanakan muatan, kendaraan, dan kru', 'Plan loads, vehicles and crew')], ['checkCircle', tr('Setujui rencana dan perubahan terkendali', 'Approve plans and controlled changes')]].map(([icon, text]) => (
              <li key={text} className="flex items-center gap-3"><Icon name={icon} className="size-5 text-blue-200" />{text}</li>
            ))}
          </ul>
        </div>
        <p className="text-xs text-blue-200">{tr('Hanya untuk penggunaan internal', 'For internal use only')}</p>
      </div>

      <div className="relative flex flex-1 items-center justify-center bg-slate-50 px-6 py-12">
        <div className="absolute top-4 right-4"><LanguageSwitch /></div>
        <form onSubmit={submit} className="w-full max-w-sm">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">{tr('Masuk', 'Sign in')}</h1>
          <p className="mt-1 mb-8 text-sm text-slate-500">{tr('Masuk dengan nama pengguna dan kata sandi Anda.', 'Sign in with your username and password.')}</p>
          {error && <Alert tone="error" className="mb-5">{error}</Alert>}
          <label htmlFor="username" className="field-label">{tr('Nama pengguna', 'Username')}</label>
          <input id="username" type="text" autoComplete="username" autoCapitalize="none" spellCheck={false} required value={username} onChange={(e) => setUsername(e.target.value)}
            className="input mb-4" />
          <label htmlFor="password" className="field-label">{tr('Kata sandi', 'Password')}</label>
          <input id="password" type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)}
            className="input mb-6" />
          <button type="submit" disabled={busy} className="btn btn-primary w-full py-2.5">
            {busy ? tr('Sedang masuk…', 'Signing in…') : tr('Masuk', 'Sign in')}
          </button>
          <div className="mt-6"><InstallApp className="mx-auto flex min-h-11 items-center gap-2 text-sm font-medium text-blue-700 hover:underline" /></div>
        </form>
      </div>
    </div>
  )
}
