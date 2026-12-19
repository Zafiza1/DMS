import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth/AuthContext'
import { Layout } from './components/Layout'
import { Loading } from './components/ui'
import AdminUserDetail from './pages/AdminUserDetail'
import AdminUsers from './pages/AdminUsers'
import ChangePassword from './pages/ChangePassword'
import ErpConnection from './pages/ErpConnection'
import ErpSync from './pages/ErpSync'
import FleetCrew from './pages/FleetCrew'
import FleetCrewDetail from './pages/FleetCrewDetail'
import FleetCrewForm from './pages/FleetCrewForm'
import FleetVehicleDetail from './pages/FleetVehicleDetail'
import FleetVehicleForm from './pages/FleetVehicleForm'
import FleetVehicles from './pages/FleetVehicles'
import LocationDetail from './pages/LocationDetail'
import Locations from './pages/Locations'
import Readiness from './pages/Readiness'
import ReadinessTrip from './pages/ReadinessTrip'
import ScheduleBoard from './pages/ScheduleBoard'
import Login from './pages/Login'
import PlanBuilder from './pages/PlanBuilder'
import PlanDetail from './pages/PlanDetail'
import PlanList from './pages/PlanList'
import Queue from './pages/Queue'
import RequestDetail from './pages/RequestDetail'
import RequestForm from './pages/RequestForm'
import Requests from './pages/Requests'
import Dashboard from './pages/Dashboard'
import Monitoring from './pages/Monitoring'
import Reports from './pages/Reports'

function Protected({ children, passwordScreen = false }) {
  const { user, loading } = useAuth()
  if (loading) return <div className="flex min-h-screen items-center justify-center"><Loading /></div>
  if (!user) return <Navigate to="/login" replace />
  // APR-0012: a user with a temporary password may only change it; the server answers 403 PASSWORD_CHANGE_REQUIRED elsewhere.
  if (user.mustChangePassword && !passwordScreen) return <Navigate to="/change-password" replace />
  return children
}

/** The admin screens are for Super Admin and Manager (the server decides; this only avoids dead-end pages). */
function AdminOnly({ children }) {
  const { can } = useAuth()
  if (!can('admin:users-view')) return <Navigate to="/" replace />
  return children
}

/** Screens behind one permission: avoids a dead-end page; the server still decides (T-081 ERP screens). */
function RequirePermission({ permission, children }) {
  const { can } = useAuth()
  if (!can(permission)) return <Navigate to="/" replace />
  return children
}

/** Each user starts on the screen their permissions point to (APR-0018). */
function Home() {
  const { can } = useAuth()
  if (can('request:view', 'plan:view', 'fleet:view')) return <Navigate to="/dashboard" replace />
  if (can('plan:approve')) return <Navigate to="/plans" replace />
  if (can('request:validate')) return <Navigate to="/queue" replace />
  if (can('request:enter', 'request:view')) return <Navigate to="/requests" replace />
  if (can('admin:users-view')) return <Navigate to="/admin/users" replace />
  if (can('fleet:view')) return <Navigate to="/fleet/vehicles" replace />
  return <Navigate to="/requests" replace />
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route path="/change-password" element={<Protected passwordScreen><ChangePassword /></Protected>} />
      <Route element={<Protected><Layout /></Protected>}>
        <Route path="/admin" element={<Navigate to="/admin/users" replace />} />
        <Route path="/admin/users" element={<AdminOnly><AdminUsers /></AdminOnly>} />
        <Route path="/admin/users/:id" element={<AdminOnly><AdminUserDetail /></AdminOnly>} />
        <Route path="/" element={<Home />} />
        <Route path="/dashboard" element={<Dashboard />} />
        <Route path="/requests" element={<Requests />} />
        <Route path="/queue" element={<Queue />} />
        <Route path="/plans" element={<PlanList />} />
        <Route path="/plans/new" element={<PlanBuilder />} />
        <Route path="/plans/:id" element={<PlanDetail />} />
        <Route path="/plans/:id/edit" element={<PlanBuilder />} />
        <Route path="/fleet" element={<Navigate to="/fleet/vehicles" replace />} />
        <Route path="/fleet/vehicles" element={<FleetVehicles />} />
        <Route path="/fleet/vehicles/new" element={<FleetVehicleForm />} />
        <Route path="/fleet/vehicles/:id" element={<FleetVehicleDetail />} />
        <Route path="/fleet/vehicles/:id/edit" element={<FleetVehicleForm />} />
        <Route path="/fleet/crew" element={<FleetCrew />} />
        <Route path="/fleet/crew/new" element={<FleetCrewForm />} />
        <Route path="/fleet/crew/:id" element={<FleetCrewDetail />} />
        <Route path="/fleet/crew/:id/edit" element={<FleetCrewForm />} />
        <Route path="/schedule" element={<ScheduleBoard />} />
        <Route path="/readiness" element={<Readiness />} />
        <Route path="/readiness/trips/:tripId" element={<ReadinessTrip />} />
        <Route path="/monitoring" element={<Monitoring />} />
        <Route path="/reports" element={<Reports />} />
        <Route path="/integrations/erp" element={<RequirePermission permission="erp:log-view"><ErpSync /></RequirePermission>} />
        <Route path="/integrations/erp/connection" element={<RequirePermission permission="erp:connection"><ErpConnection /></RequirePermission>} />
        <Route path="/locations" element={<Locations />} />
        <Route path="/locations/new" element={<LocationDetail />} />
        <Route path="/locations/:id" element={<LocationDetail />} />
        <Route path="/requests/new" element={<RequestForm />} />
        <Route path="/requests/:id" element={<RequestDetail />} />
        <Route path="/requests/:id/edit" element={<RequestForm />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
