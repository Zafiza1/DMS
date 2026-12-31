import { tr } from '../../i18n'
import { useEffect, useId, useRef } from 'react'
import Icon from '../Icon'
import { bannerRole, errorId } from './helpers'

/**
 * Shared feedback pieces: inline field errors, banners, API error display and loading / empty / error states.
 * The UI shows the Indonesian `error.message` of the T-058 envelope and branches on `error.code`; it never
 * invents or shows English server text.
 */

const BANNER = {
  info: { box: 'border-blue-200 bg-blue-50 text-blue-900', icon: 'info', iconClass: 'text-blue-500' },
  success: { box: 'border-emerald-200 bg-emerald-50 text-emerald-900', icon: 'checkCircle', iconClass: 'text-emerald-500' },
  warning: { box: 'border-amber-200 bg-amber-50 text-amber-900', icon: 'alert', iconClass: 'text-amber-500' },
  error: { box: 'border-red-200 bg-red-50 text-red-900', icon: 'xCircle', iconClass: 'text-red-500' },
}

/** Message banner. The live region is always rendered by the caller's tree so screen readers announce changes. */
export function Banner({ tone = 'info', title, onDismiss, className = '', children }) {
  const style = BANNER[tone] || BANNER.info
  return (
    <div role={bannerRole(tone)} aria-live={tone === 'error' ? 'assertive' : 'polite'} data-tone={tone}
      className={`flex gap-3 rounded-lg border px-4 py-3 text-sm ${style.box} ${className}`}>
      <Icon name={style.icon} className={`mt-0.5 size-4 shrink-0 ${style.iconClass}`} />
      <div className="min-w-0 flex-1 space-y-1">
        {title && <p className="font-semibold">{title}</p>}
        {children && <div>{children}</div>}
      </div>
      {onDismiss && (
        <button type="button" onClick={onDismiss} className="btn btn-ghost btn-sm -my-1 -mr-2" aria-label={tr('Tutup pesan', 'Dismiss message')}>
          <Icon name="x" className="size-4" />
        </button>
      )}
    </div>
  )
}

/** Error text under a field. Renders nothing without a message. */
export function InlineError({ id, children }) {
  if (!children) return null
  return <p id={id} className="field-error">{children}</p>
}

/** Label, control and inline error wired together (`aria-invalid`, `aria-describedby`). `children` gets the control props. */
export function Field({ label, hint, error, required = false, id, children }) {
  const auto = useId()
  const fieldId = id || auto
  const hintId = `${fieldId}-hint`
  const describedBy = [error ? errorId(fieldId) : null, hint ? hintId : null].filter(Boolean).join(' ') || undefined
  return (
    <div>
      <label htmlFor={fieldId} className="field-label">
        {label}{required && <span aria-hidden="true" className="text-red-600"> *</span>}
      </label>
      {children({ id: fieldId, 'aria-invalid': error ? true : undefined, 'aria-describedby': describedBy, 'aria-required': required || undefined })}
      {hint && <p id={hintId} className="field-hint">{hint}</p>}
      <InlineError id={errorId(fieldId)}>{error}</InlineError>
    </div>
  )
}

/**
 * Failed request as a banner: the server's Indonesian message plus the correlation id for support.
 * Moves focus to itself on mount when `focus` is set (for form submit errors) so keyboard users land on it.
 */
export function ApiError({ error, title, focus = false, className = '' }) {
  const ref = useRef(null)
  useEffect(() => { if (focus && error) ref.current?.focus() }, [focus, error])
  if (!error) return null
  return (
    <div ref={ref} tabIndex={-1} className={`outline-none ${className}`}>
      <Banner tone="error" title={title}>
        <p>{error.message}</p>
        {error.correlationId && <p className="text-xs opacity-75">{tr('Kode rujukan', 'Reference code')}: {error.correlationId}</p>}
      </Banner>
    </div>
  )
}

export function LoadingState({ label = tr('Memuat…', 'Loading…') }) {
  return (
    <div role="status" className="flex items-center gap-2 py-10 text-sm text-slate-500">
      <span className="size-4 animate-spin rounded-full border-2 border-slate-300 border-t-blue-600" aria-hidden="true" />
      {label}
    </div>
  )
}

