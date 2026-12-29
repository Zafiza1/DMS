import { useEffect } from 'react'
import { Link } from 'react-router-dom'
import { tr } from '../i18n'
import { changeStatus, planStatus, priority as priorityInfo, requestStatus, tripStatus, vehicleStatus } from '../labels'
import Icon from './Icon'

/** Building blocks shared by every screen, so pages look and behave the same way. */

const TONES = {
  slate: 'bg-slate-100 text-slate-700 ring-slate-500/15',
  gray: 'bg-gray-50 text-gray-500 ring-gray-500/15',
  blue: 'bg-blue-50 text-blue-700 ring-blue-600/20',
  indigo: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
  violet: 'bg-violet-50 text-violet-700 ring-violet-600/20',
  cyan: 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
  emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  amber: 'bg-amber-50 text-amber-800 ring-amber-600/25',
  orange: 'bg-orange-50 text-orange-700 ring-orange-600/20',
  red: 'bg-red-50 text-red-700 ring-red-600/20',
  solidRed: 'bg-red-600 text-white ring-red-700',
}

const DOTS = {
  slate: 'bg-slate-400', gray: 'bg-gray-300', blue: 'bg-blue-500', indigo: 'bg-indigo-500', violet: 'bg-violet-500', cyan: 'bg-cyan-500',
  emerald: 'bg-emerald-500', amber: 'bg-amber-500', orange: 'bg-orange-500', red: 'bg-red-500', solidRed: 'bg-white',
}

export function Badge({ tone = 'slate', dot = false, title, className = '', children }) {
  return (
    <span title={title} className={`badge ring-1 ring-inset ${TONES[tone] || TONES.slate} ${className}`}>
      {dot && <span className={`size-1.5 rounded-full ${DOTS[tone] || DOTS.slate}`} aria-hidden="true" />}
      {children}
    </span>
  )
}

const KINDS = { request: requestStatus, plan: planStatus, change: changeStatus, vehicle: vehicleStatus, trip: tripStatus }

/** Status in plain words; the explanation shows on hover. */
export function StatusBadge({ status, kind = 'request' }) {
  const info = (KINDS[kind] || requestStatus)(status)
  return <Badge tone={info.tone} dot title={info.hint || undefined}>{info.label}</Badge>
}

export function PriorityBadge({ priority, emergency = false, emergencyReason }) {
  const info = priorityInfo(priority)
  return (
    <span className="inline-flex flex-wrap items-center gap-1">
      <Badge tone={info.tone}>{info.label}</Badge>
      {emergency && <Badge tone="solidRed" title={emergencyReason || tr('Permintaan darurat', 'Emergency request')}><Icon name="zap" className="size-3" />{tr('Darurat', 'Emergency')}</Badge>}
    </span>
  )
}

