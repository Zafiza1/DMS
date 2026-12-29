import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { saveCostRates } from '../../api/plans'
import { formatQty } from '../../format'
import { tr } from '../../i18n'
import Icon from '../Icon'
import { Alert } from '../ui'
import PanelHeader from './PanelHeader'

const rupiah = (n) => (n === null ? '—' : `Rp ${formatQty(Math.round(n))}`)

/** Crew allowance per region and fuel cost per trip, with the rates behind them. */
export default function CostAnalytics({ items, rates, ratesError, canManage, regionNames }) {
  const [editing, setEditing] = useState(false)
  const byRegion = new Map()
  for (const { estimate } of items) {
    for (const r of estimate.regions) {
      const key = (r.region || '').toLowerCase()
      const row = byRegion.get(key) || { region: r.region, trips: 0, driver: 0, helper: 0, known: r.driver !== null }
      byRegion.set(key, { ...row, trips: row.trips + 1, driver: row.driver + (r.driver || 0), helper: row.helper + (r.helper || 0) })
    }
  }
  const allowance = items.reduce((sum, i) => sum + i.estimate.allowance, 0)
  const fuel = items.reduce((sum, i) => sum + (i.estimate.fuelCost || 0), 0)
  const incomplete = items.some((i) => !i.estimate.complete)

  return (
    <section aria-labelledby="cost-heading" className="card space-y-2 p-3 text-[13px]">
      <PanelHeader id="cost-heading" icon="wallet" tone="violet" title={tr('Analitik keuangan', 'Cost analytics')} aside={
        canManage && !editing && <button type="button" onClick={() => setEditing(true)} disabled={Boolean(ratesError)} className="btn btn-secondary btn-sm"><Icon name="pencil" className="size-3.5" />{tr('Atur tarif', 'Edit rates')}</button>}>
        {tr('Uang tambahan kru dan biaya BBM.', 'Crew allowance and fuel cost.')}
      </PanelHeader>
      {ratesError && <Alert tone="error">{tr('Tarif tidak dapat dimuat', 'The rates could not be loaded')}: {ratesError.message}</Alert>}
      {editing && <RatesForm rates={rates} regionNames={regionNames} onClose={() => setEditing(false)} />}

      {items.length === 0 ? <p className="rounded-xl border border-dashed border-slate-300 px-4 py-4 text-center text-slate-500">{tr('Muat permintaan ke armada untuk melihat biayanya.', 'Load a request onto a vehicle to see its cost.')}</p> : (
        <>
          <dl className="grid grid-cols-3 gap-2">
            {[['Total', allowance + fuel, 'bg-navy-900', 'text-slate-300', 'text-white'], [tr('Sopir & kernet', 'Driver & helpers'), allowance, 'bg-violet-50', 'text-violet-800', 'text-violet-950'], [tr('BBM', 'Fuel'), fuel, 'bg-amber-50', 'text-amber-800', 'text-amber-950']].map(([k, v, bg, muted, strong]) => (
              <div key={k} className={`rounded-md px-2.5 py-1.5 ${bg}`}><dt className={`text-xs ${muted}`}>{k}</dt><dd className={`text-[15px] font-semibold tabular-nums ${strong}`}>{rupiah(incomplete && v === 0 ? null : v)}</dd></div>
            ))}
          </dl>
          {allowance + fuel > 0 && (
            <div aria-hidden="true" className="flex h-2 gap-0.5 overflow-hidden rounded-full">
              <span className="bg-violet-500 transition-[width] duration-500 motion-reduce:transition-none" style={{ width: `${(allowance / (allowance + fuel)) * 100}%` }} />
              <span className="flex-1 bg-amber-400" />
            </div>
          )}
          {incomplete && <Alert tone="warning">{tr('Total belum lengkap: baris bertanda “—” belum punya tarif, wilayah, konsumsi BBM, atau koordinat.', 'The total is incomplete: rows marked “—” lack a rate, region, fuel consumption or coordinates.')}</Alert>}
          <div className="grid items-start gap-x-6 gap-y-2 xl:grid-cols-[2fr_3fr]">
          <div className="overflow-x-auto">
            <table className="w-full text-left">
              <caption className="text-left text-xs font-semibold text-slate-700">{tr('Uang tambahan per wilayah', 'Allowance per region')}</caption>
              <thead className="text-xs text-slate-500"><tr><th scope="col" className="py-1">{tr('Wilayah', 'Region')}</th><th scope="col" className="text-right">{tr('Perjalanan', 'Trips')}</th><th scope="col" className="text-right">{tr('Sopir', 'Driver')}</th><th scope="col" className="text-right">{tr('Kernet', 'Helpers')}</th></tr></thead>
              <tbody>{[...byRegion.values()].map((r) => (
                <tr key={r.region || ''} className="border-t border-slate-100"><td className="py-1">{r.region || tr('Wilayah belum diisi', 'Region not filled in')}</td><td className="text-right tabular-nums">{r.trips}</td><td className="text-right tabular-nums">{rupiah(r.known ? r.driver : null)}</td><td className="text-right tabular-nums">{rupiah(r.known ? r.helper : null)}</td></tr>
              ))}</tbody>
            </table>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left">
              <caption className="text-left text-xs font-semibold text-slate-700">{tr('BBM per perjalanan', 'Fuel per trip')}</caption>
              <thead className="text-xs text-slate-500"><tr><th scope="col" className="py-1">{tr('Perjalanan', 'Trip')}</th><th scope="col" className="text-right">km</th><th scope="col" className="text-right">{tr('Liter', 'Litres')}</th><th scope="col" className="text-right">{tr('Harga/liter', 'Price/litre')}</th><th scope="col" className="text-right">{tr('Biaya', 'Cost')}</th></tr></thead>
              <tbody>{items.map(({ trip, label, estimate: e }) => (
                <tr key={trip.key} className="border-t border-slate-100"><td className="py-1">{label}</td><td className="text-right tabular-nums">{e.km === null ? '—' : formatQty(Math.round(e.km * 10) / 10)}</td><td className="text-right tabular-nums">{e.liters === null ? '—' : formatQty(Math.round(e.liters * 10) / 10)}</td><td className="text-right tabular-nums">{rupiah(e.fuel ? e.fuel.price : null)}</td><td className="text-right tabular-nums">{rupiah(e.fuelCost)}</td></tr>
              ))}</tbody>
            </table>
          </div>
          </div>
          <p className="text-xs text-slate-500">{tr('Perkiraan. Uang tambahan dihitung sekali per wilayah tujuan dalam satu perjalanan: satu sopir dan setiap kernet yang dipilih.', 'Estimate. The allowance counts once per destination region in a trip: one driver and every helper chosen.')}</p>
        </>
      )}
    </section>
  )
}

