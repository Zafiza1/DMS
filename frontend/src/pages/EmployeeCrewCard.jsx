import { Link } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'
import { Badge, Card } from '../components/ui'
import { tr } from '../i18n'
import CrewType from './CrewType'
import { FLEET_MAINTAINERS, documentStatus } from './FleetModel'

/** The driver or helper side of an employee: SIM, KTP, login and leave live on the crew page, behind its own rights. */
export default function EmployeeCrewCard({ employee }) {
  const { can } = useAuth()
  const { crew } = employee
  if (crew === undefined) return null // no right to see the fleet
  const licence = crew && documentStatus(crew.licenseStatus)
  const make = (role, label) => <Link to={`/fleet/crew/new?employee=${employee.id}&role=${role}`} className="btn btn-secondary">{label}</Link>

  return (
    <Card title={tr('Tugas di pengiriman', 'Delivery role')} className="mt-3">
      <div className="flex flex-wrap items-center gap-3 text-sm">
        <CrewType crew={crew} />
        {crew?.licenseMissing && <Badge tone="red" dot>{tr('SIM belum diisi', 'Licence not entered')}</Badge>}
        {crew && !crew.licenseMissing && <Badge tone={licence.tone} dot>SIM: {licence.label}</Badge>}
        {crew && <Link to={`/fleet/crew/${crew.id}`} className="btn btn-secondary">{tr('SIM, KTP & cuti', 'Licence, ID & leave')}</Link>}
        {!crew && employee.isActive && can(...FLEET_MAINTAINERS) && <>{make('driver', tr('Jadikan sopir', 'Make driver'))}{make('helper', tr('Jadikan kernet', 'Make helper'))}</>}
      </div>
    </Card>
  )
}
