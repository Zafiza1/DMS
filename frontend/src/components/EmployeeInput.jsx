import { useQuery } from '@tanstack/react-query'
import { useId, useState } from 'react'
import { api } from '../api/client'
import { tr } from '../i18n'
import useDebounced from './useDebounced'

const crewLabel = (crew) => crew && ({ driver: tr('Sopir', 'Driver'), helper: tr('Kernet', 'Helper') }[crew.role] || tr('Kru', 'Crew'))

/**
 * Name field that searches the active employees. `onPick(employee)` on a choice, `onChange(text)` on typing: a typed
 * name is not an employee until one is picked. Same keyboard model as ErpItemInput.
 */
export default function EmployeeInput({ value, onChange, onPick, ...input }) {
  const listId = `${useId()}-list`
  const [open, setOpen] = useState(false)
  const [active, setActive] = useState(-1)
  const term = useDebounced(value.trim())
  const result = useQuery({
    queryKey: ['employees', 'pick', term], queryFn: () => api(`/employees?active=1&limit=20&q=${encodeURIComponent(term)}`), enabled: open, staleTime: 30_000, retry: false,
  })
  const shown = open && term === value.trim()
  const rows = (shown && result.data?.data) || []

  const pick = (employee) => { onPick(employee); setOpen(false); setActive(-1) }
  const onKeyDown = (e) => {
    if (e.key === 'ArrowDown' && rows.length) { e.preventDefault(); setActive((i) => Math.min(rows.length - 1, i + 1)) }
    else if (e.key === 'ArrowUp' && rows.length) { e.preventDefault(); setActive((i) => Math.max(0, i - 1)) }
    else if (e.key === 'Enter' && rows[active]) { e.preventDefault(); pick(rows[active]) }
    else if (e.key === 'Escape' && open) { e.stopPropagation(); setOpen(false) }
  }
  const note = (text) => <li role="presentation" className="px-3 py-2 text-slate-500">{text}</li>

  return (
    <div className="relative">
      <input {...input} type="text" role="combobox" autoComplete="off" className="input" maxLength={120} placeholder={tr('Cari nama atau nomor karyawan', 'Search by name or employee number')}
        aria-autocomplete="list" aria-expanded={shown} aria-controls={shown ? listId : undefined} aria-activedescendant={rows[active] ? `${listId}-${active}` : undefined}
        value={value} onChange={(e) => { onChange(e.target.value); setActive(-1); setOpen(true) }} onFocus={() => setOpen(true)} onBlur={() => setOpen(false)} onKeyDown={onKeyDown} />
      {shown && (
        <ul id={listId} role="listbox" aria-label={tr('Karyawan', 'Employees')} className="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-line bg-white py-1 text-sm shadow-lg">
          {result.isLoading && note(tr('Mencari…', 'Searching…'))}
          {result.error && note(result.error.message)}
          {result.data && rows.length === 0 && note(tr('Tidak ada karyawan aktif dengan nama ini.', 'No active employee with this name.'))}
          {rows.map((e, i) => (
            <li key={e.id} id={`${listId}-${i}`} role="option" aria-selected={i === active} onMouseDown={(ev) => ev.preventDefault()} onClick={() => pick(e)}
              className={`cursor-pointer px-3 py-2 ${i === active ? 'bg-blue-50' : 'hover:bg-slate-50'}`}>
              <span className="font-medium text-slate-900">{e.name}</span>
              <span className="block text-xs text-slate-500">{[e.employeeNo, e.position, crewLabel(e.crew)].filter(Boolean).join(' · ')}</span>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
