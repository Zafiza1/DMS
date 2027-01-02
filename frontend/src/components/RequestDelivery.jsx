import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { closeRequest, openEvidence } from '../api/requests'
import { formatDate, formatQty } from '../format'
import { tr } from '../i18n'
import { requestStatus } from '../labels'
import { JOB_RESULT, closeBody, closeErrors, leftOf, tomorrow } from '../pages/RequestCloseModel'
import { ApiError, Banner, Field } from './feedback'
import { Badge, Card } from './ui'

/** What the driver reported: one block per trip, then asked against delivered per item, then the linked requests. */
export function DeliveryCard({ delivery }) {
  const [error, setError] = useState(null)
  const show = (trip, id) => { setError(null); openEvidence(trip.id, id).catch((e) => setError(e.message)) }
  const links = [delivery.followUpOf, ...delivery.followUps].filter(Boolean)
  const items = delivery.items.filter((i) => i.qty !== null && i.reportedQty !== null)
  return (
    <Card title={tr('Hasil pengiriman', 'Delivery result')}>
      <div className="space-y-4">
        {delivery.trips.map((t) => {
          const result = JOB_RESULT[t.result]
          return (
            <div key={t.id} className="text-sm">
              <div className="flex flex-wrap items-center gap-2">
                <span className="font-semibold text-slate-900">{t.code}</span>
                <span className="text-slate-500">{[t.vehicle, t.date && formatDate(t.date)].filter(Boolean).join(' · ')}</span>
                <Badge tone={result?.tone || 'slate'} dot>{result ? tr(...result.label) : t.departedAt ? tr('Hasil belum dilaporkan', 'No result reported yet') : tr('Belum berangkat', 'Not departed')}</Badge>
              </div>
              {t.note && <p className="mt-1 text-slate-600">{t.note}</p>}
              {t.evidence.length > 0 && (
                <div className="mt-2 flex flex-wrap gap-2">
                  {t.evidence.map((e, i) => (
                    <button key={e.id} type="button" className="btn btn-secondary btn-sm" onClick={() => show(t, e.id)}>
                      {e.kind === 'signature' ? tr('Tanda tangan', 'Signature') : tr('Foto', 'Photo')} {i + 1}
                    </button>
                  ))}
                </div>
              )}
            </div>
          )
        })}
        {error && <Banner tone="error">{error}</Banner>}
        {items.length > 0 && (
          <ul className="divide-y divide-line border-t border-line text-sm">
            {items.map((i) => (
              <li key={i.id} className="flex items-center justify-between gap-3 py-2">
                <span className="min-w-0 truncate text-slate-700">{i.description}</span>
                <span className={`whitespace-nowrap tabular-nums ${i.reportedQty < i.qty ? 'font-semibold text-red-700' : 'text-slate-900'}`}>{tr(`${formatQty(i.reportedQty)} dari ${formatQty(i.qty)} ${i.uom || ''}`, `${formatQty(i.reportedQty)} of ${formatQty(i.qty)} ${i.uom || ''}`)}</span>
              </li>
            ))}
          </ul>
        )}
        {links.length > 0 && (
          <p className="text-sm text-slate-600">{tr('Permintaan terkait: ', 'Linked requests: ')}
            {links.map((l, i) => <span key={l.id}>{i > 0 && ', '}<Link to={`/requests/${l.id}`} className="font-medium text-blue-600 hover:text-blue-800">{l.code}</Link> ({requestStatus(l.status).label})</span>)}
          </p>
        )}
      </div>
    </Card>
  )
}

/** Last step: confirm the delivered quantities. Missing goods need a choice and a reason before the request can close. */
export function CloseForm({ requestId, delivery, onDone }) {
  const lines = delivery.items.filter((i) => i.qty !== null)
  const [qty, setQty] = useState(() => Object.fromEntries(lines.map((i) => [i.id, i.reportedQty === null ? '' : String(i.reportedQty)])))
  const [remaining, setRemaining] = useState('replan')
  const [neededBy, setNeededBy] = useState(tomorrow())
  const [note, setNote] = useState(() => [...new Set(delivery.trips.map((t) => t.note).filter(Boolean))].join('; '))
  const [errors, setErrors] = useState({})
  const close = useMutation({ mutationFn: (body) => closeRequest(requestId, body), onSuccess: onDone })
  const short = leftOf(delivery, qty)
  const form = { qty, remaining, neededBy, note, short }

  const submit = (e) => {
    e.preventDefault()
    const found = closeErrors(lines, form)
    setErrors(found)
    if (Object.keys(found).length === 0) close.mutate(closeBody(lines, form))
  }

  return (
    <form className="space-y-3" onSubmit={submit} noValidate aria-label={tr('Tutup permintaan', 'Close request')}>
      <p className="text-sm text-slate-600">{tr('Cocokkan jumlah yang sampai dengan bukti dan surat jalan.', 'Compare the quantities that arrived with the proof and the delivery note.')}</p>
      {lines.map((i) => (
        <Field key={i.id} label={i.description} id={`close-${i.id}`} required error={errors[i.id]} hint={tr(`Diminta ${formatQty(i.qty)} ${i.uom || ''}`, `Requested ${formatQty(i.qty)} ${i.uom || ''}`)}>
          {(p) => <input {...p} type="number" inputMode="decimal" min="0" max={i.qty} step="any" className="input" value={qty[i.id]} onChange={(e) => setQty((q) => ({ ...q, [i.id]: e.target.value }))} />}
        </Field>
      ))}
      {short && (
        <>
          <fieldset className="space-y-2">
            <legend className="field-label">{tr('Barang yang belum terkirim', 'Goods not delivered')}</legend>
            {[['replan', tr('Kirim ulang sisanya', 'Send the rest again')], ['drop', tr('Tidak dikirim lagi', 'Do not send again')]].map(([value, label]) => (
              <label key={value} className="flex cursor-pointer items-center gap-2 text-sm text-slate-800">
                <input type="radio" name="remaining" value={value} checked={remaining === value} onChange={() => setRemaining(value)} />{label}
              </label>
            ))}
            {remaining === 'replan' && <p className="text-xs text-slate-500">{tr('Sisanya menjadi permintaan baru yang siap direncanakan.', 'The rest becomes a new request that is ready to plan.')}</p>}
          </fieldset>
          {remaining === 'replan' && (
            <Field label={tr('Dibutuhkan pada', 'Needed by')} id="close-needed-by" required error={errors.neededBy}>
              {(p) => <input {...p} type="date" className="input" value={neededBy} onChange={(e) => setNeededBy(e.target.value)} />}
            </Field>
          )}
        </>
      )}
      <Field label={short ? tr('Alasan', 'Reason') : tr('Catatan (opsional)', 'Note (optional)')} id="close-note" required={short} error={errors.note}>
        {(p) => <textarea {...p} className="input" rows={2} value={note} onChange={(e) => setNote(e.target.value)} />}
      </Field>
      <ApiError error={close.error} />
      <button type="submit" disabled={close.isPending} className="btn btn-success w-full">{close.isPending ? tr('Menyimpan…', 'Saving…') : tr('Tutup permintaan', 'Close request')}</button>
    </form>
  )
}