/** Page title with a short explanation of what the page is for, optional back link and actions. */
export function PageHeader({ title, description, back, actions, meta, children }) {
  useEffect(() => {
    if (typeof title === 'string') document.title = `${title} · DMS`
  }, [title])
  return (
    <div className="mb-3">
      <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
        <div className="flex min-w-0 flex-1 basis-72 items-start gap-2.5">
          {back && (
            <Link to={back.to} aria-label={back.label} title={back.label} className="btn btn-secondary mt-px size-8 shrink-0 p-0 text-slate-500">
              <Icon name="arrowLeft" className="size-4" />
            </Link>
          )}
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <h1 className="text-xl font-semibold tracking-tight text-slate-900">{title}</h1>
            {meta}
          </div>
          {description && <p className="text-[13px] text-slate-500">{description}</p>}
        </div>
        </div>
        {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
      </div>
      {children}
    </div>
  )
}

/** White panel with an optional header (title, description, actions). */
export function Card({ title, description, actions, footer, className = '', bodyClassName = 'p-4', id, children, ...rest }) {
  const headingId = id ? `${id}-title` : undefined
  return (
    <section aria-labelledby={title ? headingId : undefined} className={`card ${className}`} {...rest}>
      {(title || actions) && (
        <header className="flex flex-wrap items-start justify-between gap-3 border-b border-line px-4 py-2.5">
          <div>
            {title && <h2 id={headingId} className="text-sm font-semibold text-slate-900">{title}</h2>}
            {description && <p className="text-xs text-slate-500">{description}</p>}
          </div>
          {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </header>
      )}
      <div className={bodyClassName}>{children}</div>
      {footer && <footer className="border-t border-slate-100 bg-slate-50/60 px-4 py-2.5">{footer}</footer>}
    </section>
  )
}

const ALERTS = {
  info: { box: 'border-blue-200 bg-blue-50 text-blue-900', icon: 'info', iconClass: 'text-blue-500' },
  success: { box: 'border-emerald-200 bg-emerald-50 text-emerald-900', icon: 'checkCircle', iconClass: 'text-emerald-500' },
  warning: { box: 'border-amber-200 bg-amber-50 text-amber-900', icon: 'alert', iconClass: 'text-amber-500' },
  error: { box: 'border-red-200 bg-red-50 text-red-900', icon: 'xCircle', iconClass: 'text-red-500' },
}

export function Alert({ tone = 'info', title, className = '', role, children }) {
  const style = ALERTS[tone] || ALERTS.info
  return (
    <div role={role ?? (tone === 'error' ? 'alert' : undefined)} className={`flex gap-3 rounded-lg border px-3 py-2 text-[13px] ${style.box} ${className}`}>
      <Icon name={style.icon} className={`mt-0.5 size-4 ${style.iconClass}`} />
      <div className="min-w-0 flex-1 space-y-1">
        {title && <p className="font-semibold">{title}</p>}
        {children && <div className="[&_a]:font-medium [&_a]:underline">{children}</div>}
      </div>
    </div>
  )
}

export function EmptyState({ icon = 'inbox', title, children, action }) {
  return (
    <div className="flex flex-col items-center px-4 py-8 text-center">
      <span className="mb-3 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <Icon name={icon} className="size-6" />
      </span>
      <p className="font-medium text-slate-800">{title}</p>
      {children && <p className="mt-1 max-w-md text-sm text-slate-500">{children}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  )
}

export function Loading({ label }) {
  return (
    <div role="status" className="flex items-center gap-2 py-10 text-sm text-slate-500">
      <span className="size-4 animate-spin rounded-full border-2 border-slate-300 border-t-blue-600" aria-hidden="true" />
      {label ?? tr('Memuat…', 'Loading…')}
    </div>
  )
}

/** Previous / next for cursor pages, with an optional summary on the left. */
export function Pagination({ meta, onGo, summary }) {
  if (!meta?.prev_cursor && !meta?.next_cursor && !summary) return null
  return (
    <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm">
      <span className="text-slate-500">{summary}</span>
      {(meta?.prev_cursor || meta?.next_cursor) && (
        <div className="flex gap-2">
          <button type="button" onClick={() => onGo(meta?.prev_cursor)} disabled={!meta?.prev_cursor} className="btn btn-secondary btn-sm">
            <Icon name="chevronLeft" className="size-3.5" />{tr('Sebelumnya', 'Previous')}
          </button>
          <button type="button" onClick={() => onGo(meta?.next_cursor)} disabled={!meta?.next_cursor} className="btn btn-secondary btn-sm">
            {tr('Berikutnya', 'Next')}<Icon name="chevronRight" className="size-3.5" />
          </button>
        </div>
      )}
    </div>
  )
}

/**
 * Where something stands in its process: done steps, the current step and what is still ahead.
 * `stopped` marks a process that ended early (rejected, cancelled) at the current step.
 */
export function Steps({ steps, current, stopped = null, complete = false, label }) {
  const index = complete ? steps.length : Math.max(0, steps.findIndex((s) => s.key === current))
  return (
    <ol aria-label={label ?? tr('Progres', 'Progress')} className="flex flex-wrap items-start gap-y-3">
      {steps.map((step, i) => {
        const done = i < index
        const here = i === index
        const failed = here && stopped
        return (
          <li key={step.key} aria-current={here ? 'step' : undefined} className="flex min-w-24 flex-1 items-start">
            <div className="flex flex-1 flex-col items-center text-center">
              <div className="flex w-full items-center">
                <span className={`h-0.5 flex-1 ${i === 0 ? 'invisible' : done || here ? 'bg-blue-500' : 'bg-slate-200'}`} />
                <span className={`flex size-7 items-center justify-center rounded-full border-2 text-xs font-semibold ${
                  failed ? 'border-red-600 bg-red-600 text-white' : done ? 'border-blue-600 bg-blue-600 text-white' : here ? 'border-blue-600 bg-white text-blue-700' : 'border-slate-200 bg-white text-slate-500'}`}>
                  {failed ? <Icon name="x" className="size-3.5" /> : done ? <Icon name="check" className="size-3.5" /> : i + 1}
                </span>
                <span className={`h-0.5 flex-1 ${i === steps.length - 1 ? 'invisible' : done ? 'bg-blue-500' : 'bg-slate-200'}`} />
              </div>
              <span className={`mt-1.5 px-1 text-xs ${here ? (failed ? 'font-semibold text-red-700' : 'font-semibold text-slate-900') : done ? 'text-slate-600' : 'text-slate-500'}`}>
                {failed ? stopped : step.label}
                <span className="sr-only">{failed ? tr(' (berhenti di sini)', ' (stopped here)') : done ? tr(' (selesai)', ' (done)') : here ? tr(' (tahap saat ini)', ' (current step)') : stopped ? tr(' (tidak dilanjutkan)', ' (not reached)') : tr(' (belum)', ' (not yet)')}</span>
              </span>
            </div>
          </li>
        )
      })}
    </ol>
  )
}

/** Label / value pairs in a responsive grid. */
export function Details({ items, columns = 'sm:grid-cols-2' }) {
  return (
    <dl className={`grid gap-x-6 gap-y-4 text-sm ${columns}`}>
      {items.filter(Boolean).map(([label, value, wide]) => (
        <div key={label} className={wide ? 'sm:col-span-full' : ''}>
          <dt className="text-xs font-medium tracking-wide text-slate-500 uppercase">{label}</dt>
          <dd className="mt-1 whitespace-pre-line text-slate-800">{value ?? '—'}</dd>
        </div>
      ))}
    </dl>
  )
}

/** Segmented choice (filters such as status), keyboard friendly via native buttons. */
export function Segmented({ options, value, onChange, label }) {
  return (
    <div role="group" aria-label={label} className="inline-flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1">
      {options.map(([v, text, count]) => (
        <button key={v} type="button" aria-pressed={value === v} onClick={() => onChange(v)}
          className={`rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${value === v ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}`}>
          {text}{count != null && <span className="ml-1.5 text-xs text-slate-500">{count}</span>}
        </button>
      ))}
    </div>
  )
}

const TRACK_STATE = {
  done: { text: ['Selesai', 'Done'], dot: 'border-emerald-600 bg-emerald-600 text-white', label: 'text-emerald-700' },
  current: { text: ['Tahap saat ini', 'Current stage'], dot: 'border-blue-600 bg-white text-blue-700 ring-4 ring-blue-100', label: 'text-blue-700' },
  stopped: { text: ['Berhenti di sini', 'Stopped here'], dot: 'border-red-600 bg-red-600 text-white', label: 'text-red-700' },
  upcoming: { text: ['Berikutnya', 'Upcoming'], dot: 'border-line bg-white text-slate-500', label: 'text-slate-500' },
  // After a process stopped early, the later steps will never happen.
  skipped: { text: ['Tidak dilanjutkan', 'Not reached'], dot: 'border-line bg-slate-50 text-slate-300', label: 'text-slate-500' },
}

/**
 * Vertical process tracker: each step with who/what it covers, its state (done, current, upcoming,
 * or stopped for a process that ended early) and, when known, when it happened.
 */
export function ProgressTracker({ steps, current, stopped = null, complete = false, label }) {
  const index = complete ? steps.length : Math.max(0, steps.findIndex((s) => s.key === current))
  return (
    <ol aria-label={label ?? tr('Progres', 'Progress')} className="relative">
      {steps.map((step, i) => {
        const state = i < index ? 'done' : i === index ? (stopped ? 'stopped' : 'current') : stopped ? 'skipped' : 'upcoming'
        const look = TRACK_STATE[state]
        return (
          <li key={step.key} aria-current={state === 'current' || state === 'stopped' ? 'step' : undefined} className="relative flex gap-3 pb-4 last:pb-0">
            {i < steps.length - 1 && <span aria-hidden="true" className={`absolute top-7 bottom-0 left-3.5 w-0.5 -translate-x-1/2 ${i < index ? 'bg-emerald-500' : 'bg-line'}`} />}
            <span className={`relative z-10 flex size-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-semibold ${look.dot}`}>
              {state === 'done' ? <Icon name="check" className="size-3.5" /> : state === 'stopped' ? <Icon name="x" className="size-3.5" /> : i + 1}
            </span>
            <div className="min-w-0 flex-1 pt-0.5">
              <div className="flex flex-wrap items-baseline justify-between gap-x-2">
                <p className={`text-sm font-semibold ${state === 'skipped' ? 'text-slate-500 line-through' : state === 'upcoming' ? 'text-slate-500' : 'text-slate-900'}`}>{step.label}</p>
                <p className={`text-xs font-medium ${look.label}`}>{state === 'stopped' ? stopped : tr(...look.text)}</p>
              </div>
              {step.description && <p className="mt-0.5 text-xs text-slate-500">{step.description}</p>}
              {step.at && state !== 'upcoming' && state !== 'skipped' && <p className="mt-0.5 text-xs text-slate-500">{step.at}</p>}
            </div>
          </li>
        )
      })}
    </ol>
  )
}
