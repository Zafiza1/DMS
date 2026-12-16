import { STORES } from '../constants'

/** In-memory store with the same interface as the IndexedDB one (tests, and the fallback when IndexedDB is missing). */
export function createMemoryStore() {
  let data = new Map(STORES.map((s) => [s, new Map()]))
  const bucket = (s) => {
    if (!data.has(s)) throw new Error(`Unknown store ${s}`)
    return data.get(s)
  }
  return {
    async get(store, key) {
      const v = bucket(store).get(key)
      return v === undefined ? undefined : structuredClone(v)
    },
    async put(store, key, value) {
      bucket(store).set(key, structuredClone(value))
    },
    async remove(store, key) {
      bucket(store).delete(key)
    },
    /** All values of a store ordered by key ascending. */
    async all(store) {
      return [...bucket(store).entries()]
        .sort((a, b) => (a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0))
        .map(([, v]) => structuredClone(v))
    },
    async destroy() {
      data = new Map(STORES.map((s) => [s, new Map()]))
    },
  }
}
