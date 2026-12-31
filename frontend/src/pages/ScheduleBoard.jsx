import { tr, locale } from '../i18n'
import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { getScheduleBoard } from '../api/fleet'
import { Alert, Badge, Card, EmptyState, Loading, PageHeader, Segmented } from '../components/ui'
import { roleLabel } from '../labels'
import { BLOCK_LABELS, addDays, clashByResource, clashByTrip, dayRange, entriesOnDay, retryNetworkOnly } from './FleetModel'
import { hoursLabel } from './scheduleHours'

const option = (value, id, en) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) })
const RANGES = [option('1', 'Hari', 'Day'), option('7', 'Minggu', 'Week'), option('14', '14 hari', '14 days')]
const RESOURCES = [option('both', 'Semua', 'All'), option('vehicle', 'Kendaraan', 'Vehicles'), option('crew', 'Kru', 'Crew')]
const READINESS = [option('', 'Semua kondisi', 'All conditions'), option('ready', 'Siap', 'Ready'), option('not_ready', 'Belum siap', 'Not ready'), option('blocked', 'Diblokir', 'Blocked')]

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

const dayLabel = (day) => new Date(`${day}T00:00:00Z`).toLocaleDateString(locale(), { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' })

/**
 * Schedule board SCR-14 (FR-024): vehicles and crew by day with trips and blocks. Clashes show in red
 * (both plans committed) or amber (a draft is involved); drafts are dashed and say "Draf". Colour is
 * never the only signal: every clash also carries a text label and is listed below the board.
 */
export default function ScheduleBoard() {
  const [params, setParams] = useSearchParams()
  const [showIdle, setShowIdle] = useState(false)
  const from = params.get('from') || today()
  const days = Number(params.get('days') || '7')
  const resource = params.get('resource') || 'both'
  const readiness = params.get('readiness') || ''
  const to = addDays(from, days - 1)

  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['schedule-board', from, to, resource, readiness],
    queryFn: () => getScheduleBoard({ from, to, view: days === 1 ? 'day' : 'week', resource, readiness: resource === 'crew' ? '' : readiness }),
    placeholderData: (previous) => previous,
    retry: retryNetworkOnly,
  })
  const board = data?.data
  const set = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (value === '' || value == null) p.delete(key)
    else p.set(key, value)
    return p
  }, { replace: true })
  const shift = (direction) => set('from', addDays(from, direction * days))
  const columns = dayRange(from, to)
  const tripSeverity = clashByTrip(board?.clashes)
  const rowSeverity = clashByResource(board?.clashes)
  // Crew without a trip or leave would fill the page with empty rows; they show on request.
  const all = board?.rows || []
  const idle = resource === 'both' ? all.filter((r) => r.resourceType === 'crew' && r.entries.length === 0) : []
  const rows = showIdle ? all : all.filter((r) => !idle.includes(r))

  return (
    <div className="space-y-3">
      <PageHeader title={tr('Perjalanan & jadwal', 'Trips & schedule')} />

      <section aria-label={tr('Filter', 'Filters')} className="flex flex-wrap items-end gap-3 text-sm">
        <Segmented label={tr('Rentang', 'Range')} value={String(days)} onChange={(v) => set('days', v === '7' ? '' : v)} options={RANGES} />
        <Segmented label={tr('Sumber daya', 'Resources')} value={resource} onChange={(v) => set('resource', v === 'both' ? '' : v)} options={RESOURCES} />
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Mulai', 'Start')}</span>
          <input type="date" value={from} onChange={(e) => e.target.value && set('from', e.target.value)} className="border px-3 py-1.5" />
        </label>
        {resource !== 'crew' && (
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{tr('Kondisi kendaraan', 'Vehicle condition')}</span>
            <select value={readiness} onChange={(e) => set('readiness', e.target.value)} className="border px-3 py-2">
              {READINESS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </label>
        )}
        <div className="flex gap-2">
          <button type="button" className="btn btn-secondary" onClick={() => shift(-1)}>{tr('Sebelumnya', 'Previous')}</button>
          <button type="button" className="btn btn-secondary" onClick={() => set('from', '')}>{tr('Hari ini', 'Today')}</button>
          <button type="button" className="btn btn-secondary" onClick={() => shift(1)}>{tr('Berikutnya', 'Next')}</button>
        </div>
      </section>

      {((board?.clashes || []).length > 0 || rows.some((r) => r.entries.some((e) => e.tentative))) && <Legend />}
      {error && <Alert tone="error">{tr('Jadwal tidak dapat dimuat', 'The schedule could not be loaded')}: {error.message}</Alert>}
      {board && data.meta?.truncated && <Alert tone="warning">{tr(`Daftar dipotong pada ${data.meta.maxRows} baris per jenis. Persempit dengan filter.`, `The list is cut at ${data.meta.maxRows} rows per type. Narrow it with the filters.`)}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? tr('Memuat jadwal', 'Loading schedule') : tr(`${rows.length} baris, ${board?.clashes?.length || 0} bentrok`, `${rows.length} rows, ${board?.clashes?.length || 0} clashes`)}</p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-4"><Loading label={tr('Memuat jadwal…', 'Loading schedule…')} /></div> : rows.length === 0 ? (
          <EmptyState icon="truck" title={tr('Tidak ada data', 'No data')}>{tr('Tidak ada kendaraan atau kru yang cocok dengan filter ini.', 'No vehicles or crew match these filters.')}</EmptyState>
        ) : (
          <div className={`relative overflow-x-auto ${isFetching ? 'opacity-60' : ''}`}>
            <table className="table min-w-full" data-testid="schedule-board">
              <caption className="sr-only">{tr(`Jadwal ${from} sampai ${to}`, `Schedule ${from} to ${to}`)}</caption>
              <thead>
                <tr>
                  <th scope="col" className="sticky left-0 bg-white">{tr('Sumber daya', 'Resources')}</th>
                  {columns.map((d) => <th key={d} scope="col" className="whitespace-nowrap">{dayLabel(d)}</th>)}
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={`${row.resourceType}:${row.resourceId}`} data-testid="board-row">
                    <th scope="row" className="sticky left-0 bg-white text-left font-medium whitespace-nowrap">
                      <span className="block">{row.label}</span>
                      <span className="text-xs font-normal text-slate-500">{row.resourceType === 'vehicle' ? tr('Kendaraan', 'Vehicle') : row.crewRole ? roleLabel(row.crewRole) : tr('Kru', 'Crew')}</span>
                      {rowSeverity[`${row.resourceType}:${row.resourceId}`] && <ClashTag severity={rowSeverity[`${row.resourceType}:${row.resourceId}`]} />}
                    </th>
                    {columns.map((d) => (
                      <td key={d} className="align-top">
                        <div className="flex min-w-26 flex-col gap-1">
                          {entriesOnDay(row, d).map((e, i) => <Entry key={`${e.tripId || e.blockType}-${i}`} entry={e} day={d} severity={tripSeverity[e.tripId]} fallback={rowSeverity[`${row.resourceType}:${row.resourceId}`]} />)}
                        </div>
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {idle.length > 0 && (
          <div className="border-t border-line px-5 py-3">
            <button type="button" className="link text-sm" aria-expanded={showIdle} onClick={() => setShowIdle(!showIdle)}>
              {showIdle ? tr('Sembunyikan kru tanpa jadwal', 'Hide crew without a schedule') : tr(`Tampilkan ${idle.length} kru tanpa jadwal`, `Show ${idle.length} crew without a schedule`)}
            </button>
          </div>
        )}
      </Card>

      {(board?.clashes || []).length > 0 && (
        <Card title={tr(`Bentrok (${board.clashes.length})`, `Clashes (${board.clashes.length})`)} bodyClassName="">
          <ul className="divide-y divide-slate-100 text-sm" data-testid="clash-list">
            {board.clashes.map((c, i) => (
              <li key={i} className="flex flex-wrap items-center gap-2 px-4 py-3">
                <ClashTag severity={c.severity} />
                <span>{rows.find((r) => r.resourceId === c.resourceId)?.label || c.resourceType}:</span>
                <span className="font-mono text-xs">{c.a.tripCode || tr('(disembunyikan)', '(hidden)')}</span>
                <span className="text-slate-500">{tr('dan', 'vs')}</span>
                <span className="font-mono text-xs">{c.b.tripCode || tr('(disembunyikan)', '(hidden)')}</span>
                {c.a.tripId && <Link className="link text-xs" to={`/plans/${c.a.planId}`}>{tr('Buka rencana', 'Open plan')}</Link>}
              </li>
            ))}
          </ul>
        </Card>
      )}
    </div>
  )
}

function ClashTag({ severity }) {
  return severity === 'error'
    ? <Badge tone="red" dot className="ml-1">{tr('Bentrok', 'Clash')}</Badge>
    : <Badge tone="amber" dot className="ml-1">{tr('Berpotensi bentrok', 'Possible clash')}</Badge>
}

function Legend() {
  return (
    <p className="flex flex-wrap items-center gap-3 text-xs text-slate-600">
      <Badge tone="red" dot>{tr('Bentrok (kedua rencana terkunci)', 'Clash (both plans locked)')}</Badge>
      <Badge tone="amber" dot>{tr('Peringatan (melibatkan draf)', 'Warning (involves a draft)')}</Badge>
      <span className="rounded border border-dashed border-slate-400 px-1.5 py-0.5">{tr('Draf', 'Draft')}</span>
    </p>
  )
}

function Entry({ entry: e, day, severity, fallback }) {
  if (e.kind === 'block') {
    return <span className="rounded bg-slate-100 px-2 py-1 text-xs text-slate-700" title={e.reason || undefined}>{BLOCK_LABELS[e.blockType] || e.blockType}</span>
  }
  const sev = severity || (e.tripId ? null : fallback)
  const tone = sev === 'error' ? 'border-red-400 bg-red-50 text-red-900' : sev === 'warning' ? 'border-amber-400 bg-amber-50 text-amber-900' : 'border-blue-200 bg-blue-50 text-blue-900'
  const label = e.tripCode || tr('Perjalanan', 'Trip')
  const body = (
    <>
      <span className="block text-sm font-semibold tabular-nums">{hoursLabel(e, day)}</span>
      <span className="font-mono">{label}</span>
      {e.tentative && <span className="ml-1">{tr('Draf', 'Draft')}</span>}
      {sev && <span className="ml-1 font-semibold">{sev === 'error' ? tr('Bentrok', 'Clash') : tr('Peringatan', 'Warning')}</span>}
    </>
  )
  const cls = `block rounded border px-2 py-1 text-xs ${tone} ${e.tentative ? 'border-dashed' : ''}`
  return e.tripId
    ? <Link to={`/readiness/trips/${e.tripId}${e.planId ? `?plan=${e.planId}` : ''}`} className={cls} data-testid="board-entry">{body}</Link>
    : <span className={cls} data-testid="board-entry">{body}</span>
}
