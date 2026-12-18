import { TRIP_RETENTION_MS } from './constants'
import { localDate } from './tripView'

const ON_ROAD = ['in_transit', 'partially_completed']

/**
 * Own trips kept on the device (ADR-0006 D5/D11): `GET /field/trips?since=` merges changes and drops `removed[]`;
 * the checklist template rides along. A trip whose day ended more than 72 hours ago and is not on the road is pruned.
 */
export function createTripStore({ store, api, now = () => new Date() }) {
  async function prune() {
    const cutoff = localDate(new Date(now().getTime() - TRIP_RETENTION_MS))
    for (const t of await store.all('trips')) {
      if (t.date && t.date < cutoff && !ON_ROAD.includes(t.status)) await store.remove('trips', t.id)
    }
  }

  async function keepTemplate(template) {
    if (Array.isArray(template)) await store.put('meta', 'checklistTemplate', template)
  }

  /** One poll. Returns `{ok: true}` or `{ok: false, offline, error}`; local data stays as it was on failure. */
  async function sync() {
    const since = await store.get('meta', 'tripsSince')
    let res
    try {
      res = await api.getTrips(since)
    } catch (error) {
      return { ok: false, offline: Boolean(error.network), error }
    }
    for (const trip of res.trips || []) {
      const old = await store.get('trips', trip.id)
      await store.put('trips', trip.id, { ...old, ...trip })
    }
    for (const id of res.removed || []) await store.remove('trips', id)
    await keepTemplate(res.checklistTemplate)
    if (res.serverTime) await store.put('meta', 'tripsSince', res.serverTime)
    await store.put('meta', 'tripsSyncedAt', now().toISOString())
    await prune()
    return { ok: true }
  }

  /** Fresh detail of one trip (with accepted `events[]`); a 404 means it is no longer ours and is removed. */
  async function refresh(id) {
    try {
      const res = await api.getTrip(id)
      await store.put('trips', id, res.trip)
      await keepTemplate(res.checklistTemplate)
      return { ok: true }
    } catch (error) {
      if (error.status === 404) await store.remove('trips', id)
      return { ok: false, offline: Boolean(error.network), error }
    }
  }

  return {
    sync,
    refresh,
    list: () => store.all('trips'),
    get: (id) => store.get('trips', id),
    template: async () => (await store.get('meta', 'checklistTemplate')) || [],
    syncedAt: () => store.get('meta', 'tripsSyncedAt'),
  }
}
