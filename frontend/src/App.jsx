import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth/AuthContext'
import { Layout } from './components/Layout'
import { Loading } from './components/ui'
import Login from './pages/Login'

// Pages load on demand (one chunk each): the first load fetches only the shell and the opened page.
const AdminUserDetail = lazy(() => import('./pages/AdminUserDetail'))
const AdminUsers = lazy(() => import('./pages/AdminUsers'))
const ChangePassword = lazy(() => import('./pages/ChangePassword'))
const ErpConnection = lazy(() => import('./pages/ErpConnection'))
const ErpSync = lazy(() => import('./pages/ErpSync'))
const FleetCrew = lazy(() => import('./pages/FleetCrew'))
const FleetCrewDetail = lazy(() => import('./pages/FleetCrewDetail'))
const FleetCrewForm = lazy(() => import('./pages/FleetCrewForm'))
const FleetVehicleDetail = lazy(() => import('./pages/FleetVehicleDetail'))
const FleetVehicleForm = lazy(() => import('./pages/FleetVehicleForm'))
const FleetVehicles = lazy(() => import('./pages/FleetVehicles'))
const LocationDetail = lazy(() => import('./pages/LocationDetail'))
const Locations = lazy(() => import('./pages/Locations'))
const Readiness = lazy(() => import('./pages/Readiness'))
const ReadinessTrip = lazy(() => import('./pages/ReadinessTrip'))
const ScheduleBoard = lazy(() => import('./pages/ScheduleBoard'))
const PlanBuilder = lazy(() => import('./pages/PlanBuilder'))
const PlanDetail = lazy(() => import('./pages/PlanDetail'))
const PlanList = lazy(() => import('./pages/PlanList'))
const RequestDetail = lazy(() => import('./pages/RequestDetail'))
const RequestForm = lazy(() => import('./pages/RequestForm'))
const RequestHistory = lazy(() => import('./pages/RequestHistory'))
const Guide = lazy(() => import('./pages/Guide'))
const WorkOrders = lazy(() => import('./pages/WorkOrders'))
const WorkOrder = lazy(() => import('./pages/WorkOrder'))
const Attendance = lazy(() => import('./pages/Attendance'))
const Requests = lazy(() => import('./pages/Requests'))
const Dashboard = lazy(() => import('./pages/Dashboard'))
const MasterList = lazy(() => import('./pages/MasterList'))
const MasterRecord = lazy(() => import('./pages/MasterRecord'))
const Monitoring = lazy(() => import('./pages/Monitoring'))
const Reports = lazy(() => import('./pages/Reports'))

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
  if (can('request:validate')) return <Navigate to="/requests?tab=pending" replace />
  if (can('request:enter', 'request:view')) return <Navigate to="/requests" replace />
  if (can('admin:users-view')) return <Navigate to="/admin/users" replace />
  if (can('fleet:view')) return <Navigate to="/fleet/vehicles" replace />
  return <Navigate to="/requests" replace />
}

export default function App() {
  return (
    <Suspense fallback={<div className="flex min-h-screen items-center justify-center"><Loading /></div>}>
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
          {/* The queue is part of "Semua request" since 2026-12-23; old links keep working. */}
          <Route path="/queue" element={<Navigate to="/requests?tab=pending" replace />} />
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
          <Route path="/guide" element={<Guide />} />
          <Route path="/work-orders" element={<WorkOrders />} />
          <Route path="/work-orders/:id" element={<WorkOrder />} />
          <Route path="/attendance" element={<Attendance />} />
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
          {['customers', 'employees'].map((kind) => (
            <Route key={kind} path={`/${kind}`}>
              <Route index element={<MasterList key={kind} kind={kind} />} />
              <Route path="new" element={<MasterRecord key={kind} kind={kind} />} />
              <Route path=":id" element={<MasterRecord key={kind} kind={kind} />} />
            </Route>
          ))}
          <Route path="/requests/history" element={<RequestHistory />} />
          <Route path="/requests/new" element={<RequestForm />} />
          <Route path="/requests/:id" element={<RequestDetail />} />
          <Route path="/requests/:id/edit" element={<RequestForm />} />
        </Route>
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </Suspense>
  )
}
