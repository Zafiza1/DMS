import { tr } from '../i18n'

/**
 * ERP pull integration screens (T-081, API-SPEC §5.8, ADR-0005): run/quarantine labels, connection form mapping.
 * Pure helpers so the pages stay thin and the rules are unit tested.
 */

/** Run statuses (ErpSyncRun::STATUSES) → label and badge tone. */
export function runStatus(status) {
  switch (status) {
    case 'queued': return { label: tr('Antre', 'Queued'), tone: 'slate' }
    case 'running': return { label: tr('Berjalan', 'Running'), tone: 'blue' }
    case 'succeeded': return { label: tr('Berhasil', 'Succeeded'), tone: 'emerald' }
    case 'partial': return { label: tr('Sebagian', 'Partial'), tone: 'amber' }
    case 'failed': return { label: tr('Gagal', 'Failed'), tone: 'red' }
    default: return { label: status || '—', tone: 'slate' }
  }
}

/** A queued or running run is still moving: the screen polls until it settles. */
export const isActiveRun = (status) => status === 'queued' || status === 'running'

export const RUN_STATUSES = ['queued', 'running', 'succeeded', 'partial', 'failed']

export function triggerLabel(trigger) {
  return trigger === 'manual' ? tr('Manual', 'Manual') : trigger === 'schedule' ? tr('Terjadwal', 'Scheduled') : trigger || '—'
}

/** Item outcomes of one run (RunItemResource). */
export function itemOutcome(outcome) {
  switch (outcome) {
    case 'created': return { label: tr('Dibuat', 'Created'), tone: 'emerald' }
    case 'updated': return { label: tr('Diperbarui', 'Updated'), tone: 'blue' }
    case 'skipped': return { label: tr('Dilewati', 'Skipped'), tone: 'slate' }
    case 'warning': return { label: tr('Peringatan', 'Warning'), tone: 'amber' }
    case 'failed': return { label: tr('Gagal', 'Failed'), tone: 'red' }
    default: return { label: outcome || '—', tone: 'slate' }
  }
}

/** Reason codes (ErrorCatalogue RUN_ITEM + ERP warnings) in plain language; unknown codes show as is. */
const REASONS = {
  UNMAPPED_DOC_TYPE: ['Jenis dokumen ERP belum dipetakan ke jenis permintaan', 'ERP document type is not mapped to a request type'],
  STALE_REVISION: ['Revisi lebih lama dari yang sudah ada', 'Older revision than the one already imported'],
  UNCHANGED: ['Isi dokumen tidak berubah', 'Document content did not change'],
  CANCELLED_BEFORE_IMPORT: ['Dibatalkan di ERP sebelum diimpor', 'Cancelled in the ERP before import'],
  GOODS_HANDED_OVER: ['Barang sudah diserahkan gudang menurut ERP', 'Goods already handed over according to the ERP'],
  GOODS_RECEIVED: ['Barang sudah diterima gudang menurut ERP', 'Goods already received according to the ERP'],
  REQUEST_TERMINAL: ['Permintaan sudah selesai/dibatalkan; revisi tidak diterapkan', 'Request already closed; revision not applied'],
  PAYLOAD_INVALID: ['Data dari ERP tidak valid', 'Invalid data from the ERP'],
  RUN_ABANDONED: ['Sinkronisasi terhenti sebelum selesai', 'The run stopped before finishing'],
  CHANGED_AT_IN_FUTURE: ['Waktu perubahan di ERP ada di masa depan', 'ERP change time is in the future'],
  ERP_ORDER_VIOLATION: ['Urutan data ERP tidak sesuai', 'ERP data out of order'],
  RUN_CAP_REACHED: ['Batas jumlah dokumen per sinkronisasi tercapai', 'Per-run document cap reached'],
  QUARANTINED: ['Dikarantina setelah gagal berulang', 'Quarantined after repeated failures'],
  ERP_NEEDS_COMPLETION: ['Perlu dilengkapi Admin Distribusi', 'Needs completion by Admin Distribusi'],
  ERP_REVISION_AVAILABLE: ['Ada revisi baru dari ERP', 'A new ERP revision is available'],
  ERP_REVISION_AFTER_VALIDATION: ['Revisi ERP datang setelah validasi', 'ERP revision arrived after validation'],
  ERP_DOCUMENT_CANCELLED: ['Dokumen dibatalkan di ERP', 'Document cancelled in the ERP'],
  ERP_PO_RECEIVED: ['Barang PO sudah diterima gudang', 'PO goods already received'],
  ERP_PO_PARTLY_RECEIVED: ['Sebagian barang PO sudah diterima gudang', 'PO goods partly received'],
  ERP_PO_CLOSED: ['PO sudah ditutup di ERP', 'PO closed in the ERP'],
  ERP_ANOMALY: ['Anomali data ERP', 'ERP data anomaly'],
  ERP_UNREACHABLE: ['ERP tidak dapat dihubungi', 'ERP unreachable'],
  ERP_TIMEOUT: ['ERP tidak menjawab tepat waktu', 'ERP timed out'],
  ERP_AUTH_FAILED: ['Autentikasi ke ERP gagal', 'ERP authentication failed'],
  ERP_NOT_CONFIGURED: ['Koneksi ERP belum diatur', 'ERP connection not configured'],
}
export function reasonText(code) {
  if (!code) return ''
  const r = REASONS[code]
  return r ? tr(r[0], r[1]) : code
}

