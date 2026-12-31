import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { getCrewOptions, getWorkOrder, saveCrew } from '../api/workOrders'
import { useAuth } from '../auth/AuthContext'
import { ApiError, ErrorState, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Alert, Card, PageHeader, StatusBadge } from '../components/ui'
import { formatDate, formatDateTime, formatQty } from '../format'
import { tr } from '../i18n'
import { vehicleType } from '../labels'
import { crewNames, timeOf } from './WorkOrderModel'

/** One work order (SPK): choose the crew, then print it. */
export default function WorkOrder() {
  const { id } = useParams()
  const { can } = useAuth()
  const { data, isLoading, error, refetch } = useQuery({ queryKey: ['work-order', id], queryFn: () => getWorkOrder(id) })
  if (isLoading) return <LoadingState />
  if (error) return <ErrorState error={error} onRetry={() => refetch()} title={tr('Surat perintah kerja tidak dapat dimuat', 'The work order could not be loaded')} />
  const w = data.data

  return (
    <div>
      <div className="print:hidden">
        <PageHeader back={{ to: '/work-orders', label: tr('Surat perintah kerja', 'Work orders') }} title={<span className="font-mono">{w.spkNo}</span>} meta={<StatusBadge kind="trip" status={w.status} />}
          actions={<>
            {can('readiness:view') && <Link to={`/readiness/trips/${w.id}?plan=${w.plan.id}`} className="btn btn-secondary">{tr('Pemuatan & kesiapan', 'Loading & readiness')}</Link>}
            <button type="button" className="btn btn-primary" onClick={() => window.print()}><Icon name="clipboard" />{tr('Cetak SPK', 'Print work order')}</button>
          </>} />
        {w.canChooseCrew && can('trip:assign') && <CrewChooser key={w.updatedAt} order={w} />}
      </div>
      <Sheet w={w} />
    </div>
  )
}

