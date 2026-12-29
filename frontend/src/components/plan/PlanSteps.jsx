import { tr } from '../../i18n'
import Icon from '../Icon'

/** The two screens of the builder: load the vehicles, then complete and submit the trips. */
export default function PlanSteps({ step, onStep, trips, errors }) {
  const steps = [
    { key: 'canvas', title: tr('Muat armada', 'Load vehicles') },
    { key: 'trips', title: tr('Detail perjalanan', 'Trip details'), count: trips },
  ]
  return (
    <nav aria-label={tr('Langkah rencana', 'Plan steps')}>
      <ol className="flex items-center rounded-lg border border-line bg-white p-0.5">
        {steps.map((s, i) => {
          const current = s.key === step
          return (
            <li key={s.key} className="flex items-center">
              {i > 0 && <Icon name="chevronRight" className="mx-0.5 size-3.5 text-slate-300" />}
              <button type="button" onClick={() => onStep(s.key)} aria-current={current ? 'step' : undefined}
                className={`flex items-center gap-2 rounded-md px-2.5 py-1 text-[13px] font-medium whitespace-nowrap transition-colors ${current ? 'bg-navy-900 text-white' : 'text-slate-600 hover:bg-slate-100'}`}>
                <span aria-hidden="true" className={`flex size-5 items-center justify-center rounded-full text-[11px] font-semibold ${current ? 'bg-white/20' : 'bg-slate-100 text-slate-600'}`}>{i + 1}</span>
                {s.title}
                {s.key === 'trips' && errors > 0
                  ? <span className="rounded-full bg-red-600 px-1.5 text-[11px] font-semibold text-white">{errors} {tr('kesalahan', 'error(s)')}</span>
                  : s.count > 0 && <span className={`rounded-full px-1.5 text-[11px] font-semibold ${current ? 'bg-white/20' : 'bg-blue-50 text-blue-700'}`}>{tr(`${s.count} perjalanan`, `${s.count} trip(s)`)}</span>}
              </button>
            </li>
          )
        })}
      </ol>
    </nav>
  )
}
