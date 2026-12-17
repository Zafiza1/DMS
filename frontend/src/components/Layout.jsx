import { useEffect, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { roleLabel } from '../labels'
import Icon from './Icon'
import NotificationBell from './NotificationBell'

const SECTIONS = {
  dashboard: ['Dashboard', '/dashboard'],
  requests: ['Requests', '/requests'],
  queue: ['Request queue', '/queue'],
  plans: ['Distribution plans', '/plans'],
  schedule: ['Trips & schedule', '/schedule'],
  readiness: ['Trip readiness', '/readiness'],
  fleet: ['Fleet', '/fleet/vehicles'],
  vehicles: ['Vehicles', '/fleet/vehicles'],
  crew: ['Drivers & crew', '/fleet/crew'],
  locations: ['Locations', '/locations'],
  admin: ['Administration', '/admin/users'],
  users: ['Users & roles', '/admin/users'],
  trips: ['Trip', null],
  monitoring: ['Live tracking', '/monitoring'],
  reports: ['Reports & analytics', '/reports'],
}
const ACTIONS = { new: 'New', edit: 'Edit' }

/** Breadcrumb from the path: known sections by name, ids as "Detail", new/edit as actions. */
export function breadcrumbOf(pathname) {
  const parts = pathname.split('/').filter(Boolean)
  const crumbs = []
  let path = ''
  parts.forEach((part) => {
    path += `/${part}`
    if (SECTIONS[part]) crumbs.push({ label: SECTIONS[part][0], to: SECTIONS[part][1] })
    else if (ACTIONS[part]) crumbs.push({ label: ACTIONS[part], to: null })
    else crumbs.push({ label: 'Detail', to: path })
  })
  return crumbs.length ? crumbs : [{ label: 'Dashboard', to: '/dashboard' }]
}

/**
 * App shell: a sidebar grouped by operational activity (overview, requests, distribution, fleet,
 * administration) showing only what the user's permissions open, with live request counts; a topbar
 * with breadcrumb, notifications and the user; a slide-in menu on small screens.
 */
export function Layout() {
  const { user, logout, can } = useAuth()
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

  const summary = useQuery({
    queryKey: ['requests', 'summary', 'nav'],
    queryFn: () => api('/requests/summary'),
    enabled: can('request:view'),
    staleTime: 60_000,
  })
  const counts = summary.data?.data
  const pendingReview = counts ? (counts.byStatus.in_review || 0) + (counts.byStatus.submitted || 0) : null

  const groups = [
    {
      title: 'Overview',
      links: [
        { to: '/dashboard', label: 'Dashboard', icon: 'dashboard', show: can('request:view', 'plan:view', 'fleet:view') },
      ],
    },
    {
      title: 'Request management',
      links: [
        { to: '/requests/new', label: 'New request', icon: 'filePlus', show: can('request:enter') },
        { to: '/requests', label: 'All requests', icon: 'inbox', end: true, show: can('request:view'), count: counts?.total },
        { to: '/queue', label: 'Request queue', icon: 'queue', show: can('request:validate'), count: pendingReview, alert: true },
      ],
    },
    {
      title: 'Distribution operations',
      links: [
        { to: '/plans', label: 'Distribution plans', icon: 'clipboard', show: can('plan:view') },
        { to: '/schedule', label: 'Trips & schedule', icon: 'calendar', show: can('request:view') },
        { to: '/readiness', label: 'Trip readiness', icon: 'checkCircle', show: can('readiness:view') },
      ],
    },
    {
      title: 'Fleet management',
      links: [
        { to: '/fleet/vehicles', label: 'Vehicles', icon: 'truck', show: can('fleet:view') },
        { to: '/fleet/crew', label: 'Drivers & crew', icon: 'users', show: can('fleet:view') },
      ],
    },
    {
      title: 'Monitoring & reports',
      links: [
        { to: '/monitoring', label: 'Live tracking', icon: 'activity', show: can('plan:view') },
        { to: '/reports', label: 'Reports & analytics', icon: 'gauge', show: can('kpi:view') },
      ],
    },
    {
      title: 'Administration',
      links: [
        { to: '/locations', label: 'Locations', icon: 'mapPin', show: can('location:view') },
        { to: '/admin/users', label: 'Users & roles', icon: 'shield', show: can('admin:users-view') },
      ],
    },
  ].map((g) => ({ ...g, links: g.links.filter((l) => l.show !== false) })).filter((g) => g.links.length)

  const handleLogout = async () => {
    await logout()
    navigate('/login')
  }
  const roles = (user?.roles || []).map(roleLabel).join(', ')
  const initials = (user?.name || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase()
  const crumbs = breadcrumbOf(location.pathname)

  const sidebar = (
    <div className="flex h-full flex-col">
      <div className="flex items-center gap-2.5 px-5 py-5">
        <span className="flex size-9 items-center justify-center rounded-[10px] bg-navy-900 text-white">
          <Icon name="truck" className="size-5" />
        </span>
        <div className="leading-tight">
          <p className="font-semibold tracking-tight text-navy-900">SIG DMS</p>
          <p className="text-xs text-slate-500">Distribution Management</p>
        </div>
      </div>

      <nav aria-label="Main" className="flex-1 space-y-5 overflow-y-auto px-3 py-2">
        {groups.map((group) => (
          <div key={group.title}>
            <p className="nav-section">{group.title}</p>
            <ul className="space-y-0.5">
              {group.links.map((l) => (
                <li key={l.to}>
                  <NavLink to={l.to} end={l.end}
                    className={({ isActive }) => `flex items-center gap-3 rounded-[10px] px-3 py-2 text-sm font-medium transition-colors ${
                      isActive ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'}`}>
                    {({ isActive }) => (
                      <>
                        <Icon name={l.icon} className={`size-[18px] ${isActive ? 'text-blue-600' : 'text-slate-400'}`} />
                        <span className="flex-1">{l.label}</span>
                        {l.count != null && l.count > 0 && (
                          <span className={`min-w-6 rounded-full px-1.5 py-0.5 text-center text-[11px] font-semibold tabular-nums ${
                            l.alert ? 'bg-amber-100 text-amber-800' : isActive ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600'}`}>
                            {l.count}<span className="sr-only">{l.alert ? ' menunggu tinjauan' : ' request'}</span>
                          </span>
                        )}
                      </>
                    )}
                  </NavLink>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </nav>

      <div className="border-t border-line p-3">
        <div className="flex items-center gap-3 rounded-[10px] px-2 py-2">
          <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-navy-900 text-sm font-semibold text-white" aria-hidden="true">{initials}</span>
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

      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-line bg-white lg:block">{sidebar}</aside>

      <header inert={menuOpen || undefined} className="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-line bg-white/95 px-4 backdrop-blur sm:px-6 lg:ml-64 lg:px-8">
        <button type="button" ref={openerRef} onClick={() => setMenuOpen(true)} className="btn btn-ghost btn-sm lg:hidden" aria-label="Open menu" aria-expanded={menuOpen}>
          <Icon name="menu" className="size-5" />
        </button>
        <nav aria-label="Breadcrumb" className="min-w-0 flex-1">
          <ol className="flex items-center gap-1.5 truncate text-sm">
            <li className="hidden text-slate-400 sm:block">DMS</li>
            {crumbs.map((c, i) => (
              <li key={c.label + i} className="flex min-w-0 items-center gap-1.5">
                <Icon name="chevronRight" className={`size-3.5 text-slate-300 ${i === 0 ? 'hidden sm:block' : ''}`} />
                {c.to && i < crumbs.length - 1
                  ? <Link to={c.to} className="truncate text-slate-500 hover:text-slate-900">{c.label}</Link>
                  : <span aria-current={i === crumbs.length - 1 ? 'page' : undefined} className="truncate font-medium text-slate-900">{c.label}</span>}
              </li>
            ))}
          </ol>
        </nav>
        <NotificationBell />
        <span className="hidden size-8 items-center justify-center rounded-full bg-navy-900 text-xs font-semibold text-white sm:flex" title={`${user?.name || ''} · ${roles}`} aria-hidden="true">{initials}</span>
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
