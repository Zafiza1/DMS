import { useQuery } from '@tanstack/react-query'
import { useEffect, useId, useRef, useState } from 'react'
import { createLocation, createRequestLocation, listLocations } from '../api/locations'
import { useAuth } from '../auth/AuthContext'
import { EMPTY_LOCATION, LOCATION_MAINTAINERS, REQUEST_ENTRY_ROLES, formatWindow, locationLabel, typeLabel } from '../pages/LocationModel'
import { Dialog, InlineError } from './feedback'
import Icon from './Icon'
import LocationForm from './LocationForm'
import { tr } from '../i18n'

/** Debounced copy of a value, so typing does not fire a request per key. */
function useDebounced(value, ms = 250) {
  const [v, setV] = useState(value)
  useEffect(() => {
    const t = setTimeout(() => setV(value), ms)
    return () => clearTimeout(t)
  }, [value, ms])
  return v
}

function AddLocationDialog({ requestId, asAdmin, onClose, onCreated }) {
  return (
    <Dialog title={tr('Tambah lokasi', 'Add location')} onClose={onClose} dirty>
      <p className="text-slate-500">{tr('Lokasi baru langsung aktif dan bisa dipilih untuk stop ini.', 'A new location is active at once and can be picked for this stop.')}{asAdmin ? tr(' Setelah dibuat, hanya Supervisor yang dapat mengubahnya.', ' Once created, only a Supervisor can change it.') : ''}</p>
      <LocationForm idPrefix="picker-new" initial={EMPTY_LOCATION} withCode={!asAdmin} submitLabel={tr('Simpan lokasi', 'Save location')} onCancel={onClose}
        save={(body) => (asAdmin ? createRequestLocation(requestId, body) : createLocation(body))} onSaved={onCreated} />
    </Dialog>
  )
}

/**
 * Location picker for a request stop (CR-05): search the master by code, name, address or city, pick one active
 * location. `value` is the chosen location (or null); `onChange(location | null)`.
 * Admin Distribusi gets "Tambah lokasi" (needs `requestId`, uses POST /requests/{id}/locations); Supervisor and
 * Super Admin create through POST /locations. Combobox keyboard model: arrows move, Enter picks, Escape closes.
 */
