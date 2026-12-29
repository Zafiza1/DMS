import { useState } from 'react'
import { deleteLoadingDocument, openLoadingDocument, uploadLoadingDocument } from '../../api/plans'
import { tr } from '../../i18n'
import { ATTACHMENT_ACCEPT, attachmentProblem } from '../../pages/VehicleFormModel'
import Icon from '../Icon'

/** Files of a trip's loading step. Without `planId` (trip not saved yet) it only says why upload is not possible. */
export default function LoadingDocuments({ planId, tripCode, documents = [], canEdit, onChanged }) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const run = async (action) => {
    setBusy(true)
    setError(null)
    try { await action() } catch (e) { setError(e.message) } finally { setBusy(false) }
  }
  const upload = (file) => {
    if (!file) return
    const problem = attachmentProblem(file)
    if (problem) {
      setError(problem === 'type' ? tr('Hanya PDF, JPG, atau PNG.', 'PDF, JPG or PNG only.') : tr('Ukuran berkas maksimal 10 MB.', 'Files may be 10 MB at most.'))
      return
    }
    run(async () => {
      const res = await uploadLoadingDocument(planId, tripCode, file)
      onChanged([...documents, res.data])
    })
  }
  const remove = (d) => {
    if (!window.confirm(tr(`Hapus dokumen ${d.name}?`, `Delete document ${d.name}?`))) return
    run(async () => {
      await deleteLoadingDocument(planId, d.id)
      onChanged(documents.filter((x) => x.id !== d.id))
    })
  }

  return (
    <div className="text-xs">
      <p className="font-medium text-slate-600">{tr('Dokumen pemuatan', 'Loading documents')}</p>
      {documents.length > 0 && (
        <ul className="mt-1 space-y-1">
          {documents.map((d) => (
            <li key={d.id} className="flex items-center gap-2">
              <button type="button" onClick={() => run(() => openLoadingDocument(planId, d))} className="min-w-0 truncate font-medium text-blue-600 hover:underline">{d.name}</button>
              {canEdit && <button type="button" disabled={busy} onClick={() => remove(d)} aria-label={tr(`Hapus ${d.name}`, `Delete ${d.name}`)} className="text-slate-500 hover:text-red-600"><Icon name="trash" className="size-3.5" /></button>}
            </li>
          ))}
        </ul>
      )}
      {!planId ? <p className="mt-1 text-slate-500">{tr('Simpan draf dulu untuk mengunggah dokumen.', 'Save the draft first to upload documents.')}</p>
        : canEdit ? (
          <label className="mt-2 block">
            <span className="sr-only">{tr(`Unggah dokumen pemuatan ${tripCode}`, `Upload loading document ${tripCode}`)}</span>
            <input type="file" accept={ATTACHMENT_ACCEPT} disabled={busy} onChange={(e) => { upload(e.target.files[0]); e.target.value = '' }} className="block w-full text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-solid file:border-line file:bg-white file:px-3 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-50" />
            <span className="text-slate-500">{busy ? tr('Memproses…', 'Working…') : tr('PDF, JPG, atau PNG, maksimal 10 MB.', 'PDF, JPG or PNG, 10 MB at most.')}</span>
          </label>
        ) : documents.length === 0 && <p className="mt-1 text-slate-500">{tr('Belum ada dokumen.', 'No documents yet.')}</p>}
      {error && <p role="alert" className="field-error">{error}</p>}
    </div>
  )
}
