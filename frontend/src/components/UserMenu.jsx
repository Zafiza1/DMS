import { useEffect, useRef, useState } from 'react'
import { tr } from '../i18n'
import Icon from './Icon'
import InstallApp from './InstallApp'

/** Signed-in user at the top right: name and role at a glance, sign out behind one click so it is never hit by accident. */
export default function UserMenu({ name, roles, department, onLogout }) {
  const [open, setOpen] = useState(false)
  const box = useRef(null)
  const button = useRef(null)
  useEffect(() => {
    if (!open) return undefined
    const away = (e) => { if (!box.current?.contains(e.target)) setOpen(false) }
    const onKey = (e) => { if (e.key === 'Escape') { setOpen(false); button.current?.focus() } }
    document.addEventListener('pointerdown', away)
    document.addEventListener('keydown', onKey)
    return () => {
      document.removeEventListener('pointerdown', away)
      document.removeEventListener('keydown', onKey)
    }
  }, [open])
  const initials = (name || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase()
  const avatar = <span aria-hidden="true" className="flex size-9 shrink-0 items-center justify-center rounded-full bg-navy-900 text-xs font-semibold text-white">{initials}</span>

  return (
    <div ref={box} className="relative">
      <button type="button" ref={button} onClick={() => setOpen(!open)} aria-expanded={open} aria-label={tr(`Akun ${name || ''}`, `Account ${name || ''}`)}
        className="flex items-center gap-2.5 rounded-full p-0.5 text-left transition-colors hover:bg-slate-100 md:pr-3">
        {avatar}
        <span className="hidden max-w-40 leading-tight md:block">
          <span className="block truncate text-sm font-semibold text-slate-900">{name}</span>
          <span className="block truncate text-xs text-slate-500">{roles}</span>
        </span>
        <Icon name="chevronDown" className={`hidden size-4 text-slate-400 transition-transform motion-reduce:transition-none md:block ${open ? 'rotate-180' : ''}`} />
      </button>
      {open && (
        <div className="absolute top-full right-0 z-30 mt-2 w-64 rounded-xl border border-line bg-white p-2 shadow-lg">
          <div className="flex items-center gap-3 border-b border-line px-2 pt-1 pb-3">
            {avatar}
            <div className="min-w-0 leading-tight">
              <p className="truncate text-sm font-semibold text-slate-900">{name}</p>
              <p className="truncate text-xs text-slate-500">{[roles, department].filter(Boolean).join(' · ')}</p>
            </div>
          </div>
          <div className="pt-2"><InstallApp className="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100" /></div>
          <button type="button" onClick={onLogout} className="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition-colors hover:bg-red-50 hover:text-red-700">
            <Icon name="logout" className="size-[18px]" />{tr('Keluar', 'Sign out')}
          </button>
        </div>
      )}
    </div>
  )
}
