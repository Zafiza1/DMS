import { Link } from 'react-router-dom'
import Icon from '../../components/Icon'

const TONES = {
  slate: 'bg-slate-100 text-slate-700',
  blue: 'bg-blue-50 text-blue-700',
  indigo: 'bg-indigo-50 text-indigo-700',
  cyan: 'bg-cyan-50 text-cyan-800',
  amber: 'bg-amber-50 text-amber-800',
  emerald: 'bg-emerald-50 text-emerald-700',
  red: 'bg-red-50 text-red-700',
}

export function Badge({ tone = 'slate', children }) {
  return <span className={`badge ${TONES[tone] || TONES.slate}`}>{children}</span>
}

/** Sticky top bar of the field screens; `back` is a path. */
export function TopBar({ title, subtitle, back, right }) {
  return (
    <header className="sticky top-0 z-10 -mx-4 mb-4 flex min-h-14 items-center gap-2 border-b border-line bg-white/95 px-2 py-2 backdrop-blur">
      {back ? (
        <Link to={back} aria-label="Kembali" className="flex size-12 shrink-0 items-center justify-center rounded-full text-slate-700 hover:bg-canvas">
          <Icon name="arrowLeft" className="size-5" />
        </Link>
      ) : <span className="w-2" />}
      <div className="min-w-0 flex-1">
        <h1 className="truncate text-lg font-semibold text-slate-900">{title}</h1>
        {subtitle && <p className="truncate text-xs text-slate-500">{subtitle}</p>}
      </div>
      {right}
    </header>
  )
}

/** Full-width action with a 48 px+ touch target. */
export function BigButton({ tone = 'primary', className = '', children, ...props }) {
  return <button type="button" className={`btn btn-${tone} min-h-12 w-full text-base ${className}`} {...props}>{children}</button>
}

export function Section({ title, children, className = '' }) {
  return (
    <section className={`card p-4 ${className}`}>
      {title && <h2 className="mb-3 text-sm font-semibold tracking-wide text-slate-500 uppercase">{title}</h2>}
      {children}
    </section>
  )
}