export function EmptyView({ icon = 'inbox', title, children, action }) {
  return (
    <div className="flex flex-col items-center px-4 py-12 text-center">
      <span className="mb-3 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <Icon name={icon} className="size-6" />
      </span>
      <p className="font-medium text-slate-800">{title}</p>
      {children && <p className="mt-1 max-w-md text-sm text-slate-500">{children}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  )
}

/** A screen that could not load: the server message and a retry button. */
export function ErrorState({ error, onRetry, title = tr('Data tidak dapat dimuat', 'The data could not be loaded') }) {
  return (
    <div role="alert" className="flex flex-col items-center px-4 py-12 text-center">
      <span className="mb-3 flex size-12 items-center justify-center rounded-full bg-red-50 text-red-500">
        <Icon name="xCircle" className="size-6" />
      </span>
      <p className="font-medium text-slate-800">{title}</p>
      {error?.message && <p className="mt-1 max-w-md text-sm text-slate-500">{error.message}</p>}
      {error?.correlationId && <p className="mt-1 text-xs text-slate-500">{tr('Kode rujukan', 'Reference code')}: {error.correlationId}</p>}
      {onRetry && (
        <button type="button" onClick={onRetry} className="btn btn-secondary btn-sm mt-4">
          <Icon name="refresh" className="size-3.5" />{tr('Coba lagi', 'Try again')}
        </button>
      )}
    </div>
  )
}

/** Loading, error and empty handling of a query in one place; renders `children` when there is data. */
export function QueryState({ query, isEmpty, empty, children }) {
  if (query.isLoading) return <LoadingState />
  if (query.error) return <ErrorState error={query.error} onRetry={() => query.refetch()} />
  if (isEmpty) return empty
  return children
}

const FOCUSABLE = 'a[href], button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'

/**
 * Modal dialog: focus moves in, Tab stays inside, Escape closes (unless busy) and focus returns to the opener.
 * `initialFocus` may be a ref to the element that should receive focus first.
 * `dirty` (typed input) makes a backdrop click inert so input is only discarded through Escape or the cancel button.
 */
export function Dialog({ title, onClose, busy = false, dirty = false, initialFocus, footer, wide = false, children }) {
  const titleId = useId()
  const panel = useRef(null)
  useEffect(() => {
    const opener = document.activeElement
    // The first field, not the close button: the user starts typing at once.
    const first = [...(panel.current?.querySelectorAll(FOCUSABLE) || [])].find((el) => !el.hasAttribute('data-dialog-close'))
    ;(initialFocus?.current || first || panel.current)?.focus()
    return () => { if (opener instanceof HTMLElement) opener.focus() }
  }, [initialFocus])
  const onKeyDown = (e) => {
    if (e.key === 'Escape' && !busy) {
      e.stopPropagation()
      onClose()
      return
    }
    if (e.key !== 'Tab') return
    const items = [...panel.current.querySelectorAll(FOCUSABLE)]
    if (items.length === 0) { e.preventDefault(); return }
    const first = items[0]
    const last = items[items.length - 1]
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus() }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus() }
  }
  return (
    <div className="fixed inset-0 z-50 flex items-end justify-center sm:items-center" onKeyDown={onKeyDown}>
      <div className="absolute inset-0 bg-slate-900/40" aria-hidden="true" onMouseDown={(e) => e.preventDefault()} onClick={() => { if (!busy && !dirty) onClose() }} />
      {/* Never taller than the screen: the header and footer stay put, the body scrolls (a long permission list in
          "Tambah pengguna" used to push the buttons off screen with no way to close). */}
      <div ref={panel} role="dialog" aria-modal="true" aria-labelledby={titleId} tabIndex={-1}
        className={`relative flex max-h-[calc(100dvh-1rem)] w-full ${wide ? 'max-w-3xl' : 'max-w-lg'} flex-col rounded-t-xl bg-white shadow-xl sm:max-h-[calc(100dvh-4rem)] sm:rounded-xl`}>
        <div className="flex items-start justify-between gap-3 px-4 pt-6 pb-3">
          <h2 id={titleId} className="text-lg font-semibold text-slate-900">{title}</h2>
          <button type="button" data-dialog-close onClick={() => { if (!busy) onClose() }} disabled={busy}
            className="-m-1.5 rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 disabled:opacity-40" aria-label={tr('Tutup', 'Close')}>
            <Icon name="x" className="size-5" />
          </button>
        </div>
        <div className="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 pb-6 text-sm text-slate-700">{children}</div>
        {footer && <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-4 py-4">{footer}</div>}
      </div>
    </div>
  )
}
