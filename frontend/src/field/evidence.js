import { isoWithOffset } from './queue'

export const QUOTA_WARN_BYTES = 50 * 1024 * 1024 // ADR-0006 D7: warning at 50 MB of queued blobs
export const QUOTA_MAX_BYTES = 150 * 1024 * 1024 // new photos refused at 150 MB
export const PHOTO_MAX_BYTES = 5 * 1024 * 1024 // FieldUploadService::PHOTO_MAX_BYTES
export const SIGNATURE_MAX_BYTES = 200 * 1024 // FieldUploadService::SIGNATURE_MAX_BYTES

export class EvidenceError extends Error {
  constructor(message, code) {
    super(message)
    this.code = code
  }
}

/**
 * Photos and signatures (ADR-0006 D7): the binary goes to the `blobs` store under a client upload id, and an
 * `evidence.attach` event joins the outbox at once. The queue uploads the binary before it sends the event and drops
 * the blob after the server acknowledges the event.
 */
export function createEvidence({ store, queue, uuid = () => crypto.randomUUID(), now = () => new Date() }) {
  async function usage() {
    let bytes = 0
    for (const b of await store.all('blobs')) bytes += b.bytes?.byteLength || 0
    return bytes
  }

  async function add({ userId, trip, stopId, kind, bytes, type }) {
    const limit = kind === 'signature' ? SIGNATURE_MAX_BYTES : PHOTO_MAX_BYTES
    if (bytes.byteLength > limit) {
      throw new EvidenceError(kind === 'signature' ? 'Tanda tangan terlalu besar. Hapus dan ulangi.' : 'Foto terlalu besar (maks. 5 MB). Ambil ulang atau pilih foto lebih kecil.', 'TOO_LARGE')
    }
    if ((await usage()) + bytes.byteLength > QUOTA_MAX_BYTES) {
      throw new EvidenceError('Penyimpanan foto di perangkat penuh. Kirim dulu data yang belum terkirim.', 'QUOTA_FULL')
    }
    const clientUploadId = uuid()
    await store.put('blobs', clientUploadId, { bytes, type, kind, tripId: trip.id, stopId, capturedAt: isoWithOffset(now()) })
    return queue.enqueue({ userId, tripId: trip.id, planVersion: trip.planVersion, type: 'evidence.attach', payload: { stop_id: stopId, kind, client_upload_id: clientUploadId } })
  }

  return { add, usage, get: (clientUploadId) => store.get('blobs', clientUploadId) }
}
