import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { StatusBadge } from '../components/Layout'

export default function Requests({ queue = false }) {
  const { data, isLoading, error } = useQuery({
    queryKey: ['requests', queue ? 'queue' : 'mine'],
    queryFn: () => api(`/requests?limit=50${queue ? '&status=submitted,in_review,validated' : ''}`),
  })

  if (isLoading) return <p className="text-gray-500">Loading…</p>
  if (error) return <p className="text-red-600">{error.message}</p>

  const items = data?.data || []

  return (
    <div>
      <div className="mb-4 flex items-center justify-between">
        <h1 className="text-xl font-bold">{queue ? 'Distribution Queue' : 'My Requests'}</h1>
        {!queue && <Link to="/requests/new" className="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">+ New Request</Link>}
      </div>
      <div className="overflow-hidden rounded-lg border bg-white">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
            <tr>
              <th className="px-3 py-2">Code</th>
              <th className="px-3 py-2">Type</th>
              <th className="px-3 py-2">Requester</th>
              <th className="px-3 py-2">Priority</th>
              <th className="px-3 py-2">Needed by</th>
              <th className="px-3 py-2">Status</th>
            </tr>
          </thead>
          <tbody>
            {items.length === 0 && (
              <tr><td colSpan={6} className="px-3 py-6 text-center text-gray-400">No requests</td></tr>
            )}
            {items.map((r) => (
              <tr key={r.id} className="border-t hover:bg-gray-50">
                <td className="px-3 py-2 font-mono">
                  <Link to={`/requests/${r.id}`} className="text-blue-600 hover:underline">{r.code}</Link>
                </td>
                <td className="px-3 py-2">{r.type?.code}</td>
                <td className="px-3 py-2">{r.requester?.name}</td>
                <td className="px-3 py-2">
                  <span className={r.priority === 'urgent' ? 'font-bold text-red-600' : ''}>{r.priority}</span>
                  {r.isEmergency && <span className="ml-1 rounded bg-red-100 px-1 text-xs text-red-700">EMG</span>}
                </td>
                <td className="px-3 py-2">{r.neededBy ? new Date(r.neededBy).toLocaleString('id-ID') : '—'}</td>
                <td className="px-3 py-2"><StatusBadge status={r.status} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}
