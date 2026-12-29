import { NavLink } from 'react-router-dom'
import Icon from '../components/Icon'
import { PageHeader } from '../components/ui'
import { tr } from '../i18n'

/** Header and tabs shared by the fleet list screens (UI-UX `/fleet`). */
export default function FleetTabs({ action }) {
  const tab = ({ isActive }) => `inline-flex items-center gap-2 border-b-2 px-1 pb-3 text-sm font-medium transition-colors ${
    isActive ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800'}`

  return (
    <PageHeader
      title={tr('Armada', 'Fleet')}
      description={tr('Kendaraan dan orang yang tersedia untuk perjalanan distribusi. Perencana memilih dari sini saat menugaskan perjalanan.', 'Vehicles and people available for distribution trips. Planners pick from these when they assign a trip.')}
      actions={action}
    >
      <nav aria-label={tr('Bagian armada', 'Fleet sections')} className="mt-3 flex gap-3 border-b border-slate-200">
        <NavLink to="/fleet/vehicles" className={tab}><Icon name="truck" />{tr('Kendaraan', 'Vehicles')}</NavLink>
        <NavLink to="/fleet/crew" className={tab}><Icon name="users" />{tr('Sopir & kru', 'Drivers & crew')}</NavLink>
      </nav>
    </PageHeader>
  )
}
