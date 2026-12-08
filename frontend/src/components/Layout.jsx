import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'

const STATUS_COLORS = {
  submitted: 'bg-blue-100 text-blue-800',
  in_review: 'bg-indigo-100 text-indigo-800',
  validated: 'bg-green-100 text-green-800',
  revision: 'bg-yellow-100 text-yellow-800',
  rejected: 'bg-red-100 text-red-800',
  planned: 'bg-purple-100 text-purple-800',
  in_progress: 'bg-cyan-100 text-cyan-800',
  reconciliation: 'bg-orange-100 text-orange-800',
  closed: 'bg-gray-200 text-gray-700',
  cancelled: 'bg-gray-200 text-gray-500',
}

export function StatusBadge({ status }) {
  return (
    <span className={`inline-block rounded px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[status] || 'bg-gray-100'}`}>
      {status?.replace('_', ' ')}
    </span>
  )
}

export function Layout() {
  const { user, logout, hasRole } = useAuth()
  const navigate = useNavigate()

  const links = [
    { to: '/requests/new', label: 'New Request' },
    { to: '/requests', label: 'My Requests' },
    { to: '/queue', label: 'Queue', show: hasRole('approver', 'planner', 'admin', 'manager') },
    { to: '/plans', label: 'Plans', show: hasRole('planner', 'manager', 'admin', 'auditor', 'fleet_coordinator', 'warehouse') },
    { to: '/fleet', label: 'Fleet', show: hasRole('fleet_coordinator', 'admin', 'planner', 'manager', 'auditor') },
  ].filter((l) => l.show !== false)

  const handleLogout = async () => {
    await logout()
    navigate('/login')
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <header className="border-b bg-white">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
          <div className="flex items-center gap-6">
            <span className="text-lg font-bold text-blue-700">DMS</span>
            <nav className="flex gap-4 text-sm">
              {links.map((l) => (
                <NavLink key={l.to} to={l.to}
                  className={({ isActive }) => `rounded px-2 py-1 ${isActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-100'}`}>
                  {l.label}
                </NavLink>
              ))}
            </nav>
          </div>
          <div className="flex items-center gap-3 text-sm text-gray-600">
            <span>{user?.name} <span className="text-gray-400">({user?.department?.name})</span></span>
            <button onClick={handleLogout} className="rounded border px-2 py-1 hover:bg-gray-100">Logout</button>
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-6">
        <Outlet />
      </main>
    </div>
  )
}
