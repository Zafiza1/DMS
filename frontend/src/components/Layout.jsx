import { Suspense, useEffect, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { tr } from '../i18n'
import { roleLabel } from '../labels'
import LanguageSwitch from './LanguageSwitch'
import Icon from './Icon'
import NotificationBell from './NotificationBell'
import ErpBanner from './ErpBanner'
import { Loading } from './ui'

const SECTIONS = {
  dashboard: [['Dashboard', 'Dashboard'], '/dashboard'],
  requests: [['Semua request', 'All requests'], '/requests'],
  plans: [['Daftar rencana', 'Plan list'], '/plans'],
  schedule: [['Trip & jadwal', 'Trips & schedule'], '/schedule'],
  readiness: [['Kesiapan trip', 'Trip readiness'], '/readiness'],
  fleet: [['Armada', 'Fleet'], '/fleet/vehicles'],
  vehicles: [['Kendaraan', 'Vehicles'], '/fleet/vehicles'],
  crew: [['Sopir & kru', 'Drivers & crew'], '/fleet/crew'],
  locations: [['Lokasi', 'Locations'], '/locations'],
  customers: [['Customer', 'Customers'], '/customers'],
  employees: [['Karyawan', 'Employees'], '/employees'],
  admin: [['Administrasi', 'Administration'], '/admin/users'],
  users: [['Pengguna & peran', 'Users & roles'], '/admin/users'],
  trips: [['Trip', 'Trip'], null],
  monitoring: [['Pemantauan trip', 'Trip monitoring'], '/monitoring'],
  reports: [['Laporan & analitik', 'Reports & analytics'], '/reports'],
  integrations: [['Integrasi', 'Integrations'], '/integrations/erp'],
  erp: [['ERP', 'ERP'], '/integrations/erp'],
  connection: [['Koneksi', 'Connection'], null],
}
const ACTIONS = { new: ['Baru', 'New'], edit: ['Ubah', 'Edit'] }

const SIDEBAR_KEY = 'dms.sidebar.collapsed'

/** Breadcrumb from the path: known sections by name, ids as "Detail", new/edit as actions. */
export function breadcrumbOf(pathname) {
  const parts = pathname.split('/').filter(Boolean)
  const crumbs = []
  let path = ''
  parts.forEach((part) => {
    path += `/${part}`
    if (SECTIONS[part]) crumbs.push({ label: tr(...SECTIONS[part][0]), to: SECTIONS[part][1] })
    else if (ACTIONS[part]) crumbs.push({ label: tr(...ACTIONS[part]), to: null })
    else crumbs.push({ label: tr('Detail', 'Detail'), to: path })
  })
  return crumbs.length ? crumbs : [{ label: 'Dashboard', to: '/dashboard' }]
}

/**
 * App shell: a sidebar grouped by operational activity (overview, requests, distribution, fleet,
 * administration) showing only what the user's permissions open, with live request counts; a topbar
 * with breadcrumb, notifications and the user; a slide-in menu on small screens. On large screens the
 * sidebar can shrink to icons; the choice is kept in this browser.
 */
export function Layout() {
  const { user, logout, can } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [menuOpen, setMenuOpen] = useState(false)
  const [collapsed, setCollapsed] = useState(() => localStorage.getItem(SIDEBAR_KEY) === '1')
  const toggleSidebar = () => {
    localStorage.setItem(SIDEBAR_KEY, collapsed ? '0' : '1')
    setCollapsed(!collapsed)
  }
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
      title: tr('Ringkasan', 'Overview'),
      links: [
        { to: '/dashboard', label: 'Dashboard', icon: 'dashboard', show: can('request:view', 'plan:view', 'fleet:view') },
      ],
    },
    {
      title: tr('Manajemen request', 'Request management'),
      links: [
        { to: '/requests/new', label: tr('Request baru', 'New request'), icon: 'filePlus', show: can('request:enter') },
        { to: '/requests', label: tr('Semua request', 'All requests'), icon: 'inbox', end: true, show: can('request:view'),
          // Validators see what waits for them, everyone else the total.
          ...(can('request:validate') ? { count: pendingReview, alert: true } : { count: counts?.total }) },
      ],
    },
    {
      title: tr('Operasi distribusi', 'Distribution operations'),
      links: [
        { to: '/plans/new', label: tr('Rencana distribusi', 'Distribution planning'), icon: 'route', show: can('plan:build') },
        { to: '/plans', label: tr('Daftar rencana', 'Plan list'), icon: 'clipboard', end: true, show: can('plan:view') },
        { to: '/schedule', label: tr('Trip & jadwal', 'Trips & schedule'), icon: 'calendar', show: can('request:view') },
        { to: '/readiness', label: tr('Kesiapan trip', 'Trip readiness'), icon: 'checkCircle', show: can('readiness:view') },
      ],
    },
    {
      title: tr('Manajemen armada', 'Fleet management'),
      links: [
        { to: '/fleet/vehicles', label: tr('Kendaraan', 'Vehicles'), icon: 'truck', show: can('fleet:view') },
        { to: '/fleet/crew', label: tr('Sopir & kru', 'Drivers & crew'), icon: 'users', show: can('fleet:view') },
      ],
    },
    {
      title: tr('Monitoring & laporan', 'Monitoring & reports'),
      links: [
        { to: '/monitoring', label: tr('Pemantauan trip', 'Trip monitoring'), icon: 'activity', show: can('plan:view') },
        { to: '/reports', label: tr('Laporan & analitik', 'Reports & analytics'), icon: 'gauge', show: can('kpi:view') },
      ],
    },
    {
      title: tr('Data master', 'Master data'),
      links: [
        { to: '/customers', label: tr('Customer', 'Customers'), icon: 'package', show: can('customer:view') },
        { to: '/employees', label: tr('Karyawan', 'Employees'), icon: 'user', show: can('employee:view') },
        { to: '/locations', label: tr('Lokasi', 'Locations'), icon: 'mapPin', show: can('location:view') },
      ],
    },
    {
      title: tr('Administrasi', 'Administration'),
      links: [
        { to: '/admin/users', label: tr('Pengguna & peran', 'Users & roles'), icon: 'shield', show: can('admin:users-view') },
        { to: '/integrations/erp', label: tr('Integrasi ERP', 'ERP integration'), icon: 'refresh', show: can('erp:log-view') },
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

  /*
   * Both widths share one markup: icons keep their place and labels only fade, so nothing jumps while the
   * rail slides. Labels stay in the accessibility tree when the rail is narrow.
   */
  const sidebar = (mini) => {
    const fade = `whitespace-nowrap transition-opacity duration-200 motion-reduce:transition-none ${mini ? 'opacity-0' : 'opacity-100 delay-75'}`
    return (
      <div className="flex h-full flex-col overflow-hidden">
        <div className="flex items-center gap-3 px-[17px] py-4">
          <span className="flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-navy-900 text-white">
            <Icon name="truck" className="size-5" />
          </span>
          <div className={`leading-tight ${fade}`}>
            <p className="font-semibold tracking-tight text-navy-900">SIG DMS</p>
            <p className="text-xs text-slate-500">{tr('Manajemen Distribusi', 'Distribution Management')}</p>
          </div>
        </div>

        <nav aria-label={tr('Menu utama', 'Main')} className={`flex-1 space-y-4 overflow-x-hidden overflow-y-auto px-3 py-1 ${mini ? '[scrollbar-width:none]' : '[scrollbar-width:thin]'}`}>
          {groups.map((group) => (
            <div key={group.title}>
              <div className="relative">
                <p className={`nav-section ${fade}`}>{group.title}</p>
                <span aria-hidden="true" className={`absolute inset-x-2 top-1/2 border-t border-line transition-opacity duration-200 motion-reduce:transition-none ${mini ? 'opacity-100' : 'opacity-0'}`} />
              </div>
              <ul className="space-y-0.5">
                {group.links.map((l) => (
                  <li key={l.to}>
                    <NavLink to={l.to} end={l.end} title={mini ? l.label : undefined}
                      className={({ isActive }) => `relative flex items-center gap-3 overflow-hidden rounded-[10px] px-[14px] py-2 text-sm font-medium transition-colors ${
                        isActive ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'}`}>
                      {({ isActive }) => (
                        <>
                          <Icon name={l.icon} className={`size-[18px] shrink-0 ${isActive ? 'text-blue-600' : 'text-slate-400'}`} />
                          <span className={`flex-1 ${fade}`}>{l.label}</span>
                          {l.count != null && l.count > 0 && (
                            <>
                              <span className={`min-w-6 rounded-full px-1.5 py-0.5 text-center text-[11px] font-semibold tabular-nums ${fade} ${
                                l.alert ? 'bg-amber-100 text-amber-800' : isActive ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600'}`}>
                                {l.count}<span className="sr-only">{l.alert ? tr(' menunggu tinjauan', ' awaiting review') : tr(' request', ' requests')}</span>
                              </span>
                              {/* On the narrow rail a dot says "something is waiting"; the number is in the label. */}
                              {l.alert && <span aria-hidden="true" className={`absolute top-1.5 left-7 size-2 rounded-full bg-amber-500 ring-2 ring-white transition-opacity duration-200 motion-reduce:transition-none ${mini ? 'opacity-100' : 'opacity-0'}`} />}
                            </>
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

        <div className="space-y-1 border-t border-line p-3">
          <div className="flex items-center gap-3 px-[5px] py-1" title={mini ? `${user?.name || ''} · ${roles}` : undefined}>
            <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-navy-900 text-sm font-semibold text-white" aria-hidden="true">{initials}</span>
            <div className={`min-w-0 flex-1 leading-tight ${fade}`}>
              <p className="truncate text-sm font-medium text-slate-900">{user?.name}</p>
              <p className="truncate text-xs text-slate-500" title={`${roles} · ${user?.department?.name || ''}`}>{roles}{user?.department?.name ? ` · ${user.department.name}` : ''}</p>
            </div>
          </div>
          <button type="button" onClick={handleLogout} title={mini ? tr('Keluar', 'Sign out') : undefined}
            className="flex w-full items-center gap-3 overflow-hidden rounded-[10px] px-[14px] py-2 text-left text-sm font-medium text-slate-600 transition-colors hover:bg-red-50 hover:text-red-700">
            <Icon name="logout" className="size-[18px] shrink-0" />
            <span className={fade}>{tr('Keluar', 'Sign out')}</span>
          </button>
        </div>
      </div>
    )
  }

  return (
    <div className="min-h-screen" style={{ '--sidebar-width': collapsed ? '4.5rem' : '16rem' }}>
      <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:shadow">{tr('Langsung ke konten', 'Skip to content')}</a>

      <aside className="fixed inset-y-0 left-0 z-30 hidden w-[var(--sidebar-width)] border-r border-line bg-white transition-[width] duration-300 ease-[cubic-bezier(0.4,0,0.2,1)] motion-reduce:transition-none lg:block">{sidebar(collapsed)}</aside>

      <header inert={menuOpen || undefined} className="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-line bg-white/95 px-4 backdrop-blur transition-[margin] duration-300 ease-[cubic-bezier(0.4,0,0.2,1)] motion-reduce:transition-none sm:px-6 lg:ml-[var(--sidebar-width)] lg:px-8">
        <button type="button" onClick={toggleSidebar} className="btn btn-ghost btn-sm -ml-2 hidden lg:inline-flex" aria-expanded={!collapsed}
          aria-label={collapsed ? tr('Perluas sidebar', 'Expand sidebar') : tr('Ciutkan sidebar', 'Collapse sidebar')} title={collapsed ? tr('Perluas sidebar', 'Expand sidebar') : tr('Ciutkan sidebar', 'Collapse sidebar')}>
          <Icon name="chevronLeft" className={`size-5 transition-transform duration-300 motion-reduce:transition-none ${collapsed ? 'rotate-180' : ''}`} />
        </button>
        <button type="button" ref={openerRef} onClick={() => setMenuOpen(true)} className="btn btn-ghost btn-sm lg:hidden" aria-label={tr('Buka menu', 'Open menu')} aria-expanded={menuOpen}>
          <Icon name="menu" className="size-5" />
        </button>
        <nav aria-label={tr('Jejak navigasi', 'Breadcrumb')} className="min-w-0 flex-1">
          <ol className="flex items-center gap-1.5 truncate text-sm">
            <li className="hidden text-slate-500 sm:block">DMS</li>
            {crumbs.map((c, i) => (
              // Phones show only the current page; the full trail from `sm` up.
              <li key={c.label + i} className={`${i < crumbs.length - 1 ? 'hidden sm:flex' : 'flex'} min-w-0 items-center gap-1.5`}>
                <Icon name="chevronRight" className="hidden size-3.5 text-slate-300 sm:block" />
                {c.to && i < crumbs.length - 1
                  ? <Link to={c.to} className="truncate text-slate-500 hover:text-slate-900">{c.label}</Link>
                  : <span aria-current={i === crumbs.length - 1 ? 'page' : undefined} className="truncate font-medium text-slate-900">{c.label}</span>}
              </li>
            ))}
          </ol>
        </nav>
        <LanguageSwitch />
        <NotificationBell />
        <span className="hidden size-8 items-center justify-center rounded-full bg-navy-900 text-xs font-semibold text-white sm:flex" title={`${user?.name || ''} · ${roles}`} aria-hidden="true">{initials}</span>
      </header>

      {menuOpen && (
        <div className="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
          <button type="button" className="absolute inset-0 bg-slate-900/40" aria-label={tr('Tutup menu', 'Close menu')} onClick={() => setMenuOpen(false)} />
          <aside className="absolute inset-y-0 left-0 w-72 max-w-[85vw] bg-white shadow-xl">
            <button type="button" ref={closeRef} onClick={() => setMenuOpen(false)} className="btn btn-ghost btn-sm absolute top-4 right-3" aria-label={tr('Tutup menu', 'Close menu')}>
              <Icon name="x" className="size-5" />
            </button>
            {sidebar(false)}
          </aside>
        </div>
      )}

      <main id="main" inert={menuOpen || undefined} className="transition-[padding] duration-300 ease-[cubic-bezier(0.4,0,0.2,1)] motion-reduce:transition-none lg:pl-[var(--sidebar-width)]">
        <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
          {can('erp:sync') && !location.pathname.startsWith('/integrations/erp') && <ErpBanner />}
          <Suspense fallback={<Loading />}><Outlet /></Suspense>
        </div>
      </main>
    </div>
  )
}
