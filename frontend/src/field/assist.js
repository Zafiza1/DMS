import { toDiscard, toWire } from './queue'
import { wipeLocal } from './session'

const SENDABLE = ['pending', 'sending', 'rejected', 'blocked']
const OK = (res) => res && (res.status === 'accepted' || (res.status === 'duplicate' && res.storedStatus !== 'rejected'))

/**
 * Supervisor assist on a shared phone (ADR-0006 D10, API-SPEC 5.10): the Supervisor signs in with their own web
 * credentials, the previous user's queue is uploaded as that user's events, anything refused gets a discard notice,
 * and only then is the device wiped with an audited confirmation. Nothing is dropped without the server knowing.
 */
export function createAssist({ store, api, queue, cacheStorage }) {
  const owner = async () => (await queue.list())[0]?.userId ?? null

  async function issue({ username, password }) {
    const deviceId = await store.get('meta', 'deviceId')
    const previousUserId = await owner()
    if (!previousUserId) throw new Error('Tidak ada antrean di perangkat ini.')
    const res = await api.assistIssue({ username, password, device_id: deviceId, previous_user_id: previousUserId })
    return { token: res.token, deviceId, previousUserId, sessionId: res.sessionId, expiresAt: res.expiresAt }
  }

  /**
   * Upload every unsent record. Photos and signatures not yet on the server cannot go through assist (the assist
   * token reaches only the assist routes): they are sent as discard notices with that reason.
   * Returns `{accepted, refused[]}`; refused records keep the server answer in `assistResult`.
   */
  async function upload(assist) {
    const all = await queue.list()
    const noFile = all.filter((r) => SENDABLE.includes(r.status) && r.type === 'evidence.attach' && !r.payload?.upload_id)
    const events = all.filter((r) => SENDABLE.includes(r.status) && !noFile.includes(r))
    const discards = [
      ...all.filter((r) => r.status === 'discard_pending'),
      ...noFile.map((r) => ({ ...r, discard: { reason: 'LAINNYA', reasonText: 'Bukti belum terunggah; tidak dapat dikirim lewat bantuan Supervisor', summary: `${r.payload?.kind === 'signature' ? 'Tanda tangan' : 'Foto'} belum terunggah` } })),
    ]
    let accepted = 0
    const refused = []
    for (let i = 0; i < events.length; i += 20) {
      const chunk = events.slice(i, i + 20)
      const res = await api.assistUpload(assist, { events: chunk.map((r) => ({ ...toWire(r), user_id: r.userId })) })
      const byId = new Map((res.results || []).map((x) => [x.client_event_id, x]))
      for (const r of chunk) {
        const result = byId.get(r.clientEventId) || { status: 'rejected', code: 'NO_RESULT' }
        await store.put('outbox', r.seq, { ...r, assistResult: result })
        if (OK(result)) accepted += 1
        else refused.push({ ...r, assistResult: result })
      }
    }
    for (let i = 0; i < discards.length; i += 50) {
      const chunk = discards.slice(i, i + 50)
      await api.assistUpload(assist, { discards: chunk.map(toDiscard) })
      for (const r of chunk) await store.put('outbox', r.seq, { ...r, status: 'discard_pending', assistDiscarded: true })
    }
    return { accepted, refused, discarded: discards.length }
  }

  /** Discard notices for the records the server refused, with the reason the Supervisor chose. */
  async function discardRefused(assist, refused, { reason, reasonText }) {
    for (let i = 0; i < refused.length; i += 50) {
      const chunk = refused.slice(i, i + 50).map((r) => ({
        ...r, discard: { reason, reasonText: reasonText || null, summary: `${r.type} ditolak (${r.assistResult?.code || '-'}), dibuang lewat bantuan Supervisor` },
      }))
      await api.assistUpload(assist, { discards: chunk.map(toDiscard) })
    }
  }

  /** Audited wipe: the server checks it holds an answer for every id, then the device is cleared. */
  async function wipe(assist) {
    const ids = (await queue.list()).map((r) => r.clientEventId)
    await api.assistWipe(assist, { device_id: assist.deviceId, previous_user_id: assist.previousUserId, event_count: ids.length, client_event_ids: ids })
    await wipeLocal(store, cacheStorage)
  }

  return { owner, issue, upload, discardRefused, wipe }
}
