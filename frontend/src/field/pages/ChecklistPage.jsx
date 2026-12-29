import { useState } from 'react'
import { Navigate, useNavigate, useParams } from 'react-router-dom'
import Icon from '../../components/Icon'
import { BigButton, TopBar } from '../components/FieldUi.jsx'
import { checklistPayload, failedCritical, viewOf } from '../tripView'

/** SCR-22 pre-trip checklist (driver only): every active item answered once, a note for "Tidak baik". */
export default function ChecklistPage({ session, data, actions }) {
  const { id } = useParams()
  const navigate = useNavigate()
  const [answers, setAnswers] = useState({})
  const [busy, setBusy] = useState(false)
  const trip = data.trips.find((t) => t.id === id)
  if (!trip) return <Navigate to="/trips" replace />
  const view = viewOf(trip, data.outbox, session.user, data.now, data.template)
  if (!view.checklist.can) return <Navigate to={`/trips/${id}`} replace />

  const template = data.template
  const set = (key, patch) => setAnswers((a) => ({ ...a, [key]: { ...a[key], ...patch } }))
  const payload = checklistPayload(template, answers)
  const critical = failedCritical(template, answers)
  const answered = template.filter((i) => typeof answers[i.key]?.ok === 'boolean').length

  async function submit() {
    if (!payload) return
    setBusy(true)
    try {
      await actions.record(trip, 'checklist.submit', payload)
      navigate(`/trips/${id}`, { replace: true })
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="pb-28">
      <TopBar title="Daftar periksa kendaraan" subtitle={`${trip.code} · ${trip.vehicle?.plate || ''}`} back={`/trips/${id}`} />
      {template.length === 0 ? (
        <p className="card p-6 text-center text-sm text-slate-600">Daftar periksa belum tersimpan di perangkat. Sambungkan ke internet lalu tekan Perbarui di daftar perjalanan.</p>
      ) : (
        <ol className="space-y-3">
          {template.map((item, n) => {
            const a = answers[item.key] || {}
            return (
              <li key={item.key} className="card rounded-2xl p-4">
                <p className="text-base font-semibold text-slate-900">{n + 1}. {item.label}{item.critical && <span className="ml-2 text-xs font-semibold text-red-700">KRITIS</span>}</p>
                <div className="mt-3 grid grid-cols-2 gap-2" role="radiogroup" aria-label={item.label}>
                  <button type="button" role="radio" aria-checked={a.ok === true} onClick={() => set(item.key, { ok: true })}
                    className={`btn min-h-14 rounded-xl text-base font-semibold ${a.ok === true ? 'border-emerald-600 bg-emerald-600 text-white' : 'btn-secondary'}`}><Icon name="check" className="size-5" />Baik</button>
                  <button type="button" role="radio" aria-checked={a.ok === false} onClick={() => set(item.key, { ok: false })}
                    className={`btn min-h-14 rounded-xl text-base font-semibold ${a.ok === false ? 'border-red-600 bg-red-600 text-white' : 'btn-secondary'}`}><Icon name="x" className="size-5" />Tidak baik</button>
                </div>
                {a.ok === false && (
                  <label className="mt-3 block text-sm text-slate-700">Catatan (opsional)
                    <input className="input mt-1 min-h-11" maxLength={255} value={a.note || ''} onChange={(e) => set(item.key, { note: e.target.value })} placeholder="Contoh: ban kiri belakang gundul" />
                  </label>
                )}
              </li>
            )
          })}
        </ol>
      )}

      {template.length > 0 && (
        <div className="fixed inset-x-0 bottom-0 z-10 border-t border-line bg-white p-4">
          <div className="mx-auto max-w-xl space-y-2">
            {critical.length > 0 && <p role="alert" className="text-sm font-medium text-red-700">Butir kritis tidak baik: kendaraan akan diblokir dan perjalanan tidak bisa dimulai. Supervisor akan diberi tahu.</p>}
            <BigButton onClick={submit} disabled={!payload || busy}>{busy ? 'Menyimpan…' : payload ? 'Kirim daftar periksa' : `Jawab semua butir (${answered}/${template.length})`}</BigButton>
          </div>
        </div>
      )}
    </div>
  )
}
