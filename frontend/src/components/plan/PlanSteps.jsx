import { tr } from '../../i18n'
import Icon from '../Icon'

/** The two screens of the builder: load the vehicles, then complete and submit the trips. */
export default function PlanSteps({ step, onStep, trips, errors }) {
  const steps = [
    { key: 'canvas', icon: 'truck', title: tr('Muat armada', 'Load vehicles'), hint: tr('Pilih request dan kendaraan', 'Choose requests and vehicles') },
    { key: 'trips', icon: 'clipboardCheck', title: tr('Detail trip', 'Trip details'), hint: errors > 0 ? tr(`${errors} error perlu diperbaiki`, `${errors} error(s) to fix`) : tr(`${trips} trip · sopir, gudang, jam, ajukan`, `${trips} trip(s) · driver, warehouse, times, submit`) },
  ]
  return (
    <nav aria-label={tr('Langkah rencana', 'Plan steps')} className="mb-5">
      <ol className="grid gap-1 rounded-2xl border border-line bg-white p-1 sm:grid-cols-2">
        {steps.map((s, i) => {
          const current = s.key === step
          return (
            <li key={s.key}>
              <button type="button" onClick={() => onStep(s.key)} aria-current={current ? 'step' : undefined}
                className={`flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-left transition-colors ${current ? 'bg-navy-900 text-white' : 'text-slate-700 hover:bg-slate-100'}`}>
                <Icon name={s.icon} className={`size-5 ${current ? 'text-blue-300' : 'text-slate-400'}`} />
                <span className="min-w-0 flex-1">
                  <span className="block text-sm font-semibold">{i + 1}. {s.title}</span>
                  <span className={`block truncate text-xs ${s.key === 'trips' && errors > 0 ? (current ? 'font-medium text-red-200' : 'font-medium text-red-700') : current ? 'text-slate-300' : 'text-slate-500'}`}>{s.hint}</span>
                </span>
                {!current && <Icon name="chevronRight" className="size-4 text-slate-400" />}
              </button>
            </li>
          )
        })}
      </ol>
    </nav>
  )
}
