import { useEffect, useId, useLayoutEffect, useRef, useState } from 'react'
import { useAuth } from '../auth/AuthContext'
import { tr } from '../i18n'
import Icon from './Icon'

/** index.css has a `hide-col-N` class for each of these. */
const MAX_COLUMNS = 16

function read(key) {
  try { return JSON.parse(localStorage.getItem(key)) || [] } catch { return [] }
}

/**
 * Lets the user choose the columns of the table inside it. The choice is kept per user on this device. Columns are known
 * by position, so it works for any plain table; the first one names the row and always stays.
 */
export default function TableColumns({ id, className = '', children }) {
  const { user } = useAuth()
  const key = `dms.columns.${user?.id || 'anon'}.${id}`
  const [hidden, setHidden] = useState(() => read(key))
  const [labels, setLabels] = useState([])
  const [open, setOpen] = useState(false)
  const box = useRef(null)
  const menu = useRef(null)
  const panelId = useId()

  // The header row is the list of columns; it changes with the language and with the user's rights.
  useLayoutEffect(() => {
    const cells = [...(box.current?.querySelector('thead tr')?.children || [])].slice(0, MAX_COLUMNS).map((th) => th.textContent.trim())
    setLabels((old) => (old.join('|') === cells.join('|') ? old : cells))
  })

  useEffect(() => {
    if (!open) return undefined
    const close = (e) => { if (e.type === 'keydown' ? e.key === 'Escape' : !menu.current?.contains(e.target)) setOpen(false) }
    document.addEventListener('mousedown', close)
    document.addEventListener('keydown', close)
    return () => { document.removeEventListener('mousedown', close); document.removeEventListener('keydown', close) }
  }, [open])

  const save = (next) => {
    setHidden(next)
    try { localStorage.setItem(key, JSON.stringify(next)) } catch { /* storage is off: the choice lasts until the page is left */ }
  }
  const choices = labels.map((label, i) => [i, label]).filter(([i, label]) => i > 0 && label !== '')
  const off = hidden.filter((i) => choices.some(([c]) => c === i))

  return (
    <div className={className}>
      {choices.length > 1 && (
        <div ref={menu} className="relative flex justify-end px-3 py-1.5">
          <button type="button" className="btn btn-ghost btn-sm" aria-expanded={open} aria-controls={panelId} onClick={() => setOpen(!open)}>
            <Icon name="columns" className="size-3.5" />{tr('Kolom', 'Columns')}{off.length > 0 && ` (${choices.length + 1 - off.length}/${choices.length + 1})`}
          </button>
          {open && (
            <fieldset id={panelId} className="absolute top-full right-3 z-30 w-56 rounded-lg border border-line bg-white p-2 shadow-lg">
              <legend className="sr-only">{tr('Kolom yang ditampilkan', 'Columns to show')}</legend>
              <div className="max-h-72 overflow-y-auto">
                {choices.map(([i, label]) => (
                  <label key={i} className="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 text-sm hover:bg-slate-50">
                    <input type="checkbox" checked={!hidden.includes(i)} onChange={() => save(hidden.includes(i) ? hidden.filter((h) => h !== i) : [...hidden, i])} />{label}
                  </label>
                ))}
              </div>
              {off.length > 0 && <button type="button" className="btn btn-ghost btn-sm mt-1 w-full" onClick={() => save([])}>{tr('Tampilkan semua', 'Show all')}</button>}
            </fieldset>
          )}
        </div>
      )}
      <div ref={box} className={`relative overflow-x-auto ${off.map((i) => `hide-col-${i + 1}`).join(' ')}`}>{children}</div>
    </div>
  )
}
