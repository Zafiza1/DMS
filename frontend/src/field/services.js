import { createFieldApi } from './fieldApi'
import { createPinService } from './pin'
import { createQueue } from './queue'
import { createSessionService } from './session'
import { createDefaultStore } from './storage'

/** Wires the field services over one store (IndexedDB by default; tests pass a memory store). */
export function createServices({ store = createDefaultStore(), fetchFn, cacheStorage, deviceName } = {}) {
  const api = createFieldApi({ store, fetchFn })
  const queue = createQueue({ store, api })
  const pin = createPinService({ store })
  const session = createSessionService({ store, api, queue, cacheStorage, deviceName })
  return { store, api, queue, pin, session }
}
