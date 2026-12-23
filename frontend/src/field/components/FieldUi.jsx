import { Link, NavLink } from 'react-router-dom'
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

/** Sticky dark top bar of the field screens, readable in daylight; `back` is a path. */
export function TopBar({ title, subtitle, back, right }) {
  return (
    <header className="sticky top-0 z-10 -mx-4 mb-4 flex min-h-16 items-center gap-1 bg-navy-900 px-2 py-2 text-white">
      {back ? (
        <Link to={back} aria-label="Kembali" className="flex size-12 shrink-0 items-center justify-center rounded-full hover:bg-white/10">
          <Icon name="arrowLeft" className="size-6" />
        </Link>
      ) : <span className="w-2" />}
      <div className="min-w-0 flex-1">
        <h1 className="truncate text-lg font-semibold">{title}</h1>
        {subtitle && <p className="truncate text-sm text-slate-300">{subtitle}</p>}
      </div>
      {right}
    </header>
  )
}

/** The two main places of the app, within reach of the thumb. */
export function BottomNav({ unsent = 0 }) {
  const item = ({ isActive }) => `relative flex min-h-16 flex-1 flex-col items-center justify-center gap-1 text-xs font-semibold ${isActive ? 'text-blue-700' : 'text-slate-500'}`
  return (
    <nav aria-label="Menu utama" className="fixed inset-x-0 bottom-0 z-10 border-t border-line bg-white pb-[env(safe-area-inset-bottom)]">
      <div className="mx-auto flex max-w-xl">
        <NavLink to="/trips" className={item}><Icon name="truck" className="size-6" />Perjalanan</NavLink>
        <NavLink to="/queue" className={item}>
          <span className="relative"><Icon name="inbox" className="size-6" />
            {unsent > 0 && <span className="absolute -top-1.5 -right-3 min-w-5 rounded-full bg-amber-500 px-1 text-center text-[11px] leading-5 font-bold text-navy-950">{unsent}</span>}
          </span>
          Antrean data
        </NavLink>
      </div>
    </nav>
  )
}

/** Full-width action with a large touch target. */
export function BigButton({ tone = 'primary', className = '', children, ...props }) {
  return <button type="button" className={`btn btn-${tone} min-h-14 w-full rounded-xl text-base font-semibold ${className}`} {...props}>{children}</button>
}

/** Call the contact and start navigation: the two things a driver needs most at a stop. */
export function StopLinks({ stop }) {
  if (!stop.mapUrl && !stop.contactPhone) return null
  const link = 'btn btn-secondary min-h-12 min-w-0 rounded-xl px-2 text-sm font-semibold'
  return (
    <div className={`mt-3 grid gap-2 ${stop.mapUrl && stop.contactPhone ? 'grid-cols-2' : ''}`}>
      {stop.mapUrl && <a href={stop.mapUrl} target="_blank" rel="noopener noreferrer" className={link}><Icon name="navigation" className="size-5 text-blue-600" />Buka peta</a>}
      {stop.contactPhone && <a href={`tel:${stop.contactPhone}`} className={link}><Icon name="phone" className="size-5 text-emerald-600" /><span className="truncate">{stop.contactName ? `Telepon ${stop.contactName}` : 'Telepon'}</span></a>}
    </div>
  )
}

export function Section({ title, icon, children, className = '' }) {
  return (
    <section className={`card rounded-2xl p-4 ${className}`}>
      {title && <h2 className="mb-3 flex items-center gap-2 text-base font-semibold text-slate-900">{icon && <Icon name={icon} className="size-5 text-blue-600" />}{title}</h2>}
      {children}
    </section>
  )
}