export default function LocationPicker({ value, onChange, requestId, label = tr('Lokasi', 'Locations'), required = false, error, disabled = false, id }) {
  const auto = useId()
  const base = id || auto
  const listId = `${base}-list`
  const { can } = useAuth()
  const asAdmin = can(...REQUEST_ENTRY_ROLES) && !can(...LOCATION_MAINTAINERS)
  const canAdd = asAdmin ? Boolean(requestId) : can(...LOCATION_MAINTAINERS)
  const [text, setText] = useState('')
  const [open, setOpen] = useState(false)
  const [active, setActive] = useState(-1)
  const [adding, setAdding] = useState(false)
  const input = useRef(null)
  const term = useDebounced(text.trim())

  const result = useQuery({
    queryKey: ['locations', 'picker', term],
    queryFn: () => listLocations({ q: term, active: 1, limit: 10 }),
    enabled: open && !value,
    placeholderData: (previous) => previous,
    retry: false,
  })
  const rows = result.data?.data || []
  const optionId = (i) => `${base}-opt-${i}`

  const pick = (l) => {
    onChange(l)
    setOpen(false)
    setText('')
  }
  const onKeyDown = (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); setOpen(true); setActive((i) => Math.min(rows.length - 1, i + 1)) }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive((i) => Math.max(0, i - 1)) }
    else if (e.key === 'Enter' && open && active >= 0 && rows[active] && !result.isPlaceholderData) { e.preventDefault(); pick(rows[active]) }
    else if (e.key === 'Escape' && open) { e.stopPropagation(); setOpen(false) }
  }
  const status = !open || value ? '' : result.isLoading ? 'Memuat lokasi' : result.error ? tr('Lokasi tidak dapat dimuat', 'Locations could not be loaded') : tr(`${rows.length} lokasi ditemukan`, `${rows.length} locations found`)
  const errId = `${base}-error`

  return (
    <div className="relative">
      <label htmlFor={base} className="field-label">
        {label}{required && <span aria-hidden="true" className="text-red-600"> *</span>}
      </label>

      {value ? (
        <div className="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm" data-testid="picked-location">
          <div className="min-w-0">
            <p className="font-medium text-slate-900"><span>{value.name}</span> <span className="font-mono text-xs text-slate-500">{value.code}</span></p>
            <p className="text-slate-600">{[value.address, value.city].filter(Boolean).join(', ')}</p>
            <p className="text-xs text-slate-500">{typeLabel(value.type)} · Jendela waktu {formatWindow(value)}</p>
          </div>
          <button type="button" id={base} className="btn btn-secondary btn-sm" disabled={disabled} onClick={() => { onChange(null); setTimeout(() => input.current?.focus(), 0) }}
            aria-label={tr(`Ganti lokasi ${locationLabel(value)}`, `Change location ${locationLabel(value)}`)}>{tr('Ganti', 'Change')}</button>
        </div>
      ) : (
        <>
          <div className="relative">
            <Icon name="search" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input ref={input} id={base} type="text" role="combobox" autoComplete="off" className="input pl-9" placeholder={tr('Cari kode, nama, alamat atau kota', 'Search code, name, address or city')}
              aria-expanded={open} aria-controls={open ? listId : undefined} aria-autocomplete="list" aria-activedescendant={open && active >= 0 ? optionId(active) : undefined}
              aria-invalid={error ? true : undefined} aria-describedby={error ? errId : undefined} aria-required={required || undefined}
              value={text} disabled={disabled} maxLength={100}
              onChange={(e) => { setText(e.target.value); setActive(-1); setOpen(true) }} onFocus={() => setOpen(true)}
              onBlur={() => setTimeout(() => setOpen(false), 150)} onKeyDown={onKeyDown} />
          </div>
          {open && (
            <ul id={listId} role="listbox" aria-label={tr(`Hasil pencarian ${label.toLowerCase()}`, `Search results for ${label.toLowerCase()}`)}
              className="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg">
              {result.error && <li role="presentation" className="px-3 py-2 text-red-700">{tr('Lokasi tidak dapat dimuat', 'Locations could not be loaded')}: {result.error.message}</li>}
              {!result.error && !result.isLoading && rows.length === 0 && (
                <li role="presentation" className="px-3 py-2 text-slate-500">{term ? tr(`Tidak ada lokasi aktif untuk "${term}".`, `No active locations for "${term}".`) : tr('Belum ada lokasi aktif.', 'No active locations yet.')}</li>
              )}
              {result.isLoading && <li role="presentation" className="px-3 py-2 text-slate-500">{tr('Memuat…', 'Loading…')}</li>}
              {rows.map((l, i) => (
                <li key={l.id} id={optionId(i)} role="option" aria-selected={i === active}
                  onMouseDown={(e) => e.preventDefault()} onClick={() => pick(l)}
                  className={`cursor-pointer px-3 py-2 ${i === active ? 'bg-blue-50' : 'hover:bg-slate-50'}`}>
                  <span className="font-medium text-slate-900">{l.name}</span> <span className="font-mono text-xs text-slate-500">{l.code}</span>
                  <span className="block text-xs text-slate-500">{[l.address, l.city].filter(Boolean).join(', ')} · {typeLabel(l.type)}</span>
                </li>
              ))}
            </ul>
          )}
          <p aria-live="polite" className="sr-only">{status}</p>
        </>
      )}
      <InlineError id={errId}>{error}</InlineError>
      {!value && canAdd && (
        <button type="button" className="btn btn-ghost btn-sm mt-2" disabled={disabled} onClick={() => setAdding(true)}>
          <Icon name="plus" className="size-3.5" />{tr('Tambah lokasi', 'Add location')}
        </button>
      )}
      {adding && <AddLocationDialog requestId={requestId} asAdmin={asAdmin} onClose={() => setAdding(false)} onCreated={(l) => { setAdding(false); pick(l) }} />}
    </div>
  )
}
