import { useEffect, useRef, useState } from 'react'
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'
import { roleLabel } from '../labels'
import Icon from './Icon'
import NotificationBell from './NotificationBell'

/**
 * App shell: a sidebar grouped by area (requests, distribution, fleet) showing only what the user's
 * roles can open, the signed-in user with their role, and a slide-in menu on small screens.
 */
export function Layout() {
  const { user, logout, hasRole } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [menuOpen, setMenuOpen] = useState(false)
  const openerRef = useRef(null)
  const closeRef = useRef(null)
  // Mobile menu behaves as a modal: focus moves in, Escape closes it, focus returns to the menu button.
  useEffect(() => {
    if (!menuOpen) return undefined
    closeRef.current?.focus()
    const opener = openerRef.current
    const onKey = (e) => { if (e.key === 'Escape') setMenuOpen(false) }
    document.addEventListener('keydown', onKey)
    return () => {
      document.removeEventListener('keydown', onKey)
      opener?.focus()
    }
  }, [menuOpen])
  const [lastPath, setLastPath] = useState(location.pathname)
  if (lastPath !== location.pathname) { // close the mobile menu after navigating
    setLastPath(location.pathname)
    setMenuOpen(false)
  }

  const groups = [
    {
      title: 'Requests',
      links: [
        { to: '/requests/new', label: 'Input request', icon: 'filePlus', show: hasRole('dist_admin') },
        { to: '/requests', label: 'Request', icon: 'inbox', end: true, show: hasRole('dist_admin', 'supervisor', 'manager', 'super_admin') },
      ],
    },
    {
      title: 'Distribution',
      links: [
        { to: '/queue', label: 'Antrean request', icon: 'queue', show: hasRole('supervisor', 'manager', 'super_admin') },
        { to: '/schedule', label: 'Jadwal armada', icon: 'calendar', show: hasRole('supervisor', 'manager', 'super_admin', 'dist_admin') },
        { to: '/readiness', label: 'Kesiapan perjalanan', icon: 'checkCircle', show: hasRole('supervisor', 'manager') },
        { to: '/plans', label: 'Distribution plans', icon: 'clipboard', show: hasRole('planner', 'manager', 'admin', 'auditor', 'fleet_coordinator', 'warehouse') },
      ],
    },
    {
      title: 'Fleet',
      links: [
        { to: '/fleet/vehicles', label: 'Vehicles', icon: 'truck', show: hasRole('fleet_coordinator', 'admin', 'planner', 'manager', 'auditor', 'supervisor', 'super_admin', 'dist_admin') },
        { to: '/fleet/crew', label: 'Drivers & crew', icon: 'users', show: hasRole('fleet_coordinator', 'admin', 'planner', 'manager', 'auditor', 'supervisor', 'super_admin', 'dist_admin') },
      ],
    },
    {
      title: 'Administrasi',
      links: [
        { to: '/locations', label: 'Lokasi', icon: 'mapPin', show: hasRole('supervisor', 'super_admin') },
        { to: '/admin/users', label: 'Pengguna & peran', icon: 'users', show: hasRole('super_admin', 'manager') },
        { to: '/admin/role-requests', label: 'Permintaan peran', icon: 'checkCircle', show: hasRole('super_admin', 'manager') },
      ],
    },
  ].map((g) => ({ ...g, links: g.links.filter((l) => l.show !== false) })).filter((g) => g.links.length)

  const handleLogout = async () => {
    await logout()
    navigate('/login')
  }
  const roles = (user?.roles || []).map(roleLabel).join(', ')
  const initials = (user?.name || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase()

  const sidebar = (
    <div className="flex h-full flex-col">
      <div className="flex items-center gap-2.5 px-5 py-5">
        <span className="flex size-9 items-center justify-center rounded-lg bg-blue-600 text-white shadow-sm">
          <Icon name="truck" className="size-5" />
        </span>
        <div className="leading-tight">
          <p className="font-semibold text-slate-900">DMS</p>
          <p className="text-xs text-slate-500">Distribution Management</p>
        </div>
      </div>

      <nav aria-label="Main" className="flex-1 space-y-6 overflow-y-auto px-3 py-2">
        {groups.map((group) => (
          <div key={group.title}>
            <p className="mb-1.5 px-3 text-xs font-semibold tracking-wider text-slate-400 uppercase">{group.title}</p>
            <ul className="space-y-0.5">
              {group.links.map((l) => (
                <li key={l.to}>
                  <NavLink to={l.to} end={l.end}
                    className={({ isActive }) => `flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors ${
                      isActive ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'}`}>
                    {({ isActive }) => (
                      <>
                        <Icon name={l.icon} className={`size-[18px] ${isActive ? 'text-blue-600' : 'text-slate-400'}`} />
                        {l.label}
                      </>
                    )}
                  </NavLink>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </nav>

      <div className="border-t border-slate-200 p-3">
        <div className="flex items-center gap-3 rounded-lg px-2 py-2">
          <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-200 text-sm font-semibold text-slate-700" aria-hidden="true">{initials}</span>
          <div className="min-w-0 flex-1 leading-tight">
            <p className="truncate text-sm font-medium text-slate-900">{user?.name}</p>
            <p className="truncate text-xs text-slate-500" title={`${roles} · ${user?.department?.name || ''}`}>{roles}{user?.department?.name ? ` · ${user.department.name}` : ''}</p>
          </div>
          <button type="button" onClick={handleLogout} className="btn btn-ghost btn-sm" aria-label="Sign out" title="Sign out">
            <Icon name="logout" className="size-4" />
          </button>
        </div>
      </div>
    </div>
  )

  return (
    <div className="min-h-screen">
      <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:shadow">Skip to content</a>

      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-slate-200 bg-white lg:block">{sidebar}</aside>

      {/* One bell for every screen size: fixed at the top right, beside the mobile header. */}
      <div inert={menuOpen || undefined} className="fixed top-3 right-4 z-30 lg:top-4 lg:right-6"><NotificationBell /></div>

      <header inert={menuOpen || undefined} className="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
        <button type="button" ref={openerRef} onClick={() => setMenuOpen(true)} className="btn btn-ghost btn-sm" aria-label="Open menu" aria-expanded={menuOpen}>
          <Icon name="menu" className="size-5" />
        </button>
        <span className="font-semibold text-slate-900">DMS</span>
      </header>

      {menuOpen && (
        <div className="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
          <button type="button" className="absolute inset-0 bg-slate-900/40" aria-label="Close menu" onClick={() => setMenuOpen(false)} />
          <aside className="absolute inset-y-0 left-0 w-72 max-w-[85vw] bg-white shadow-xl">
            <button type="button" ref={closeRef} onClick={() => setMenuOpen(false)} className="btn btn-ghost btn-sm absolute top-4 right-3" aria-label="Close menu">
              <Icon name="x" className="size-5" />
            </button>
            {sidebar}
          </aside>
        </div>
      )}

      <main id="main" inert={menuOpen || undefined} className="lg:pl-64">
        <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
          <Outlet />
        </div>
      </main>
    </div>
  )
}
