/** Pure helpers for the Live tracking screen (GET /trips). */

export const ATTENTION = {
  late_departure: { label: 'Terlambat berangkat', tone: 'amber', icon: 'clock' },
  late_arrival: { label: 'Terlambat tiba di stop', tone: 'red', icon: 'alert' },
  late_return: { label: 'Terlambat kembali', tone: 'amber', icon: 'clock' },
  job_problem: { label: 'Ada job gagal/parsial', tone: 'red', icon: 'xCircle' },
}

export const PHASES = [
  { key: 'all', label: 'Semua' },
  { key: 'attention', label: 'Perlu perhatian' },
  { key: 'notStarted', label: 'Belum berangkat' },
  { key: 'onRoad', label: 'Di perjalanan' },
  { key: 'finished', label: 'Selesai' },
]

const EVENT_LABELS = {
  'checklist.submit': 'Checklist dikirim',
  'trip.start': 'Berangkat',
  'trip.finish': 'Trip selesai',
  'stop.arrive': 'Tiba di stop',
  'stop.complete': 'Stop selesai',
  'stop.depart': 'Meninggalkan stop',
}

export const eventLabel = (type) => EVENT_LABELS[type] || (type ? type.replace(/[._]/g, ' ') : '—')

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
