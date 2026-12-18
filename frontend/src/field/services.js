import { createAssist } from './assist'
import { createEvidence } from './evidence'
import { createFieldApi } from './fieldApi'
import { createPinService } from './pin'
import { createQueue } from './queue'
import { createSessionService } from './session'
import { createDefaultStore } from './storage'
import { createTripStore } from './trips'

/** Wires the field services over one store (IndexedDB by default; tests pass a memory store). */
export function createServices({ store = createDefaultStore(), fetchFn, cacheStorage, deviceName } = {}) {
  const api = createFieldApi({ store, fetchFn })
  const queue = createQueue({ store, api })
  const pin = createPinService({ store })
  const session = createSessionService({ store, api, queue, cacheStorage, deviceName })
  const trips = createTripStore({ store, api })
  const evidence = createEvidence({ store, queue })
  const assist = createAssist({ store, api, queue, cacheStorage })
  return { store, api, queue, pin, session, trips, evidence, assist }
}
