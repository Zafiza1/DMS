import { useState } from 'react'
import Icon from '../../components/Icon'
import { Badge, BigButton, BottomNav, Section, TopBar } from '../components/FieldUi.jsx'
import SyncStatus from '../components/SyncStatus.jsx'
import { DISCARD_REASONS, STATUS_LABELS, actionsFor, describe, discardInput, groupQueue } from '../queueView'
import { timeOf } from '../tripView'

/** SCR-26: everything not yet on the server, conflict cards with "Coba lagi" / "Buang" (ADR-0006 D9), and logout. */
export default function QueuePage({ sync, data, actions }) {
  const [discarding, setDiscarding] = useState(null)
  const [guard, setGuard] = useState(null)
  const [word, setWord] = useState('')
  const [busy, setBusy] = useState(null)
  const [message, setMessage] = useState(null)
  const groups = groupQueue(data.outbox, data.trips)

  const run = async (key, fn) => {
    setBusy(key); setMessage(null)
    try { setMessage(await fn()) } catch (e) { setMessage({ tone: 'red', text: e.message }) } finally { setBusy(null) }
  }
  async function logout(force = false) {
    const res = await actions.logout({ force })
    if (res.blocked) setGuard(res)
  }

  return (
    <div>
      <TopBar title="Antrean data" subtitle="Data di perangkat yang belum diterima server" />
      <div className="space-y-4 pb-20">
        <SyncStatus sync={sync} />
        {message && <p role="status" className={`rounded-lg p-3 text-sm ${message.tone === 'red' ? 'bg-red-50 text-red-800' : 'bg-emerald-50 text-emerald-800'}`}>{message.text}</p>}
        <BigButton tone="secondary" onClick={() => run('sync', async () => { await actions.syncNow(); return null })} disabled={busy !== null || data.outbox.length === 0}>
          <Icon name="refresh" className={`size-5 ${busy === 'sync' ? 'animate-spin' : ''}`} />Kirim sekarang
        </BigButton>

        {groups.length === 0 && (
          <div className="card rounded-2xl px-6 py-10 text-center">
            <Icon name="checkCircle" className="mx-auto size-8 text-emerald-500" />
            <p className="mt-2 font-medium text-slate-800">Semua data sudah terkirim</p>
          </div>
        )}

        {groups.map((g) => (
          <Section key={g.tripId} title={g.tripCode}>
            <ul className="space-y-3">
              {g.records.map((r) => {
                const { label } = describe(r, data.trips)
                const status = STATUS_LABELS[r.status] || { label: r.status, tone: 'slate' }
                const can = actionsFor(r)
                return (
                  <li key={r.seq} className={r.status === 'rejected' ? 'rounded-lg border border-red-200 bg-red-50/60 p-3' : 'flex items-start justify-between gap-3'}>
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0">
                        <p className="font-medium text-slate-900">{label}</p>
                        <p className="text-xs text-slate-500">Dicatat {timeOf(r.clientAt)}{r.resendOf ? ' · dikirim ulang' : ''}</p>
                      </div>
                      <Badge tone={status.tone}>{status.label}</Badge>
                    </div>
                    {r.status === 'rejected' && (
                      <div className="mt-2 space-y-2">
                        <p className="text-sm text-red-800">{r.lastError?.message || r.lastError?.code || 'Ditolak server.'}</p>
                        {r.type === 'trip.start' && !can.discard && <p className="text-xs text-slate-600">Mulai perjalanan tidak bisa dibuang selama perjalanan masih berlaku. Perbaiki penyebabnya lalu coba lagi, atau hubungi Supervisor.</p>}
                        <div className="grid grid-cols-2 gap-2">
                          {can.resend && <BigButton tone="primary" disabled={busy !== null} onClick={() => run(`resend-${r.seq}`, async () => { await actions.resend(r); return { text: 'Dikirim ulang.' } })}>{busy === `resend-${r.seq}` ? 'Mengirim…' : 'Coba lagi'}</BigButton>}
                          {can.discard && <BigButton tone="danger-outline" disabled={busy !== null} onClick={() => setDiscarding(r)}>Buang</BigButton>}
                        </div>
                      </div>
                    )}
                    {r.status === 'blocked' && <p className="mt-1 text-xs text-slate-500">Menunggu data yang ditolak di atas diselesaikan.</p>}
                    {r.status === 'pending' && r.lastError?.code && r.lastError.code !== 'NETWORK' && <p className="mt-1 text-xs text-amber-700">{r.lastError.message}</p>}
                  </li>
                )
              })}
            </ul>
          </Section>
        ))}

        <Section title="Keluar dari aplikasi" icon="logout">
          <p className="mb-3 text-sm text-slate-600">Keluar menghapus semua data perjalanan dari perangkat ini.</p>
          <BigButton tone="secondary" onClick={() => logout(false)}><Icon name="logout" className="size-5" />Keluar</BigButton>
          {guard && (
            <div role="alertdialog" aria-labelledby="guard-title" className="mt-3 space-y-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm">
              <p id="guard-title" className="font-medium text-red-800">Ada {guard.count} data belum terkirim.</p>
              <p className="text-slate-700">Kirim dulu bila ada sinyal. Untuk tetap keluar, ketik <span className="font-mono font-semibold">HAPUS</span>: semua data dihapus dan Supervisor diberi tahu.</p>
              <input aria-label="Kata konfirmasi" className="input min-h-12 text-base" value={word} onChange={(e) => setWord(e.target.value)} autoCapitalize="characters" />
              <div className="grid grid-cols-2 gap-2">
                <BigButton tone="secondary" onClick={() => { setGuard(null); setWord('') }}>Batal</BigButton>
                <BigButton tone="danger" disabled={word !== 'HAPUS'} onClick={() => logout(true)}>Hapus & keluar</BigButton>
              </div>
              <div className="border-t border-red-200 pt-2">
                <p className="mb-2 text-slate-700">HP dipakai orang lain dan data belum bisa terkirim? Supervisor dapat mengirimkannya tanpa ada yang hilang.</p>
                <BigButton tone="secondary" onClick={() => actions.startAssist()}>Bantuan Supervisor</BigButton>
              </div>
            </div>
          )}
        </Section>
      </div>

      <BottomNav unsent={sync.counts?.unsent ?? 0} />
      {discarding && <DiscardDialog record={discarding} data={data} actions={actions} onClose={(msg) => { setDiscarding(null); if (msg) setMessage(msg) }} />}
    </div>
  )
}

