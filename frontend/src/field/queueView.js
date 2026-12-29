// Pure helpers behind the queue screen (SCR-26) and the conflict cards (ADR-0006 D9).

export const EVENT_LABELS = {
  checkin: 'Lapor hadir',
  'checklist.submit': 'Daftar periksa kendaraan',
  'trip.start': 'Mulai perjalanan',
  'stop.arrive': 'Tiba di titik',
  'stop.complete': 'Hasil titik singgah',
  'stop.depart': 'Berangkat dari titik',
  'evidence.attach': 'Bukti',
  'trip.finish': 'Selesaikan perjalanan',
}

export const DISCARD_REASONS = [
  { value: 'SALAH_INPUT', label: 'Salah isi' },
  { value: 'TIDAK_JADI', label: 'Tidak jadi dilakukan' },
  { value: 'SUDAH_DITANGANI_SUPERVISOR', label: 'Sudah ditangani Supervisor' },
  { value: 'LAINNYA', label: 'Lainnya' },
]

/** Causes that do not go away by sending the same thing again: only "Buang" is offered. */
const FINAL = new Set([
  'TRIP_NOT_ASSIGNED', 'TRIP_CANCELLED', 'TRIP_NOT_FOUND', 'TRIP_ALREADY_STARTED', 'TRIP_STATE_INVALID', 'STOP_ALREADY_COMPLETED',
  'CHECKLIST_ALREADY_SUBMITTED', 'NOT_FOUND', 'VALIDATION_FAILED', 'ON_BEHALF_NOT_ALLOWED', 'FORBIDDEN', 'CONFLICT',
  'EVIDENCE_FILE_MISSING', 'UPLOAD_TYPE_NOT_ALLOWED', 'UPLOAD_TOO_LARGE', 'UPLOAD_LIMIT_REACHED', 'ONLY_DRIVER_CAN_START',
])
/** A rejected trip.start may be thrown away only when the trip is gone for the driver (D9). */
const START_DISCARDABLE = new Set(['TRIP_CANCELLED', 'PLAN_CHANGED', 'TRIP_NOT_ASSIGNED', 'TRIP_NOT_FOUND', 'TRIP_ALREADY_STARTED'])

export const STATUS_LABELS = {
  pending: { label: 'Menunggu terkirim', tone: 'amber' },
  sending: { label: 'Sedang dikirim', tone: 'blue' },
  rejected: { label: 'Ditolak server', tone: 'red' },
  blocked: { label: 'Tertahan', tone: 'slate' },
  discard_pending: { label: 'Dibuang, menunggu terkirim', tone: 'slate' },
}

/** What the crew may do with a queued record. */
export function actionsFor(record) {
  const code = record.lastError?.code
  if (record.status !== 'rejected') return { resend: false, discard: false }
  const resend = !FINAL.has(code)
  const discard = record.type !== 'trip.start' || START_DISCARDABLE.has(code)
  return { resend, discard }
}

/** One line describing the record: type, stop label when known, and the trip. */
export function describe(record, trips) {
  const trip = (trips || []).find((t) => t.id === record.tripId)
  const stop = trip?.stops?.find((s) => s.id === record.payload?.stop_id)
  let label = EVENT_LABELS[record.type] || record.type
  if (record.type === 'evidence.attach') label = record.payload?.kind === 'signature' ? 'Tanda tangan' : 'Foto'
  if (record.type === 'checkin' && record.onBehalfOf) label = 'Lapor hadir kru'
  return { label: stop ? `${label} · ${stop.label}` : label, tripCode: trip?.code || 'Perjalanan lain' }
}

/** Records grouped by trip in queue order; problems first inside each group are not reordered (order matters). */
export function groupQueue(records, trips) {
  const groups = []
  for (const r of [...(records || [])].sort((a, b) => a.seq - b.seq)) {
    const { tripCode } = describe(r, trips)
    let g = groups.find((x) => x.tripId === r.tripId)
    if (!g) groups.push((g = { tripId: r.tripId, tripCode, records: [], problems: 0 }))
    g.records.push(r)
    if (r.status === 'rejected') g.problems += 1
  }
  return groups.sort((a, b) => b.problems - a.problems)
}

/** Discard form → `{reason, reasonText, summary}` or `{error}`. */
export function discardInput(record, trips, { reason, reasonText }) {
  if (!reason) return { error: 'Pilih alasan membuang data.' }
  const text = (reasonText || '').trim()
  if (reason === 'LAINNYA' && !text) return { error: 'Tulis alasan untuk pilihan Lainnya.' }
  const { label, tripCode } = describe(record, trips)
  return { reason, reasonText: text || null, summary: `${label} - ${tripCode}${record.lastError?.code ? ` (${record.lastError.code})` : ''}` }
}