function CrewChooser({ order }) {
  const qc = useQueryClient()
  const [driver, setDriver] = useState(order.crew.find((c) => c.role === 'driver')?.crewMemberId || '')
  const [helpers, setHelpers] = useState(order.crew.filter((c) => c.role !== 'driver').map((c) => c.crewMemberId))
  const { data, isLoading, error, refetch } = useQuery({ queryKey: ['crew-options', order.id], queryFn: () => getCrewOptions(order.id) })
  const options = data?.data || []
  const save = useMutation({
    mutationFn: () => saveCrew(order.id, {
      expected_updated_at: order.updatedAt,
      crew: [{ crew_member_id: driver, role: 'driver' }, ...helpers.map((h) => ({ crew_member_id: h, role: 'helper' }))],
    }),
    onSuccess: (answer) => {
      qc.setQueryData(['work-order', order.id], answer)
      for (const key of ['work-orders', 'crew-options', 'plan', 'trip-readiness', 'schedule']) qc.invalidateQueries({ queryKey: [key] })
    },
  })
  const toggle = (h) => setHelpers((list) => (list.includes(h) ? list.filter((x) => x !== h) : [...list, h]))

  return (
    <Card className="mb-3" title={tr('Pilih kru', 'Choose the crew')} actions={<Link to="/attendance" className="btn btn-ghost btn-sm">{tr('Kehadiran kru', 'Crew attendance')}</Link>}>
      {isLoading ? <LoadingState /> : error ? <ErrorState error={error} onRetry={() => refetch()} title={tr('Kru tidak dapat dimuat', 'The crew could not be loaded')} /> : options.length === 0 ? (
        <Alert tone="warning">{tr('Belum ada kru yang hadir hari ini.', 'No crew is present today.')} <Link to="/attendance">{tr('Catat kehadiran', 'Record attendance')}</Link></Alert>
      ) : (
        <form onSubmit={(e) => { e.preventDefault(); save.mutate() }}>
          <div className="grid gap-4 md:grid-cols-2">
            <People legend={tr('Sopir', 'Driver')} type="radio" options={options.filter((o) => o.role === 'driver' || o.crewMemberId === driver)} issuesOf={(o) => o.driverIssues}
              isChosen={(o) => o.crewMemberId === driver} onPick={(o) => { setDriver(o.crewMemberId); setHelpers((list) => list.filter((x) => x !== o.crewMemberId)) }}
              empty={tr('Tidak ada sopir yang hadir.', 'No driver is present.')} />
            <People legend={tr('Kernet', 'Helpers')} type="checkbox" options={options.filter((o) => o.crewMemberId !== driver)} issuesOf={(o) => o.helperIssues}
              isChosen={(o) => helpers.includes(o.crewMemberId)} onPick={(o) => toggle(o.crewMemberId)} empty={tr('Tidak ada kernet yang hadir.', 'No helper is present.')} />
          </div>
          <ApiError error={save.error} />
          <div className="mt-3 flex items-center gap-3">
            <button type="submit" className="btn btn-primary" disabled={!driver || save.isPending}>{save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Simpan kru', 'Save crew')}</button>
          </div>
        </form>
      )}
    </Card>
  )
}

/** People who cannot take the role stay visible with the reason, so nobody wonders where they are. */
function People({ legend, type, options, issuesOf, isChosen, onPick, empty }) {
  return (
    <fieldset className="min-w-0">
      <legend className="field-label">{legend}</legend>
      {options.length === 0 && <p className="text-sm text-slate-500">{empty}</p>}
      <div className="max-h-64 space-y-1 overflow-y-auto">
        {options.map((o) => {
          const issues = issuesOf(o)
          return (
            <label key={o.crewMemberId} className={`flex items-start gap-2 rounded-lg border px-3 py-2 text-sm ${isChosen(o) ? 'border-blue-400 bg-blue-50' : 'border-line'} ${issues.length ? 'text-slate-500' : 'cursor-pointer'}`}>
              <input type={type} name={type === 'radio' ? 'driver' : undefined} className="mt-0.5" checked={isChosen(o)} disabled={issues.length > 0 && !isChosen(o)} onChange={() => onPick(o)} />
              <span><span className="font-medium">{o.name}</span>{!o.present && <span className="text-xs"> · {tr('tidak hadir hari ini', 'not present today')}</span>}
                {issues.map((text) => <span key={text} className="block text-xs text-red-700">{text}</span>)}</span>
            </label>
          )
        })}
      </div>
    </fieldset>
  )
}

/** The paper the crew takes along. */
function Sheet({ w }) {
  const facts = [
    [tr('Tanggal', 'Date'), formatDate(w.tripDate)],
    [tr('Berangkat', 'Departure'), `${timeOf(w.departAt)} WIB`],
    [tr('Rencana kembali', 'Planned return'), w.returnAt ? `${formatDateTime(w.returnAt, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' })} WIB` : '—'],
    [tr('Kendaraan', 'Vehicle'), w.vehicle ? `${w.vehicle.plateNo} · ${vehicleType(w.vehicle.type)}` : '—'],
    [tr('Sopir', 'Driver'), crewNames(w.crew, true) || '—'],
    [tr('Kernet', 'Helpers'), crewNames(w.crew, false) || '—'],
    [tr('Tempat muat', 'Loading place'), [w.loadingLocation, w.loadingPoint].filter(Boolean).join(' · ') || '—'],
    [tr('Rencana distribusi', 'Distribution plan'), `${w.plan.code} · ${w.tripCode}`],
  ]
  return (
    <article className="card p-5 text-sm print:border-0 print:p-0 print:shadow-none" aria-label={tr('Surat perintah kerja', 'Work order')}>
      <header className="mb-4 flex items-start justify-between border-b-2 border-slate-900 pb-3">
        <div><h2 className="text-lg font-bold text-slate-900">{tr('SURAT PERINTAH KERJA', 'WORK ORDER')}</h2><p className="text-slate-600">SIG DMS</p></div>
        <p className="font-mono text-lg font-bold">{w.spkNo}</p>
      </header>
      <dl className="mb-4 grid grid-cols-2 gap-x-6 gap-y-2 lg:grid-cols-4 print:grid-cols-2">
        {facts.map(([label, value]) => <div key={label}><dt className="text-xs text-slate-500">{label}</dt><dd className="font-medium text-slate-900">{value}</dd></div>)}
      </dl>
      <h3 className="mb-1 font-semibold">{tr('Rute', 'Route')}</h3>
      <ol className="mb-4 list-decimal space-y-1 pl-5">
        {w.stopList.map((s) => <li key={s.seq}><span className="font-medium">{s.label}</span>{s.address && s.address !== s.label && <span className="block text-xs text-slate-600">{s.address}</span>}</li>)}
      </ol>
      <h3 className="mb-1 font-semibold">{tr('Barang', 'Goods')}</h3>
      <div className="overflow-x-auto">
        <table className="table mb-4">
          <thead><tr><th scope="col">{tr('Referensi', 'Reference')}</th><th scope="col">{tr('Barang', 'Goods')}</th><th scope="col" className="text-right">{tr('Jumlah', 'Quantity')}</th></tr></thead>
          <tbody>{w.goods.map((g, i) => <tr key={i}><td className="whitespace-nowrap">{g.refNo || g.requestCode}</td><td>{g.item || '—'}</td><td className="text-right whitespace-nowrap">{formatQty(g.qty)} {g.uom}</td></tr>)}</tbody>
        </table>
      </div>
      {(w.loadingNotes || w.notes) && <p className="mb-4 whitespace-pre-line"><b>{tr('Catatan', 'Notes')}:</b> {[w.loadingNotes, w.notes].filter(Boolean).join('\n')}</p>}
      <div className="mt-8 hidden grid-cols-3 gap-6 text-center print:grid">
        {[tr('Dibuat oleh', 'Issued by'), tr('Petugas gudang', 'Warehouse'), tr('Sopir', 'Driver')].map((who) => <div key={who}><p>{who}</p><p className="mt-16 border-t border-slate-900 pt-1">&nbsp;</p></div>)}
      </div>
    </article>
  )
}
