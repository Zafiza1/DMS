import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { changePassword } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Field, firstError } from '../components/feedback'
import { passwordError } from './AdminModel'

/**
 * Forced password change (APR-0012): while `mustChangePassword` is set the server answers 403 PASSWORD_CHANGE_REQUIRED
 * everywhere else, so the app sends the user here. Also reachable voluntarily.
 */
export default function ChangePassword() {
  const { user, updateUser, logout } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ current: '', next: '', confirm: '' })
  const [errors, setErrors] = useState(null)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))
  const forced = !!user?.mustChangePassword

  const submit = async (e) => {
    e.preventDefault()
    setError(null)
    const local = passwordError(form)
    setErrors(local)
    if (local) { document.getElementById(`pw-${Object.keys(local)[0]}`)?.focus(); return }
    setBusy(true)
    try {
      const res = await changePassword({ currentPassword: form.current, password: form.next })
      updateUser(res.user)
      navigate('/', { replace: true })
    } catch (err) {
      setError(err)
      setErrors(err.errors || null)
      setBusy(false)
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-50 px-6 py-12">
      <form onSubmit={submit} className="w-full max-w-sm space-y-4" noValidate>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Ganti kata sandi</h1>
        {forced
          ? <Banner tone="warning">Anda harus mengganti kata sandi sebelum melanjutkan.</Banner>
          : <p className="text-sm text-slate-500">Sesi di perangkat lain akan keluar setelah kata sandi diganti.</p>}
        <ApiError error={error} focus />
        <Field label="Kata sandi saat ini" required id="pw-current_password" error={firstError(errors, 'current_password')}>
          {(p) => <input {...p} type="password" autoComplete="current-password" value={form.current} onChange={set('current')} className="input" />}
        </Field>
        <Field label="Kata sandi baru" required id="pw-password" hint="Minimal 12 karakter, berbeda dari yang sekarang, tidak memuat email Anda." error={firstError(errors, 'password')}>
          {(p) => <input {...p} type="password" autoComplete="new-password" value={form.next} onChange={set('next')} className="input" />}
        </Field>
        <Field label="Ulangi kata sandi baru" required id="pw-password_confirmation" error={firstError(errors, 'password_confirmation')}>
          {(p) => <input {...p} type="password" autoComplete="new-password" value={form.confirm} onChange={set('confirm')} className="input" />}
        </Field>
        <button type="submit" disabled={busy} className="btn btn-primary w-full py-2.5">{busy ? 'Menyimpan…' : 'Ganti kata sandi'}</button>
        {forced && (
          <button type="button" className="btn btn-ghost w-full" onClick={async () => { await logout(); navigate('/login') }}>Keluar</button>
        )}
      </form>
    </div>
  )
}
