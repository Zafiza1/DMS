import { useState } from 'react'
import { BigButton, TopBar } from '../components/FieldUi.jsx'
import { DISCARD_REASONS, EVENT_LABELS } from '../queueView'

/**
 * "Bantuan Supervisor" (ADR-0006 D10, shared phone): a Supervisor signs in with their own account, sends the previous
 * user's queue, gives a reason for anything the server refused, then confirms the audited wipe. Online only.
 */
export default function AssistPage({ assist, onCancel, onWiped }) {
  const [step, setStep] = useState('login')
  const [creds, setCreds] = useState({ username: '', password: '' })
  const [session, setSession] = useState(null)
  const [result, setResult] = useState(null)
  const [reason, setReason] = useState('')
  const [reasonText, setReasonText] = useState('')
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  const run = async (fn) => {
    setBusy(true); setError(null)
    try { await fn() } catch (e) { setError(e.network ? 'Tidak ada koneksi. Bantuan Supervisor memerlukan jaringan.' : e.message) } finally { setBusy(false) }
  }

  const issue = (e) => {
    e.preventDefault()
    run(async () => {
      const s = await assist.issue(creds)
      setCreds({ username: '', password: '' })
      setSession(s)
      setResult(await assist.upload(s))
      setStep('review')
    })
  }

  const finish = () => run(async () => {
    if (result.refused.length) {
      if (!reason) throw new Error('Pilih alasan untuk data yang ditolak server.')
      if (reason === 'LAINNYA' && !reasonText.trim()) throw new Error('Tulis alasan untuk pilihan Lainnya.')
      await assist.discardRefused(session, result.refused, { reason, reasonText: reasonText.trim() })
    }
    await assist.wipe(session)
    onWiped()
  })

  return (
    <div>
      <TopBar title="Bantuan Supervisor" subtitle="HP dipakai bergantian" />
      <div className="space-y-4">
        {error && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-800">{error}</p>}
        {step === 'login' && (
          <form onSubmit={issue} className="space-y-3">
            <p className="rounded-lg bg-blue-50 p-3 text-sm text-blue-900">Perangkat ini masih menyimpan data pengguna sebelumnya. Supervisor masuk dengan akunnya sendiri untuk mengirim data itu, lalu perangkat dikosongkan.</p>
            <label className="block text-sm text-slate-700">Nama pengguna Supervisor
              <input className="input mt-1 min-h-12 text-base" autoCapitalize="none" autoComplete="off" value={creds.username} onChange={(e) => setCreds({ ...creds, username: e.target.value })} required />
            </label>
            <label className="block text-sm text-slate-700">Kata sandi Supervisor
              <input className="input mt-1 min-h-12 text-base" type="password" autoComplete="off" value={creds.password} onChange={(e) => setCreds({ ...creds, password: e.target.value })} required />
            </label>
            <BigButton type="submit" disabled={busy}>{busy ? 'Mengirim data…' : 'Masuk & kirim data'}</BigButton>
            <BigButton tone="ghost" onClick={onCancel} disabled={busy}>Batal</BigButton>
          </form>
        )}
        {step === 'review' && result && (
          <div className="space-y-3">
            <div className="card space-y-1 p-4 text-sm text-slate-700">
              <p><span className="font-semibold text-emerald-700">{result.accepted}</span> data diterima server.</p>
              {result.discarded > 0 && <p><span className="font-semibold">{result.discarded}</span> data dibuang dengan pemberitahuan (termasuk bukti yang belum terunggah).</p>}
              <p><span className={`font-semibold ${result.refused.length ? 'text-red-700' : ''}`}>{result.refused.length}</span> data ditolak server.</p>
            </div>
            {result.refused.length > 0 && (
              <div className="card space-y-2 p-4">
                <ul className="space-y-1 text-sm text-slate-700">
                  {result.refused.map((r) => <li key={r.seq}>{EVENT_LABELS[r.type] || r.type}: <span className="text-red-700">{r.assistResult?.message || r.assistResult?.code}</span></li>)}
                </ul>
                <fieldset className="space-y-1">
                  <legend className="mb-1 text-sm font-medium text-slate-900">Alasan membuang data yang ditolak</legend>
                  {DISCARD_REASONS.map((o) => (
                    <label key={o.value} className="flex min-h-11 items-center gap-3 text-sm text-slate-700">
                      <input type="radio" name="assist-reason" className="size-5" checked={reason === o.value} onChange={() => setReason(o.value)} />{o.label}
                    </label>
                  ))}
                </fieldset>
                {reason === 'LAINNYA' && <input aria-label="Alasan lainnya" className="input min-h-12 text-base" maxLength={255} value={reasonText} onChange={(e) => setReasonText(e.target.value)} />}
              </div>
            )}
            <p className="text-sm text-slate-600">Pengguna sebelumnya akan diminta memeriksa data ini saat masuk lagi.</p>
            <BigButton tone="danger" onClick={finish} disabled={busy}>{busy ? 'Mengosongkan…' : 'Kosongkan perangkat'}</BigButton>
          </div>
        )}
      </div>
    </div>
  )
}
