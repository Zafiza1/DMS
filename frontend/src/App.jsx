import { Link, Navigate, Route, Routes, useSearchParams } from 'react-router-dom'
import { useAuth } from './auth/AuthContext'
import { Layout } from './components/Layout'
import FleetCrew from './pages/FleetCrew'
import FleetCrewForm from './pages/FleetCrewForm'
import FleetVehicleForm from './pages/FleetVehicleForm'
import FleetVehicles from './pages/FleetVehicles'
import Login from './pages/Login'
import Queue from './pages/Queue'
import RequestDetail from './pages/RequestDetail'
import RequestForm from './pages/RequestForm'
import Requests from './pages/Requests'

function Protected({ children }) {
  const { user, loading } = useAuth()
  if (loading) return <div className="flex min-h-screen items-center justify-center">Loading…</div>
  if (!user) return <Navigate to="/login" replace />
  return children
}

/** Hand-off target of the queue's Plan action until the Plan Builder (SCR-03, T-032) exists. */
function PlanBuilderPending() {
  const [params] = useSearchParams()
  const ids = (params.get('requests') || '').split(',').filter(Boolean)
  return (
    <div className="rounded-lg border bg-white p-6">
      <h1 className="mb-2 text-xl font-bold">Plan Builder</h1>
      <p className="text-sm text-gray-600">The Plan Builder arrives with T-032. {ids.length} request(s) were preselected from the queue.</p>
      <Link to="/queue" className="mt-4 inline-block text-sm text-blue-600 hover:underline">← Back to queue</Link>
    </div>
  )
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route element={<Protected><Layout /></Protected>}>
        <Route path="/" element={<Navigate to="/requests" replace />} />
        <Route path="/requests" element={<Requests />} />
        <Route path="/queue" element={<Queue />} />
        <Route path="/plans/new" element={<PlanBuilderPending />} />
        <Route path="/fleet" element={<Navigate to="/fleet/vehicles" replace />} />
        <Route path="/fleet/vehicles" element={<FleetVehicles />} />
        <Route path="/fleet/vehicles/new" element={<FleetVehicleForm />} />
        <Route path="/fleet/vehicles/:id" element={<FleetVehicleForm />} />
        <Route path="/fleet/crew" element={<FleetCrew />} />
        <Route path="/fleet/crew/new" element={<FleetCrewForm />} />
        <Route path="/fleet/crew/:id" element={<FleetCrewForm />} />
        <Route path="/requests/new" element={<RequestForm />} />
        <Route path="/requests/:id" element={<RequestDetail />} />
        <Route path="/requests/:id/edit" element={<RequestForm />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
