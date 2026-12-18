import { useRef, useState } from 'react'
import { Link, Navigate, useParams } from 'react-router-dom'
import Icon from '../../components/Icon'
import { formatQty } from '../../format'
import { Badge, BigButton, Section, TopBar } from '../components/FieldUi.jsx'
import SignaturePad from '../components/SignaturePad.jsx'
import { compressPhoto, signaturePng } from '../media'
import {
  EXCEPTION_REASONS, MAX_PHOTOS_PER_STOP, RESULT_LABELS, STOP_ROLES, completionPayload, finishState, resultOptions, stopActions, stopViews, timeOf, viewOf,
} from '../tripView'

/** SCR-25: one stop — arrive, actual quantities and result, photos, recipient signature, depart. */
export default function StopPage({ session, data, actions }) {
  const { id, stopId } = useParams()
  const trip = data.trips.find((t) => t.id === id)
  const [form, setForm] = useState({ qty: {}, result: '', reason: '', note: '', signatureRefused: false, refusalReason: '' })
  const [error, setError] = useState(null)
  const [notice, setNotice] = useState(null)
  const [busy, setBusy] = useState(null)
  const [signature, setSignature] = useState(null)
  const camera = useRef(null)
  const gallery = useRef(null)
  if (!trip) return <Navigate to="/trips" replace />
  const stops = stopViews(trip, data.outbox)
  const stop = stops.find((s) => s.id === stopId)
  if (!stop) return <Navigate to={`/trips/${id}`} replace />
  const view = viewOf(trip, data.outbox, session.user, data.now, data.template)
  const can = stopActions(stop, view, finishState(trip, data.outbox, session.user, stops).finished)
  const set = (patch) => { setError(null); setForm((f) => ({ ...f, ...patch })) }

  const run = async (key, fn, done) => {
    setBusy(key); setError(null); setNotice(null)
    try {
      await fn()
      if (done) setNotice(done)
    } catch (e) {
      setError(e.message)
    } finally {
      setBusy(null)
    }
  }
  const record = (key, type, payload, done = 'Tersimpan di perangkat.') => run(key, () => actions.record(trip, type, payload), done)

  async function addPhotos(files) {
    const room = MAX_PHOTOS_PER_STOP - stop.photos
    const list = [...(files || [])].slice(0, room)
    await run('photo', async () => {
      for (const file of list) await actions.addEvidence(trip, stop.id, 'photo', await compressPhoto(file))
    }, list.length ? `${list.length} foto tersimpan di perangkat.` : null)
    if (camera.current) camera.current.value = ''
    if (gallery.current) gallery.current.value = ''
  }

  function complete() {
    const res = completionPayload(stop, form)
    if (res.error) { setError(res.error); return }
    record('complete', 'stop.complete', res.payload, 'Hasil titik singgah tersimpan.')
  }

  const result = stop.completion?.result
  return (
    <div className="pb-6">
      <TopBar title={stop.label} subtitle={`Titik ${stop.index} dari ${stop.total} · ${STOP_ROLES[stop.role] || stop.role}`} back={`/trips/${id}`} />
      <div className="space-y-4">
        {!view.started && <p role="alert" className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Mulai perjalanan dulu sebelum mencatat di titik singgah.</p>}
        {error && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-800">{error}</p>}
        {notice && <p role="status" className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{notice}</p>}

        <Section>
          {stop.address && <p className="text-sm text-slate-600">{stop.address}</p>}
          <div className="mt-2 flex flex-wrap gap-2">
            {stop.mapUrl && <a href={stop.mapUrl} target="_blank" rel="noopener noreferrer" className="btn btn-secondary min-h-11"><Icon name="mapPin" className="size-4" />Buka peta</a>}
            {stop.contactPhone && <a href={`tel:${stop.contactPhone}`} className="btn btn-secondary min-h-11"><Icon name="user" className="size-4" />{stop.contactName ? `Telepon ${stop.contactName}` : 'Telepon'}</a>}
          </div>
        </Section>

        <Section title="1. Tiba">
          {stop.arrived
            ? <p className="flex items-center gap-2 text-sm text-slate-700"><Icon name="checkCircle" className="size-5 text-emerald-500" />Tiba {timeOf(stop.arrivedAt)}{stop.arrivePending && <Badge tone="amber">Menunggu terkirim</Badge>}</p>
            : <BigButton onClick={() => record('arrive', 'stop.arrive', { stop_id: stop.id })} disabled={!can.arrive || busy !== null}><Icon name="mapPin" className="size-5" />{busy === 'arrive' ? 'Menyimpan…' : 'Tiba di lokasi'}</BigButton>}
        </Section>

        {stop.needsResult && (
          <Section title="2. Hasil & jumlah aktual">
            {stop.completion ? (
              <p className="flex flex-wrap items-center gap-2 text-sm text-slate-700"><Icon name="checkCircle" className="size-5 text-emerald-500" />
                Hasil: <span className="font-semibold">{RESULT_LABELS[result] || result}</span>{stop.completion.pending && <Badge tone="amber">Menunggu terkirim</Badge>}</p>
            ) : (
              <fieldset disabled={!can.complete || busy !== null} className="space-y-4 disabled:opacity-60">
                {(stop.items || []).length > 0 && (
                  <ul className="space-y-3">
                    {stop.items.map((i) => {
                      const cylinders = String(i.uom || '').toLowerCase() === 'tabung'
                      return (
                        <li key={i.id}>
                          <label className="block text-sm text-slate-700">
                            <span className="font-medium text-slate-900">{i.description}</span> <span className="text-slate-500">· rencana {formatQty(i.qty)} {i.uom}</span>
                            <span className="mt-1 flex items-center gap-2">
                              <input className="input min-h-12 w-32 text-base tabular-nums" type="number" inputMode={cylinders ? 'numeric' : 'decimal'} min="0" step={cylinders ? '1' : 'any'}
                                value={form.qty[i.id] ?? String(Number(i.qty))} onChange={(e) => set({ qty: { ...form.qty, [i.id]: e.target.value } })} aria-label={`Jumlah aktual ${i.description}`} />
                              <span className="text-slate-600">{i.uom}</span>
                            </span>
                          </label>
                        </li>
                      )
                    })}
                  </ul>
                )}
                <div>
                  <p className="mb-2 text-sm font-medium text-slate-900">Hasil</p>
                  <div className="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Hasil">
                    {resultOptions(stop).map((o) => (
                      <button key={o.value} type="button" role="radio" aria-checked={form.result === o.value} onClick={() => set({ result: o.value })}
                        className={`btn min-h-12 text-base ${form.result === o.value ? (o.value === 'failed' ? 'border-red-600 bg-red-600 text-white' : o.value === 'partial' ? 'border-amber-500 bg-amber-500 text-white' : 'border-emerald-600 bg-emerald-600 text-white') : 'btn-secondary'}`}>{o.label}</button>
                    ))}
                  </div>
                </div>
                {['partial', 'failed'].includes(form.result) && (
                  <label className="block text-sm text-slate-700">Alasan (wajib)
                    <select className="input mt-1 min-h-12 text-base" value={form.reason} onChange={(e) => set({ reason: e.target.value })}>
                      <option value="">Pilih alasan…</option>
                      {EXCEPTION_REASONS.map((r) => <option key={r} value={r}>{r}</option>)}
                    </select>
                  </label>
                )}
                <label className="block text-sm text-slate-700">Catatan {form.reason === 'Lainnya' ? '(wajib)' : '(opsional)'}
                  <input className="input mt-1 min-h-12 text-base" maxLength={200} value={form.note} onChange={(e) => set({ note: e.target.value })} />
                </label>
              </fieldset>
            )}
          </Section>
        )}

        <Section title={`${stop.needsResult ? 3 : 2}. Foto bukti`}>
          <p className="text-sm text-slate-600">{stop.photos} dari maks. {MAX_PHOTOS_PER_STOP} foto{stop.photosPending > 0 && <span className="text-amber-700"> · {stop.photosPending} belum terkirim</span>}</p>
          {can.photo && (
            <div className="mt-3 grid grid-cols-2 gap-2">
              <BigButton tone="secondary" onClick={() => camera.current?.click()} disabled={busy !== null}><Icon name="eye" className="size-5" />{busy === 'photo' ? 'Memproses…' : 'Ambil foto'}</BigButton>
              <BigButton tone="secondary" onClick={() => gallery.current?.click()} disabled={busy !== null}>Pilih dari galeri</BigButton>
              <input ref={camera} type="file" accept="image/*" capture="environment" className="hidden" onChange={(e) => addPhotos(e.target.files)} aria-label="Ambil foto dengan kamera" />
              <input ref={gallery} type="file" accept="image/jpeg,image/png,image/webp" multiple className="hidden" onChange={(e) => addPhotos(e.target.files)} aria-label="Pilih foto dari galeri" />
            </div>
          )}
        </Section>

        {stop.needsResult && (
          <Section title="4. Tanda tangan penerima">
            {stop.signature ? (
              <p className="flex items-center gap-2 text-sm text-slate-700"><Icon name="checkCircle" className="size-5 text-emerald-500" />Tanda tangan tersimpan{stop.signaturePending && <Badge tone="amber">Menunggu terkirim</Badge>}</p>
            ) : can.signature ? (
              <div className="space-y-3">
                {!form.signatureRefused && (
                  <>
                    <SignaturePad onChange={setSignature} disabled={busy !== null} />
                    <BigButton tone="secondary" disabled={!signature || busy !== null}
                      onClick={() => run('signature', async () => { await actions.addEvidence(trip, stop.id, 'signature', await signaturePng(signature)); setSignature(null) }, 'Tanda tangan tersimpan di perangkat.')}>
                      {busy === 'signature' ? 'Menyimpan…' : 'Simpan tanda tangan'}
                    </BigButton>
                  </>
                )}
                {!stop.completion && (
                  <label className="flex min-h-11 items-center gap-3 text-sm text-slate-700">
                    <input type="checkbox" className="size-5" checked={form.signatureRefused} onChange={(e) => set({ signatureRefused: e.target.checked })} />Penerima menolak tanda tangan
                  </label>
                )}
                {form.signatureRefused && (
                  <label className="block text-sm text-slate-700">Alasan menolak (wajib)
                    <input className="input mt-1 min-h-12 text-base" maxLength={120} value={form.refusalReason} onChange={(e) => set({ refusalReason: e.target.value })} />
                  </label>
                )}
              </div>
            ) : <p className="text-sm text-slate-500">Tersedia setelah tiba di lokasi.</p>}
          </Section>
        )}

        {can.complete && <BigButton tone="success" onClick={complete} disabled={busy !== null}><Icon name="check" className="size-5" />{busy === 'complete' ? 'Menyimpan…' : 'Simpan hasil titik ini'}</BigButton>}

        <Section title="Berangkat">
          {stop.departed
            ? <p className="flex items-center gap-2 text-sm text-slate-700"><Icon name="checkCircle" className="size-5 text-emerald-500" />Berangkat {timeOf(stop.departedAt)}{stop.departPending && <Badge tone="amber">Menunggu terkirim</Badge>}</p>
            : (
              <>
                {stop.arrived && stop.needsResult && !stop.completion && <p className="mb-2 text-sm text-slate-500">Simpan hasil titik ini sebelum berangkat.</p>}
                <BigButton onClick={() => record('depart', 'stop.depart', { stop_id: stop.id })} disabled={!can.depart || busy !== null}><Icon name="send" className="size-5" />{busy === 'depart' ? 'Menyimpan…' : 'Berangkat dari lokasi'}</BigButton>
              </>
            )}
        </Section>

        <Link to={`/trips/${id}`} className="btn btn-ghost min-h-12 w-full">Kembali ke perjalanan</Link>
      </div>
    </div>
  )
}
