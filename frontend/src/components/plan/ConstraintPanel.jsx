/**
 * SCR-03 constraint check (FR-013/014, D-02). Shows the server's findings for the saved draft —
 * the authority — and says plainly when the screen has changes the check has not seen yet.
 */
export default function ConstraintPanel({ validation, dirty, saved, checking, onRecheck, previews }) {
  const errors = validation?.errors ?? 0
  const warnings = validation?.warnings ?? 0

  return (
    <section aria-labelledby="constraints-heading" className="rounded-lg border bg-white p-4 text-sm">
      <div className="mb-2 flex items-center justify-between gap-2">
        <h2 id="constraints-heading" className="font-semibold">Constraint check</h2>
        {saved && (
          <button type="button" onClick={onRecheck} disabled={dirty || checking} className="rounded border px-2 py-0.5 text-xs hover:bg-gray-100 disabled:opacity-50">
            {checking ? 'Checking…' : 'Re-check'}
          </button>
        )}
      </div>

      <p aria-live="polite" className="mb-2">
        {!saved && 'Save the draft to run the constraint check.'}
        {saved && dirty && <span className="text-amber-700">Unsaved changes — save the draft to check them.</span>}
        {saved && !dirty && validation && (
          errors === 0 && warnings === 0
            ? <span className="font-medium text-green-700">✓ No violations</span>
            : <span className={errors ? 'font-medium text-red-700' : 'font-medium text-amber-700'}>{errors} error(s), {warnings} warning(s)</span>
        )}
      </p>

      {validation && <ViolationList violations={validation.violations} />}

      {previews?.length > 0 && (
        <div className="mt-3 border-t pt-2">
          <h3 className="mb-1 text-xs font-semibold uppercase text-gray-500">Load preview (this screen)</h3>
          <ul className="space-y-1">
            {previews.map((p) => (
              <li key={p.key} className="text-xs">
                <span className="font-medium">{p.label}:</span>{' '}
                {p.capacityKg
                  ? <span className={p.kg > p.capacityKg ? 'font-semibold text-red-700' : ''}>{p.kg} / {p.capacityKg} kg ({Math.round((p.kg / p.capacityKg) * 100)}%)</span>
                  : `${p.kg} kg (no vehicle)`}
                {p.weightUnknown && <span className="text-amber-700"> · some weights unknown</span>}
              </li>
            ))}
          </ul>
          <p className="mt-1 text-xs text-gray-400">Estimate from request lines; the saved check above decides.</p>
        </div>
      )}
    </section>
  )
}

/** Violations as a list; `compact` for inline use next to a trip or shipment. */
export function ViolationList({ violations, compact = false }) {
  if (!violations?.length) return null
  return (
    <ul className={compact ? 'mt-1 space-y-0.5' : 'space-y-1'}>
      {violations.map((v, i) => (
        <li key={`${v.code}-${v.entity?.code}-${i}`}
          className={`rounded px-2 py-0.5 text-xs ${v.severity === 'error' ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800'}`}>
          <span className="font-semibold">{v.severity === 'error' ? '✗' : '⚠'} {v.code}</span>
          {!compact && v.entity?.code && <span className="font-mono"> · {v.entity.code}</span>}
          {' — '}{v.message}
        </li>
      ))}
    </ul>
  )
}
