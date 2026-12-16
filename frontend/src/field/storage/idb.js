import { DB_NAME, DB_VERSION, STORES } from '../constants'

const wrap = (req) =>
  new Promise((resolve, reject) => {
    req.onsuccess = () => resolve(req.result)
    req.onerror = () => reject(req.error)
  })

/** IndexedDB store `dms-field` (ADR-0006 D5): out-of-line keys, one object store per D5 table. */
export function createIdbStore(factory = globalThis.indexedDB) {
  let dbPromise = null
  const open = () => {
    if (!dbPromise) {
      dbPromise = new Promise((resolve, reject) => {
        const req = factory.open(DB_NAME, DB_VERSION)
        req.onupgradeneeded = () => {
          for (const s of STORES) if (!req.result.objectStoreNames.contains(s)) req.result.createObjectStore(s)
        }
        req.onsuccess = () => resolve(req.result)
        req.onerror = () => reject(req.error)
      })
    }
    return dbPromise
  }
  const os = async (store, mode) => (await open()).transaction(store, mode).objectStore(store)
  return {
    async get(store, key) {
      return wrap((await os(store, 'readonly')).get(key))
    },
    async put(store, key, value) {
      await wrap((await os(store, 'readwrite')).put(value, key))
    },
    async remove(store, key) {
      await wrap((await os(store, 'readwrite')).delete(key))
    },
    async all(store) {
      return wrap((await os(store, 'readonly')).getAll()) // key order ascending
    },
    /** Close and delete the whole database (logout wipe, D10). */
    async destroy() {
      if (dbPromise) (await dbPromise.catch(() => null))?.close()
      dbPromise = null
      await new Promise((resolve, reject) => {
        const req = factory.deleteDatabase(DB_NAME)
        req.onsuccess = () => resolve()
        req.onerror = () => reject(req.error)
        req.onblocked = () => resolve()
      })
    },
  }
}
