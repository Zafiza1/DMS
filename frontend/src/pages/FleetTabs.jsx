import { NavLink } from 'react-router-dom'

/** Header and tabs shared by the fleet screens (UI-UX `/fleet`). */
export default function FleetTabs({ action }) {
  const tab = ({ isActive }) => `rounded-t px-3 py-1.5 text-sm ${isActive ? 'border border-b-white bg-white font-semibold text-blue-700' : 'text-gray-600 hover:text-gray-900'}`

  return (
    <div className="mb-4">
      <div className="mb-3 flex items-center justify-between gap-3">
        <h1 className="text-xl font-bold">Fleet</h1>
        {action}
      </div>
      <nav aria-label="Fleet sections" className="-mb-px flex gap-1 border-b">
        <NavLink to="/fleet/vehicles" className={tab}>Vehicles</NavLink>
        <NavLink to="/fleet/crew" className={tab}>Drivers &amp; crew</NavLink>
      </nav>
    </div>
  )
}
