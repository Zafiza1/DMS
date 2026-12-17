import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert } from '../components/ui'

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
      setError(err.status === 429 ? 'Too many attempts. Please wait a minute and try again.' : err.message || 'Sign-in failed')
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
          <h2 className="text-3xl leading-tight font-semibold">Distribution Management System</h2>
          <p className="mt-3 text-blue-100">Request deliveries, plan trips and follow every shipment from request to closing — in one place.</p>
          <ul className="mt-8 space-y-3 text-sm text-blue-50">
            {[['filePlus', 'Submit and track distribution requests'], ['clipboard', 'Plan loads, vehicles and crew'], ['checkCircle', 'Approve plans and controlled changes']].map(([icon, text]) => (
              <li key={text} className="flex items-center gap-3"><Icon name={icon} className="size-5 text-blue-200" />{text}</li>
            ))}
          </ul>
        </div>
        <p className="text-xs text-blue-200">For internal use only</p>
      </div>

      <div className="flex flex-1 items-center justify-center bg-slate-50 px-6 py-12">
        <form onSubmit={submit} className="w-full max-w-sm">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h1>
          <p className="mt-1 mb-8 text-sm text-slate-500">Masuk dengan nama pengguna dan kata sandi Anda.</p>
          {error && <Alert tone="error" className="mb-5">{error}</Alert>}
          <label htmlFor="username" className="field-label">Nama pengguna</label>
          <input id="username" type="text" autoComplete="username" autoCapitalize="none" spellCheck={false} required value={username} onChange={(e) => setUsername(e.target.value)}
            className="input mb-4" />
          <label htmlFor="password" className="field-label">Password</label>
          <input id="password" type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)}
            className="input mb-6" />
          <button type="submit" disabled={busy} className="btn btn-primary w-full py-2.5">
            {busy ? 'Signing in…' : 'Sign in'}
          </button>
        </form>
      </div>
    </div>
  )
}
