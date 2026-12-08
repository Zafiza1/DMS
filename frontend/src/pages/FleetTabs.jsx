import { NavLink } from 'react-router-dom'
import Icon from '../components/Icon'
import { PageHeader } from '../components/ui'

/** Header and tabs shared by the fleet list screens (UI-UX `/fleet`). */
export default function FleetTabs({ action }) {
  const tab = ({ isActive }) => `inline-flex items-center gap-2 border-b-2 px-1 pb-3 text-sm font-medium transition-colors ${
    isActive ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800'}`

  return (
    <PageHeader
      title="Fleet"
      description="Vehicles and people available for distribution trips. Planners pick from these when they assign a trip."
      actions={action}
    >
      <nav aria-label="Fleet sections" className="mt-5 flex gap-6 border-b border-slate-200">
        <NavLink to="/fleet/vehicles" className={tab}><Icon name="truck" />Vehicles</NavLink>
        <NavLink to="/fleet/crew" className={tab}><Icon name="users" />Drivers &amp; crew</NavLink>
      </nav>
    </PageHeader>
  )
}