export const AUTH_TYPES = [
  ['api_key', 'API key'],
  ['bearer', 'Bearer token'],
]
export const MIN_INTERVAL = 5
export const MAX_INTERVAL = 1440

/** Scheme + host + port of a URL, lower-cased (the server's host identity); '' when the text is not a URL yet. */
export function hostOf(url) {
  try {
    const u = new URL(String(url || '').trim())
    return `${u.protocol}//${u.host}`.toLowerCase()
  } catch {
    return ''
  }
}

/**
 * An existing connection whose host changes loses its stored secret, so the server needs a new one in the same
 * request (422 SECRET_REQUIRED_FOR_NEW_HOST, ErpConnectionSettings). A first save may go without one.
 */
export function needsNewSecret(saved, form) {
  if (form.secret.trim() !== '') return false
  const before = hostOf(saved?.baseUrl)
  const after = hostOf(form.baseUrl)
  return before !== '' && after !== '' && before !== after
}

export function toConnectionForm(c) {
  return {
    baseUrl: c?.baseUrl || '',
    authType: c?.authType || 'api_key',
    secret: '',
    isActive: Boolean(c?.isActive),
    intervalMinutes: String(c?.intervalMinutes ?? 15),
  }
}

/** Form → PUT body. The secret is write-only: sent only when typed, never echoed back. */
export function connectionBody(f) {
  const body = {
    base_url: f.baseUrl.trim(),
    auth_type: f.authType,
    is_active: Boolean(f.isActive),
    interval_minutes: Number.parseInt(f.intervalMinutes, 10),
  }
  if (f.secret.trim() !== '') body.secret = f.secret
  return body
}

/** "8 dibaca · 3 dibuat · 1 gagal": only the non-zero counters, in a fixed order. */
export function runCounts(run) {
  const parts = [
    ['read', tr('dibaca', 'read')], ['created', tr('dibuat', 'created')], ['updated', tr('diperbarui', 'updated')],
    ['skipped', tr('dilewati', 'skipped')], ['warnings', tr('peringatan', 'warnings')], ['failed', tr('gagal', 'failed')],
  ]
  const out = parts.filter(([k]) => Number(run?.[k]) > 0).map(([k, label]) => `${run[k]} ${label}`)
  return out.length ? out.join(' · ') : tr('Tidak ada dokumen baru', 'No new documents')
}

/** Duration between two ISO times as "1 m 05 d" / "42 d"; '' when unfinished. */
export function runDuration(startedAt, finishedAt) {
  if (!startedAt || !finishedAt) return ''
  const s = Math.max(0, Math.round((new Date(finishedAt) - new Date(startedAt)) / 1000))
  const m = Math.floor(s / 60)
  return m ? tr(`${m} m ${String(s % 60).padStart(2, '0')} d`, `${m}m ${String(s % 60).padStart(2, '0')}s`) : tr(`${s} d`, `${s}s`)
}
