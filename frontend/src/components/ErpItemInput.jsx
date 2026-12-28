import { useQuery } from '@tanstack/react-query'
import { useId, useState } from 'react'
import { searchErpItems } from '../api/requests'
import { tr } from '../i18n'
import { reasonText } from '../pages/ErpModel'
import useDebounced from './useDebounced'

/**
 * Item name with suggestions from the ERP. Free text stays allowed: `onChange(text)` on typing, `onPick({code, name, uom})`
 * on a choice. Same keyboard model as LocationPicker: arrows move, Enter picks, Escape closes.
 */
export default function ErpItemInput({ label, value, onChange, onPick, invalid, className = '', placeholder }) {
  const listId = `${useId()}-list`
  const [open, setOpen] = useState(false)
  const [active, setActive] = useState(-1)
  const term = useDebounced(value.trim(), 350)
  const enabled = open && term.length >= 2
  const result = useQuery({ queryKey: ['erp-items', term], queryFn: () => searchErpItems(term), enabled, staleTime: 60_000, retry: false })
  const shown = enabled && term === value.trim()
  const rows = (shown && result.data?.items) || []
  const problem = result.data?.ok === false ? reasonText(result.data.error) : result.error?.message

  const pick = (item) => { onPick(item); setOpen(false); setActive(-1) }
  const onKeyDown = (e) => {
    if (e.key === 'ArrowDown' && rows.length) { e.preventDefault(); setActive((i) => Math.min(rows.length - 1, i + 1)) }
    else if (e.key === 'ArrowUp' && rows.length) { e.preventDefault(); setActive((i) => Math.max(0, i - 1)) }
    else if (e.key === 'Enter' && rows[active]) { e.preventDefault(); pick(rows[active]) }
    else if (e.key === 'Escape' && open) { e.stopPropagation(); setOpen(false) }
  }

  return (
    <div className={`relative ${className}`}>
      <input type="text" role="combobox" autoComplete="off" aria-label={label} aria-invalid={invalid ? true : undefined} className="input" placeholder={placeholder}
        aria-autocomplete="list" aria-expanded={shown} aria-controls={shown ? listId : undefined} aria-activedescendant={rows[active] ? `${listId}-${active}` : undefined}
        value={value} onChange={(e) => { onChange(e.target.value); setActive(-1); setOpen(true) }} onBlur={() => setOpen(false)} onKeyDown={onKeyDown} />
      {shown && (
        <ul id={listId} role="listbox" aria-label={tr('Barang di ERP', 'Items in the ERP')} className="absolute z-20 mt-1 max-h-72 w-full min-w-72 overflow-auto rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg">
          {result.isLoading && <li role="presentation" className="px-3 py-2 text-slate-500">{tr('Mencari di ERP…', 'Searching the ERP…')}</li>}
          {problem && <li role="presentation" className="px-3 py-2 text-slate-500">{problem}. {tr('Nama barang tetap bisa diketik sendiri.', 'You can still type the item name yourself.')}</li>}
          {result.data?.ok && rows.length === 0 && <li role="presentation" className="px-3 py-2 text-slate-500">{tr('Tidak ada di ERP. Nama ini tetap bisa dipakai.', 'Not in the ERP. You can still use this name.')}</li>}
          {rows.map((item, i) => (
            <li key={item.code} id={`${listId}-${i}`} role="option" aria-selected={i === active} onMouseDown={(e) => e.preventDefault()} onClick={() => pick(item)}
              className={`cursor-pointer px-3 py-2 ${i === active ? 'bg-blue-50' : 'hover:bg-slate-50'}`}>
              <span className="font-medium text-slate-900">{item.name}</span>
              <span className="block text-xs text-slate-500"><span className="font-mono">{item.code}</span>{item.uom && ` · ${item.uom}`}</span>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
