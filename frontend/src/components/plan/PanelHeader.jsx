import Icon from '../Icon'

const TONES = {
  blue: 'bg-blue-50 text-blue-600',
  emerald: 'bg-emerald-50 text-emerald-600',
  amber: 'bg-amber-50 text-amber-600',
  violet: 'bg-violet-50 text-violet-600',
}

/** Heading of a planning canvas panel: tinted icon, title, one line of help and an optional count or action. */
export default function PanelHeader({ id, icon, tone = 'blue', title, children, aside }) {
  return (
    <div className="flex items-start gap-3">
      <span className={`flex size-10 shrink-0 items-center justify-center rounded-xl ${TONES[tone]}`} aria-hidden="true"><Icon name={icon} className="size-5" /></span>
      <div className="min-w-0 flex-1">
        <h2 id={id} className="text-base font-semibold text-slate-900">{title}</h2>
        <p className="text-sm text-slate-500">{children}</p>
      </div>
      {aside}
    </div>
  )
}
