import { Link } from 'react-router-dom'
import SyncStatus from '../components/SyncStatus.jsx'

/** Placeholder for SCR-20 (T-083). */
export default function TripsPage({ session, sync }) {
  return (
    <section className="space-y-3">
      <h1 className="text-xl font-semibold">Perjalanan</h1>
      <SyncStatus sync={sync} />
      <p className="text-sm text-gray-600">Halo, {session.user?.name}. Daftar perjalanan segera hadir.</p>
      {session.mustChangePassword && <p role="alert" className="text-sm text-amber-700">Anda harus mengganti kata sandi sebelum memakai data perjalanan.</p>}
      <Link className="text-blue-700 underline" to="/queue">Antrean</Link>
    </section>
  )
}
