import Icon from '../Icon'

const TONES = { blue: 'text-blue-600', emerald: 'text-emerald-600', amber: 'text-amber-600', violet: 'text-violet-600' }

/** One-line heading of a planning panel: icon, title, an optional short help text and an optional count or action. */
export default function PanelHeader({ id, icon, tone = 'blue', title, children, aside }) {
  return (
    <div className="flex min-h-7 flex-wrap items-center gap-x-2 gap-y-1">
      <Icon name={icon} className={`size-[18px] shrink-0 ${TONES[tone]}`} />
      <h2 id={id} className="text-sm font-semibold text-slate-900">{title}</h2>
      {children && <p className="min-w-0 flex-1 truncate text-xs text-slate-500">{children}</p>}
      {aside && <div className="ml-auto flex items-center gap-2">{aside}</div>}
    </div>
  )
}
