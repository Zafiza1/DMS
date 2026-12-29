import { groupsFor, permissionLabel } from './PermissionModel'
import { tr } from '../i18n'

/**
 * Grouped checkboxes of the permissions a user holds (APR-0018). `assignable` limits the list to the role's channel;
 * `defaults` marks the role defaults so the admin sees what deviates.
 */
export default function PermissionPicker({ assignable, defaults = [], value, onChange, disabled = false, idPrefix = 'perm' }) {
  const selected = new Set(value)
  const isDefault = new Set(defaults)
  const toggle = (code) => {
    const next = new Set(selected)
    if (next.has(code)) next.delete(code)
    else next.add(code)
    onChange([...next])
  }
  const changed = value.length !== defaults.length || value.some((c) => !isDefault.has(c))

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <span>{value.length} {tr('izin dipilih', 'permission(s) selected')}{changed ? tr(' (berbeda dari bawaan peran)', ' (differs from the role default)') : tr(' (bawaan peran)', ' (role default)')}</span>
        {!disabled && changed && <button type="button" className="link" onClick={() => onChange([...defaults])}>{tr('Kembalikan ke bawaan peran', 'Reset to role defaults')}</button>}
      </div>
      {groupsFor(assignable).map((g) => (
        <fieldset key={g.title} className="rounded border border-slate-200 p-3">
          <legend className="px-1 text-sm font-medium text-slate-800">{g.title}</legend>
          <div className="grid gap-1 sm:grid-cols-2">
            {g.codes.map((code) => (
              <label key={code} htmlFor={`${idPrefix}-${code}`} className="flex items-start gap-2 text-sm text-slate-700">
                <input id={`${idPrefix}-${code}`} type="checkbox" className="mt-0.5" checked={selected.has(code)} disabled={disabled} onChange={() => toggle(code)} />
                <span>
                  {permissionLabel(code)}
                  {isDefault.has(code) && <span className="ml-1 text-xs text-slate-500">· {tr('bawaan', 'default')}</span>}
                </span>
              </label>
            ))}
          </div>
        </fieldset>
      ))}
    </div>
  )
}
