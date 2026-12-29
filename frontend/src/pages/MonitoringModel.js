import { tr } from '../i18n'

/** Pure helpers for the Trip monitoring screen (GET /trips). */

export const ATTENTION = {
  late_departure: { label: ['Terlambat berangkat', 'Late departure'], tone: 'amber', icon: 'clock' },
  late_arrival: { label: ['Terlambat tiba di titik', 'Late at next stop'], tone: 'red', icon: 'alert' },
  late_return: { label: ['Terlambat kembali', 'Late return'], tone: 'amber', icon: 'clock' },
  job_problem: { label: ['Ada tugas gagal/parsial', 'Failed/partial job'], tone: 'red', icon: 'xCircle' },
}

export const PHASES = [
  { key: 'all', label: ['Semua', 'All'] },
  { key: 'attention', label: ['Perlu perhatian', 'Needs attention'] },
  { key: 'notStarted', label: ['Belum berangkat', 'Not started'] },
  { key: 'onRoad', label: ['Di perjalanan', 'On the road'] },
  { key: 'finished', label: ['Selesai', 'Finished'] },
]

const EVENT_LABELS = {
  'checklist.submit': ['Daftar periksa dikirim', 'Checklist sent'],
  'trip.start': ['Berangkat', 'Departed'],
  'trip.finish': ['Perjalanan selesai', 'Trip finished'],
  'stop.arrive': ['Tiba di titik', 'Arrived at stop'],
  'stop.complete': ['Titik selesai', 'Stop completed'],
  'stop.depart': ['Meninggalkan titik', 'Left stop'],
}

export const eventLabel = (type) => (EVENT_LABELS[type] ? tr(...EVENT_LABELS[type]) : type ? type.replace(/[._]/g, ' ') : '—')

/** Attention flag with its label in the current language. */
export const attentionOf = (code) => (ATTENTION[code] ? { ...ATTENTION[code], label: tr(...ATTENTION[code].label) } : null)

/** Trips of the selected phase tab; attention sorts the late ones first by departure. */
export function filterTrips(trips, phase) {
  const rows = trips || []
  if (phase === 'attention') return rows.filter((t) => t.attention)
  if (!phase || phase === 'all') return rows
  return rows.filter((t) => t.phase === phase)
}

/** How far along the route a trip is, 0..1: stops reached when it has stops, otherwise jobs handled. */
export function progressOf(trip) {
  if (trip?.stops?.total) return trip.stops.arrived / trip.stops.total
  if (trip?.jobs?.total) return (trip.jobs.done + trip.jobs.problem) / trip.jobs.total
  return trip?.phase === 'finished' ? 1 : 0
}

/** Tab counts from the server meta, falling back to counting the rows. */
export function phaseCounts(meta, trips) {
  const c = meta?.counts
  if (c) return { all: c.total, attention: c.attention, notStarted: c.notStarted, onRoad: c.onRoad, finished: c.finished }
  const rows = trips || []
  return {
    all: rows.length,
    attention: rows.filter((t) => t.attention).length,
    notStarted: rows.filter((t) => t.phase === 'notStarted').length,
    onRoad: rows.filter((t) => t.phase === 'onRoad').length,
    finished: rows.filter((t) => t.phase === 'finished').length,
  }
}