function RatesForm({ rates, regionNames, onClose }) {
  const qc = useQueryClient()
  const [regions, setRegions] = useState(() => {
    const known = new Set(rates.regions.map((r) => r.region.trim().toLowerCase()))
    const extra = regionNames.filter((n) => !known.has(n.trim().toLowerCase())).map((region) => ({ region, driver: '', helper: '' }))
    const all = [...rates.regions, ...extra]
    return all.length ? all : [{ region: '', driver: '', helper: '' }]
  })
  const [fuels, setFuels] = useState(() => (rates.fuels.length ? rates.fuels : [{ type: 'Solar', price: '' }, { type: 'Bensin', price: '' }]))
  const save = useMutation({
    // Rows without any amount are left out: an empty rate means "not set", never zero.
    mutationFn: () => saveCostRates({
      regions: regions.filter((r) => r.region.trim() && (r.driver !== '' || r.helper !== '')).map((r) => ({ region: r.region.trim(), driver: Number(r.driver || 0), helper: Number(r.helper || 0) })),
      fuels: fuels.filter((f) => f.type.trim() && f.price !== '').map((f) => ({ type: f.type.trim(), price: Number(f.price) })),
    }),
    onSuccess: (res) => { qc.setQueryData(['cost-rates'], res); onClose() },
  })
  const edit = (set, i, key) => (e) => set((list) => list.map((x, j) => (j === i ? { ...x, [key]: e.target.value } : x)))
  const cell = (label, value, onChange, props = {}) => <input aria-label={label} value={value} onChange={onChange} className="input" {...props} />
  const money = { type: 'number', min: 0, max: 100000000, step: 1 }
  const remove = (set, i, label) => <button type="button" onClick={() => set((list) => list.filter((_, j) => j !== i))} aria-label={label} className="btn btn-ghost btn-sm"><Icon name="trash" className="size-4" /></button>

  return (
    <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label={tr('Tarif biaya', 'Cost rates')} className="space-y-3 rounded-lg border border-blue-200 bg-blue-50/40 p-4">
      <fieldset className="space-y-2">
        <legend className="field-label">{tr('Uang tambahan per wilayah (Rp per orang, per perjalanan)', 'Allowance per region (Rp per person, per trip)')}</legend>
        {regions.map((r, i) => (
          <div key={i} className="grid grid-cols-[1fr_1fr_1fr_auto] gap-2">
            {cell(tr(`Wilayah ${i + 1}`, `Region ${i + 1}`), r.region, edit(setRegions, i, 'region'), { maxLength: 80, placeholder: tr('Wilayah', 'Region') })}
            {cell(tr(`Sopir wilayah ${i + 1}`, `Driver, region ${i + 1}`), r.driver, edit(setRegions, i, 'driver'), { ...money, placeholder: tr('Sopir', 'Driver') })}
            {cell(tr(`Kernet wilayah ${i + 1}`, `Helper, region ${i + 1}`), r.helper, edit(setRegions, i, 'helper'), { ...money, placeholder: tr('Kernet', 'Helper') })}
            {remove(setRegions, i, tr(`Hapus wilayah ${i + 1}`, `Remove region ${i + 1}`))}
          </div>
        ))}
        <button type="button" onClick={() => setRegions((l) => [...l, { region: '', driver: '', helper: '' }])} className="btn btn-ghost btn-sm"><Icon name="plus" className="size-3.5" />{tr('Tambah wilayah', 'Add region')}</button>
      </fieldset>
      <fieldset className="space-y-2">
        <legend className="field-label">{tr('Harga BBM (Rp per liter)', 'Fuel price (Rp per litre)')}</legend>
        {fuels.map((f, i) => (
          <div key={i} className="grid grid-cols-[1fr_1fr_auto] gap-2">
            {cell(tr(`Jenis BBM ${i + 1}`, `Fuel type ${i + 1}`), f.type, edit(setFuels, i, 'type'), { maxLength: 20 })}
            {cell(tr(`Harga BBM ${i + 1}`, `Fuel price ${i + 1}`), f.price, edit(setFuels, i, 'price'), money)}
            {remove(setFuels, i, tr(`Hapus BBM ${i + 1}`, `Remove fuel ${i + 1}`))}
          </div>
        ))}
        <button type="button" onClick={() => setFuels((l) => [...l, { type: '', price: '' }])} className="btn btn-ghost btn-sm"><Icon name="plus" className="size-3.5" />{tr('Tambah jenis BBM', 'Add fuel type')}</button>
      </fieldset>
      {save.error && <Alert tone="error">{save.error.message}</Alert>}
      <div className="flex justify-end gap-2">
        <button type="button" onClick={onClose} className="btn btn-secondary btn-sm">{tr('Batal', 'Cancel')}</button>
        <button type="submit" disabled={save.isPending} className="btn btn-primary btn-sm">{save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Simpan tarif', 'Save rates')}</button>
      </div>
    </form>
  )
}
