import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { changePassword } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Field, firstError } from '../components/feedback'
import { passwordError } from './AdminModel'
import { tr } from '../i18n'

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
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">{tr('Ganti kata sandi', 'Change password')}</h1>
        {forced
          ? <Banner tone="warning">{tr('Anda harus mengganti kata sandi sebelum melanjutkan.', 'You must change your password before continuing.')}</Banner>
          : <p className="text-sm text-slate-500">{tr('Sesi di perangkat lain akan keluar setelah kata sandi diganti.', 'Sessions on other devices are signed out after the password changes.')}</p>}
        <ApiError error={error} focus />
        <Field label={tr('Kata sandi saat ini', 'Current password')} required id="pw-current_password" error={firstError(errors, 'current_password')}>
          {(p) => <input {...p} type="password" autoComplete="current-password" value={form.current} onChange={set('current')} className="input" />}
        </Field>
        <Field label={tr('Kata sandi baru', 'New password')} required id="pw-password" hint={tr('Minimal 12 karakter, berbeda dari yang sekarang, tidak memuat email Anda.', 'At least 12 characters, different from the current one, without your email.')} error={firstError(errors, 'password')}>
          {(p) => <input {...p} type="password" autoComplete="new-password" value={form.next} onChange={set('next')} className="input" />}
        </Field>
        <Field label={tr('Ulangi kata sandi baru', 'Repeat new password')} required id="pw-password_confirmation" error={firstError(errors, 'password_confirmation')}>
          {(p) => <input {...p} type="password" autoComplete="new-password" value={form.confirm} onChange={set('confirm')} className="input" />}
        </Field>
        <button type="submit" disabled={busy} className="btn btn-primary w-full py-2.5">{busy ? tr('Menyimpan…', 'Saving…') : tr('Ganti kata sandi', 'Change password')}</button>
        {forced && (
          <button type="button" className="btn btn-ghost w-full" onClick={async () => { await logout(); navigate('/login') }}>{tr('Keluar', 'Sign out')}</button>
        )}
      </form>
    </div>
  )
}
