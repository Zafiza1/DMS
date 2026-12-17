/** Pure helpers behind the Dashboard: pipeline stages, fleet counts, alert list and the role's focus. */
import { tabCount } from './RequestListModel'

/** Request pipeline, left to right, as stacked-bar segments (each links to the matching Requests tab). */
export function pipelineOf(counts) {
  const stages = [
    { key: 'draft', label: 'Draf & revisi', color: 'bg-slate-400' },
    { key: 'pending', label: 'Pending review', color: 'bg-amber-500' },
    { key: 'ready', label: 'Ready to plan', color: 'bg-blue-500' },
    { key: 'progress', label: 'In progress', color: 'bg-indigo-500' },
    { key: 'completed', label: 'Completed', color: 'bg-emerald-500' },
  ].map((s) => ({ ...s, value: tabCount(counts, s.key) }))
  const total = stages.reduce((n, s) => n + s.value, 0)
  return { stages: stages.map((s) => ({ ...s, share: total ? s.value / total : 0 })), total }
}

const FLEET = [
  { key: 'available', label: 'Tersedia', color: 'bg-emerald-500' },
  { key: 'assigned', label: 'Bertugas', color: 'bg-blue-500' },
  { key: 'maintenance', label: 'Perawatan', color: 'bg-amber-500' },
  { key: 'downtime', label: 'Downtime', color: 'bg-red-500' },
]

/** Vehicles per operational status; retired vehicles are left out of the fleet. */
export function fleetOf(vehicles) {
  const active = (vehicles || []).filter((v) => v.status !== 'retired')
  const rows = FLEET.map((f) => ({ ...f, value: active.filter((v) => v.status === f.key).length }))
  const total = active.length
  return { rows: rows.map((r) => ({ ...r, share: total ? r.value / total : 0 })), total, availableShare: total ? rows[0].value / total : 0 }
}

/** Overdue first, then urgent; each request once, at most `max`. */
export function alertsOf(overdue, urgent, max = 6, now = new Date()) {
  const seen = new Set()
  const out = []
  for (const [list, kind] of [[overdue, 'overdue'], [urgent, 'urgent']]) {
    for (const r of list || []) {
      if (seen.has(r.id) || out.length >= max) continue
      seen.add(r.id)
      const late = r.neededBy && new Date(r.neededBy) < now
      out.push({ ...r, alert: late ? 'overdue' : kind })
    }
  }
  return out
}

/** What the signed-in user mostly needs to see first (APR-0018: permissions, not role names). */
export function focusOf(can) {
  if (can('plan:approve')) return { title: 'Ringkasan operasional', text: 'KPI distribusi, plan yang menunggu persetujuan dan prioritas mendesak.' }
  if (can('request:validate', 'plan:build')) return { title: 'Antrean & perencanaan', text: 'Request yang perlu ditinjau, siap direncanakan, dan prioritas mendesak.' }
  if (can('request:enter')) return { title: 'Request saya', text: 'Request yang perlu dilengkapi dan progres permintaan yang sudah diajukan.' }
  if (can('fleet:view')) return { title: 'Armada', text: 'Ketersediaan kendaraan dan jadwal armada.' }
  return { title: 'Dashboard', text: 'Ringkasan distribusi.' }
}
