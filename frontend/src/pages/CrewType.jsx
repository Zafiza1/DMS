import { Badge } from '../components/ui'
import { tr } from '../i18n'
import { CREW_ROLES } from './FleetModel'

/** What someone is in DMS: driver, helper or ordinary staff. */
export default function CrewType({ crew }) {
  if (!crew) return <Badge tone="gray">{tr('Karyawan', 'Staff')}</Badge>
  const label = Object.fromEntries(CREW_ROLES)[crew.role] || crew.role
  return <Badge tone={crew.isActive ? 'blue' : 'gray'}>{crew.isActive ? label : tr(`${label} (nonaktif)`, `${label} (inactive)`)}</Badge>
}
