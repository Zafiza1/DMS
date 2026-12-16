import { createIdbStore } from './idb'
import { createMemoryStore } from './memory'

/** Default store: IndexedDB `dms-field` when available, otherwise memory (nothing persists then). */
export function createDefaultStore() {
  return typeof indexedDB === 'undefined' ? createMemoryStore() : createIdbStore()
}
