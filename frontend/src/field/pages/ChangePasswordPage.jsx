import { useState } from 'react'
import { BigButton } from '../components/FieldUi'

/** First login (APR-0012): the office chose the password, so the driver or helper picks their own before anything else. */
export default function ChangePasswordPage({ actions }) {
  const [form, setForm] = useState({ current: '', next: '', again: '' })
  const [show, setShow] = useState(false)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function submit(e) {
    e.preventDefault()
    if (form.next !== form.again) return setError('Kata sandi baru tidak sama')
    setBusy(true)
    setError('')
    try {
      await actions.changePassword({ current: form.current, next: form.next })
    } catch (err) {
      setError(err.network ? 'Tidak ada koneksi. Ganti kata sandi memerlukan jaringan.' : err.body?.error?.details?.[0]?.message || err.message)
      setBusy(false)
    }
  }
  const field = (key, label, autoComplete) => (
    <label className="block text-sm text-slate-700">{label}
      <input className="input mt-1 min-h-12 text-base" type={show ? 'text' : 'password'} autoComplete={autoComplete} value={form[key]}
        onChange={(e) => setForm({ ...form, [key]: e.target.value })} required />
    </label>
  )

  return (
    <form onSubmit={submit} className="space-y-4">
      <h1 className="text-2xl font-semibold text-slate-900">Ganti kata sandi</h1>
      <p className="text-sm text-slate-600">Kata sandi awal dibuat oleh kantor. Buat kata sandi Anda sendiri, minimal 8 karakter.</p>
      {field('current', 'Kata sandi saat ini', 'current-password')}
      {field('next', 'Kata sandi baru', 'new-password')}
      {field('again', 'Ulangi kata sandi baru', 'new-password')}
      <label className="flex min-h-11 items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" className="size-5" checked={show} onChange={(e) => setShow(e.target.checked)} />Tampilkan kata sandi
      </label>
      {error && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</p>}
      <BigButton type="submit" disabled={busy}>{busy ? 'Menyimpan…' : 'Simpan kata sandi'}</BigButton>
      <BigButton tone="secondary" onClick={() => actions.logout()}>Keluar</BigButton>
    </form>
  )
}
