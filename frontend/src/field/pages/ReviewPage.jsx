import { useState } from 'react'
import { Badge, BigButton, TopBar } from '../components/FieldUi.jsx'
import { EVENT_LABELS } from '../queueView'

const fmt = (iso) => (iso ? new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—')

/**
 * Review at login (ADR-0006 D10 (d), PC-10): events a Supervisor uploaded for the caller through assist. Shown before
 * anything else; each can be confirmed or disputed (reason of 10+ characters). "Lanjut" leaves undecided ones pending.
 */
export default function ReviewPage({ reviews, actions, onDone }) {
  const [state, setState] = useState({})
  const [disputing, setDisputing] = useState(null)
  const [reason, setReason] = useState('')
  const [error, setError] = useState(null)

  async function decide(review, kind) {
    setError(null)
    if (kind === 'dispute' && reason.trim().length < 10) { setError('Tulis alasan sanggahan, minimal 10 karakter.'); return }
    setState((s) => ({ ...s, [review.reviewId]: 'busy' }))
    try {
      await (kind === 'confirm' ? actions.confirmReview(review.reviewId) : actions.disputeReview(review.reviewId, reason.trim()))
      setState((s) => ({ ...s, [review.reviewId]: kind }))
      setDisputing(null); setReason('')
    } catch (e) {
      setState((s) => ({ ...s, [review.reviewId]: undefined }))
      setError(e.network ? 'Tidak ada koneksi. Coba lagi saat ada sinyal.' : e.message)
    }
  }

  const open = reviews.filter((r) => !['confirm', 'dispute'].includes(state[r.reviewId])).length
  return (
    <div className="pb-6">
      <TopBar title="Periksa data dari Supervisor" subtitle={`${reviews.length} data diunggah atas nama Anda`} />
      <div className="space-y-3">
        <p className="rounded-lg bg-blue-50 p-3 text-sm text-blue-900">Saat HP dipakai bergantian, Supervisor mengirim data yang Anda catat sebelumnya. Periksa apakah benar data Anda.</p>
        {error && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-800">{error}</p>}
        <ul className="space-y-3">
          {reviews.map((r) => {
            const s = state[r.reviewId]
            return (
              <li key={r.reviewId} className="card space-y-2 p-4">
                <div className="flex items-start justify-between gap-3">
                  <div className="min-w-0">
                    <p className="font-medium text-slate-900">{EVENT_LABELS[r.type] || r.type}</p>
                    <p className="text-xs text-slate-500">{(r.summary || '').replace(/^[a-z_.]+ - /, '')} · dicatat {fmt(r.clientAt)}</p>
                    {r.uploadedByAssistName && <p className="text-xs text-slate-500">Dikirim oleh {r.uploadedByAssistName}</p>}
                  </div>
                  {s === 'confirm' ? <Badge tone="emerald">Dikonfirmasi</Badge> : s === 'dispute' ? <Badge tone="red">Disanggah</Badge> : r.eventStatus === 'rejected' ? <Badge tone="red">Ditolak server</Badge> : <Badge tone="amber">Perlu dicek</Badge>}
                </div>
                {!['confirm', 'dispute'].includes(s) && disputing !== r.reviewId && (
                  <div className="grid grid-cols-2 gap-2">
                    <BigButton tone="success" disabled={s === 'busy'} onClick={() => decide(r, 'confirm')}>Benar</BigButton>
                    <BigButton tone="danger-outline" disabled={s === 'busy'} onClick={() => { setDisputing(r.reviewId); setError(null) }}>Sanggah</BigButton>
                  </div>
                )}
                {disputing === r.reviewId && (
                  <div className="space-y-2">
                    <label className="block text-sm text-slate-700">Kenapa data ini tidak benar?
                      <textarea className="input mt-1 min-h-20 text-base" maxLength={255} value={reason} onChange={(e) => setReason(e.target.value)} />
                    </label>
                    <div className="grid grid-cols-2 gap-2">
                      <BigButton tone="secondary" onClick={() => { setDisputing(null); setReason('') }}>Batal</BigButton>
                      <BigButton tone="danger" disabled={s === 'busy'} onClick={() => decide(r, 'dispute')}>Kirim sanggahan</BigButton>
                    </div>
                  </div>
                )}
              </li>
            )
          })}
        </ul>
        <BigButton tone={open ? 'secondary' : 'primary'} onClick={onDone}>{open ? `Lanjut (${open} belum diputuskan)` : 'Lanjut ke perjalanan'}</BigButton>
      </div>
    </div>
  )
}
