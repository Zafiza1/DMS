import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useId, useRef, useState } from 'react'
import { api, getToken } from '../api/client'
import Icon from '../components/Icon'
import { Card } from '../components/ui'
import { tr } from '../i18n'
import { DOCUMENT_LABELS } from './FleetModel'
import { ATTACHMENT_ACCEPT, DOCUMENT_FIELDS, attachmentProblem } from './VehicleFormModel'

/** The download route needs the bearer token, so a plain link would 401: fetch the blob and open it. */
async function openFile(vehicleId, attachment) {
  const res = await fetch(`/api/v1/vehicles/${vehicleId}/documents/${attachment.id}`, { headers: { Authorization: `Bearer ${getToken()}` } })
  if (!res.ok) throw new Error(tr('Berkas tidak dapat diunduh.', 'The file could not be downloaded.'))
  const url = URL.createObjectURL(await res.blob())
  window.open(url, '_blank', 'noopener')
  setTimeout(() => URL.revokeObjectURL(url), 60000)
}

/** Scans/photos of STNK, KIR and insurance (FR-020): list, open, upload (fleet:manage) and remove. */
export default function VehicleDocumentFiles({ vehicle, canEdit }) {
  const qc = useQueryClient()
  const inputId = useId()
  const fileRef = useRef(null)
  const [kind, setKind] = useState('stnk')
  const [problem, setProblem] = useState(null)
  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['vehicle', vehicle.id] })
    qc.invalidateQueries({ queryKey: ['vehicles'] })
  }

  const upload = useMutation({
    mutationFn: (file) => {
      const formData = new FormData()
      formData.append('type', kind)
      formData.append('file', file)
      return api(`/vehicles/${vehicle.id}/documents`, { method: 'POST', formData })
    },
    onSuccess: () => { if (fileRef.current) fileRef.current.value = ''; refresh() },
  })
  const remove = useMutation({
    mutationFn: (attachmentId) => api(`/vehicles/${vehicle.id}/documents/${attachmentId}`, { method: 'DELETE' }),
    onSuccess: refresh,
  })
  const [openError, setOpenError] = useState(null)

  const pick = (e) => {
    const file = e.target.files?.[0]
    const p = attachmentProblem(file)
    setProblem(p)
    if (file && !p) upload.mutate(file)
  }

  const docs = vehicle.documents || []
  const filesOf = (type) => docs.find((d) => d.type === type)?.attachments || []

  return (
    <Card title={tr('Berkas dokumen', 'Document files')} description={tr('Scan atau foto STNK, KIR, dan polis asuransi.', 'Scans or photos of the registration, KIR and insurance policy.')}>
      <ul className="space-y-3 text-sm">
        {DOCUMENT_FIELDS.map(({ type }) => (
          <li key={type}>
            <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">{DOCUMENT_LABELS[type]}</p>
            {filesOf(type).length === 0 ? <p className="text-slate-400">{tr('Belum ada berkas', 'No files yet')}</p> : (
              <ul className="mt-1 space-y-1">
                {filesOf(type).map((a) => (
                  <li key={a.id} className="flex items-center gap-2">
                    <Icon name="clipboard" className="size-4 text-slate-400" />
                    <button type="button" className="min-w-0 flex-1 truncate text-left text-blue-600 hover:text-blue-800"
                      onClick={() => openFile(vehicle.id, a).catch((e) => setOpenError(e.message))}>{a.name}</button>
                    {canEdit && (
                      <button type="button" className="text-slate-400 hover:text-red-600" disabled={remove.isPending}
                        aria-label={tr(`Hapus ${a.name}`, `Remove ${a.name}`)}
                        onClick={() => { if (window.confirm(tr(`Hapus berkas ${a.name}?`, `Remove the file ${a.name}?`))) remove.mutate(a.id) }}>
                        <Icon name="trash" className="size-4" />
                      </button>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </li>
        ))}
      </ul>

      {canEdit && (
        <div className="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{tr('Jenis berkas', 'File type')}</span>
            <select value={kind} onChange={(e) => setKind(e.target.value)} className="border px-3 py-2">
              {DOCUMENT_FIELDS.map(({ type }) => <option key={type} value={type}>{DOCUMENT_LABELS[type]}</option>)}
            </select>
          </label>
          <label htmlFor={inputId} className={`btn btn-secondary w-full ${upload.isPending ? 'pointer-events-none opacity-60' : 'cursor-pointer'}`}>
            <Icon name="arrowUp" />{upload.isPending ? tr('Mengunggah…', 'Uploading…') : tr('Pilih & unggah berkas', 'Choose & upload a file')}
          </label>
          <input id={inputId} ref={fileRef} type="file" accept={ATTACHMENT_ACCEPT} className="sr-only" onChange={pick} disabled={upload.isPending} />
          <p className="text-xs text-slate-500">{tr('PDF, JPG, atau PNG, maksimal 10 MB.', 'PDF, JPG or PNG, up to 10 MB.')}</p>
        </div>
      )}
      {problem === 'type' && <p role="alert" className="mt-2 text-sm text-red-600">{tr('Hanya PDF, JPG, atau PNG.', 'Only PDF, JPG or PNG.')}</p>}
      {problem === 'size' && <p role="alert" className="mt-2 text-sm text-red-600">{tr('Berkas lebih dari 10 MB.', 'The file is larger than 10 MB.')}</p>}
      {(upload.error || remove.error || openError) && <p role="alert" className="mt-2 text-sm text-red-600">{upload.error?.message || remove.error?.message || openError}</p>}
    </Card>
  )
}
