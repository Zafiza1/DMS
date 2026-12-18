import { useState } from 'react'

export default function LoginPage({ actions, lockedNotice = false, onAssist }) {
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [otherQueue, setOtherQueue] = useState(false)
  const [busy, setBusy] = useState(false)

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
    <form onSubmit={submit} className="space-y-3">
      <h1 className="text-xl font-semibold">DMS Lapangan</h1>
      {lockedNotice && <p role="alert" className="text-sm text-amber-700">PIN terkunci. Masuk dengan kata sandi untuk membuka kembali; antrean tetap tersimpan.</p>}
      <label className="block text-sm">Nama pengguna
        <input className="mt-1 w-full rounded border p-2" type="text" autoCapitalize="none" autoComplete="username" value={username} onChange={(e) => setUsername(e.target.value)} required />
      </label>
      <label className="block text-sm">Kata sandi
        <input className="mt-1 w-full rounded border p-2" type="password" autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} required />
      </label>
      {error && <p role="alert" className="text-sm text-red-700">{error}</p>}
      <button className="w-full rounded bg-blue-700 p-2 text-white disabled:opacity-50" disabled={busy}>Masuk</button>
      {otherQueue && onAssist && <button type="button" className="min-h-11 w-full rounded border border-blue-700 p-2 font-medium text-blue-700" onClick={onAssist}>Bantuan Supervisor</button>}
    </form>
  )
}
