// Field PWA constants (ADR-0006). The base path and API prefix are fixed by D1.
export const DB_NAME = 'dms-field'
export const DB_VERSION = 1
export const STORES = ['session', 'trips', 'outbox', 'blobs', 'meta']
export const API_BASE = '/api/v1'
export const CLIENT_VERSION = '1.0.0' // X-Client-Version; the server refuses older ones with 426 CLIENT_TOO_OLD
export const BATCH_SIZE = 20
export const BACKOFF_MS = [5000, 15000, 45000, 120000] // D6.8: 5 s, 15 s, 45 s, then every 2 minutes
export const REPLAY_TIMER_MS = 30000 // D3.5
export const PIN_ITERATIONS = 310000 // D4: at least 310,000
export const PIN_IDLE_MS = 8 * 60 * 60 * 1000 // D4: ask again after 8 hours
export const PIN_MAX_TRIES = 5
export const TRIP_RETENTION_MS = 72 * 60 * 60 * 1000 // D5
export const FIELD_BASE = '/app'
