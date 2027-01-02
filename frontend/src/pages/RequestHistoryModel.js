import { tr } from '../i18n'
import { requestStatus } from '../labels'
import { fieldLabel } from './RequestModel'

/** Steps of a request as the audit trail names them. */
const ACTIONS = {
  'request.created': ['Permintaan dibuat', 'Request created'],
  'request.updated': ['Data diubah', 'Data changed'],
  'request.erp_updated': ['Diperbarui dari ERP', 'Updated from the ERP'],
  'request.submitted': ['Diajukan', 'Submitted'],
  'request.validated': ['Disetujui', 'Approved'],
  'request.revision': ['Diminta revisi', 'Revision requested'],
  'request.rejected': ['Ditolak', 'Rejected'],
  'request.cancelled': ['Dibatalkan', 'Cancelled'],
  'request.planned': ['Masuk rencana distribusi', 'Added to a distribution plan'],
  'request.in_progress': ['Pengiriman berjalan', 'Delivery started'],
  'request.reconciliation': ['Menunggu rekonsiliasi', 'Waiting for reconciliation'],
  'request.closed': ['Selesai', 'Closed'],
  'request.delivery_confirmed': ['Jumlah terkirim dikonfirmasi', 'Delivered quantities confirmed'],
  'request.cargo_corrected': ['Dimensi muatan dikoreksi', 'Cargo dimensions corrected'],
  'request.attachment_added': ['Lampiran ditambahkan', 'Attachment added'],
  'request.warning_dismissed': ['Peringatan dibaca', 'Warning read'],
}
export const HISTORY_ACTIONS = () => Object.entries(ACTIONS).map(([code, text]) => [code, tr(...text)])

export function historyAction(entry) {
  if (ACTIONS[entry.action]) return tr(...ACTIONS[entry.action])
  return entry.toStatus ? requestStatus(entry.toStatus).label : tr('Perubahan lain', 'Other change')
}

/** No signed-in user means a background job did it; for requests that is the ERP pull. */
export const historyActor = (entry) => entry.actor || tr('Sistem (ERP)', 'System (ERP)')

/** What changed, in words: status step, changed fields and the reviewer's note. */
export function historyDetail(entry) {
  const parts = []
  if (entry.fromStatus && entry.toStatus && entry.fromStatus !== entry.toStatus) parts.push(`${requestStatus(entry.fromStatus).label} → ${requestStatus(entry.toStatus).label}`)
  if (entry.fields?.length) parts.push(`${tr('Kolom', 'Fields')}: ${[...new Set(entry.fields.map(fieldLabel))].join(', ')}`)
  if (entry.note) parts.push(`“${entry.note}”`)
  return parts.join(' · ')
}