function DiscardDialog({ record, data, actions, onClose }) {
  const [reason, setReason] = useState('')
  const [reasonText, setReasonText] = useState('')
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const dependents = data.outbox.filter((x) => x.tripId === record.tripId && x.seq > record.seq && x.status === 'blocked').length
  const { label, tripCode } = describe(record, data.trips)

  async function submit() {
    const input = discardInput(record, data.trips, { reason, reasonText })
    if (input.error) { setError(input.error); return }
    setBusy(true)
    try {
      const res = await actions.discard(record, input)
      onClose({ text: res.offline ? 'Dibuang. Pemberitahuan ke Supervisor dikirim saat ada sinyal.' : 'Dibuang. Supervisor sudah diberi tahu.' })
    } catch (e) {
      setError(e.message)
      setBusy(false)
    }
  }

  return (
    <div role="alertdialog" aria-modal="true" aria-labelledby="discard-title" className="fixed inset-0 z-20 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center">
      <div className="card w-full max-w-sm space-y-3 p-5">
        <h2 id="discard-title" className="text-lg font-semibold text-slate-900">Buang data ini?</h2>
        <p className="text-sm text-slate-700">{label} · {tripCode}</p>
        {dependents > 0 && <p className="rounded-lg bg-amber-50 p-2 text-sm text-amber-800">{dependents} data sesudahnya ikut dibuang karena bergantung pada data ini.</p>}
        <fieldset className="space-y-1">
          <legend className="mb-1 text-sm font-medium text-slate-900">Alasan</legend>
          {DISCARD_REASONS.map((o) => (
            <label key={o.value} className="flex min-h-11 items-center gap-3 text-sm text-slate-700">
              <input type="radio" name="discard-reason" className="size-5" value={o.value} checked={reason === o.value} onChange={() => { setReason(o.value); setError(null) }} />{o.label}
            </label>
          ))}
        </fieldset>
        {reason === 'LAINNYA' && <input aria-label="Alasan lainnya" className="input min-h-12 text-base" maxLength={255} value={reasonText} onChange={(e) => setReasonText(e.target.value)} placeholder="Tulis alasannya" />}
        {error && <p role="alert" className="text-sm text-red-700">{error}</p>}
        <div className="grid grid-cols-2 gap-2">
          <BigButton tone="secondary" onClick={() => onClose(null)} disabled={busy}>Batal</BigButton>
          <BigButton tone="danger" onClick={submit} disabled={busy}>{busy ? 'Membuang…' : 'Buang'}</BigButton>
        </div>
      </div>
    </div>
  )
}
