import { tr } from '../../i18n'
import Icon from '../Icon'

/** The two screens of the builder: load the vehicles, then complete and submit the trips. */
export default function PlanSteps({ step, onStep, trips, errors }) {
  const steps = [
    { key: 'canvas', title: tr('Muat armada', 'Load vehicles'), hint: tr('Request, armada, dan analitik', 'Requests, fleet and analytics') },
    { key: 'trips', title: tr('Detail trip', 'Trip details'), hint: errors > 0 ? tr(`${errors} error perlu diperbaiki`, `${errors} error(s) to fix`) : tr(`${trips} trip terisi · sopir, jam, loading`, `${trips} loaded trip(s) · driver, times, loading`) },
  ]
  return (
    <nav aria-label={tr('Langkah rencana', 'Plan steps')} className="mb-6">
      <ol className="grid gap-3 sm:grid-cols-2">
        {steps.map((s, i) => {
          const current = s.key === step
          return (
            <li key={s.key}>
              <button type="button" onClick={() => onStep(s.key)} aria-current={current ? 'step' : undefined}
                className={`flex w-full items-center gap-3 rounded-xl border px-4 py-3 text-left transition-colors ${current ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500' : 'border-line bg-white hover:border-slate-300 hover:bg-slate-50'}`}>
                <span aria-hidden="true" className={`flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold ${current ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'}`}>{i + 1}</span>
                <span className="min-w-0 flex-1">
                  <span className={`block text-sm font-semibold ${current ? 'text-blue-900' : 'text-slate-900'}`}>{s.title}</span>
                  <span className={`block truncate text-xs ${s.key === 'trips' && errors > 0 ? 'font-medium text-red-700' : 'text-slate-600'}`}>{s.hint}</span>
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
