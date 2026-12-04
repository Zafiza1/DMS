import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { StatusBadge } from '../components/Layout'
import { CARGO_CLASSES } from '../constants'
import { useAuth } from '../auth/AuthContext'

export default function RequestDetail() {
  const { id } = useParams()
  const { hasRole, user } = useAuth()
  const qc = useQueryClient()
  const [note, setNote] = useState('')
  const [action, setAction] = useState('approve')
  const [validation, setValidation] = useState({ decision: 'validate', priority: '' })

  const { data, isLoading, error } = useQuery({
    queryKey: ['request', id],
    queryFn: () => api(`/requests/${id}`),
  })

  const invalidate = () => {
    qc.invalidateQueries({ queryKey: ['request', id] })
    qc.invalidateQueries({ queryKey: ['requests'] })
  }

  const decide = useMutation({
    mutationFn: () => api(`/requests/${id}/decide`, { method: 'POST', body: { action, note } }),
    onSuccess: invalidate,
  })
  const validate = useMutation({
    mutationFn: () => api(`/requests/${id}/validate`, {
      method: 'POST',
      body: { decision: validation.decision, priority: validation.priority || data.data.requestedPriority || data.data.priority, note },
    }),
    onSuccess: invalidate,
  })
  const emergencyApprove = useMutation({
    mutationFn: () => api(`/requests/${id}/emergency-approve`, { method: 'POST', body: { note } }),
    onSuccess: invalidate,
  })
  const submit = useMutation({
    mutationFn: () => api(`/requests/${id}/submit`, { method: 'POST' }),
    onSuccess: invalidate,
  })
  const cancel = useMutation({
    mutationFn: () => api(`/requests/${id}/cancel`, { method: 'POST', body: { note } }),
    onSuccess: invalidate,
  })

  if (isLoading) return <p>Loading…</p>
  if (error) return <p className="text-red-600">{error.message}</p>
  if (!data?.data) return <p>Not found</p>

  const r = data.data
  const isOwn = r.requester?.id === user?.id
  // Dept approval (FR-003) → Distribution validation (FR-007); nobody decides on their own request.
  const canDecide = hasRole('approver', 'admin') && r.status === 'submitted' && !isOwn
  const canValidate = hasRole('planner', 'manager', 'admin') && r.status === 'in_review' && !isOwn
  const canEmergencyApprove = hasRole('manager') && r.isEmergency && ['submitted', 'in_review'].includes(r.status) && !isOwn
  const cargoLabel = Object.fromEntries(CARGO_CLASSES)
  const mutationError = decide.error || validate.error || emergencyApprove.error || submit.error || cancel.error
  // Backend allows editing only while revision is requested; a rejected request can only be resubmitted as-is.
  const canEdit = isOwn && r.status === 'revision'
  const canResubmit = isOwn && ['revision', 'rejected'].includes(r.status)
  const canCancel = (isOwn || hasRole('planner', 'manager', 'admin')) && !['closed', 'cancelled', 'rejected', 'reconciliation'].includes(r.status)

  return (
    <div className="grid grid-cols-3 gap-4">
      <div className="col-span-2 space-y-4">
        <div className="rounded-lg border bg-white p-4">
          <div className="mb-2 flex items-center justify-between">
            <h1 className="font-mono text-lg font-bold">{r.code}</h1>
            <StatusBadge status={r.status} />
          </div>
          <dl className="grid grid-cols-2 gap-x-6 gap-y-1 text-sm">
            <dt className="text-gray-500">Type</dt><dd>{r.type?.code} — {r.type?.name}</dd>
            <dt className="text-gray-500">Requester</dt><dd>{r.requester?.name} ({r.department})</dd>
            <dt className="text-gray-500">Requested priority</dt><dd>{r.requestedPriority || r.priority}{r.isEmergency ? ' · EMERGENCY' : ''}</dd>
            <dt className="text-gray-500">Operational priority</dt><dd>{r.validatedAt ? `${r.priority} (by ${r.validatedBy || 'Distribution'})` : 'Not yet validated by Distribution'}</dd>
            <dt className="text-gray-500">Needed by</dt><dd>{r.neededBy ? new Date(r.neededBy).toLocaleString('id-ID') : '—'}</dd>
            <dt className="text-gray-500">Business ref</dt><dd>{r.businessRef?.type} {r.businessRef?.no || ''}</dd>
            <dt className="text-gray-500">Submitted</dt><dd>{r.submittedAt ? new Date(r.submittedAt).toLocaleString('id-ID') : '—'}</dd>
          </dl>
          {r.description && <p className="mt-3 text-sm">{r.description}</p>}
          {r.specialRequirements && <p className="mt-1 text-sm text-gray-600"><b>Special:</b> {r.specialRequirements}</p>}
          {r.isEmergency && r.emergencyReason && <p className="mt-2 rounded bg-red-50 p-2 text-sm text-red-800"><b>Emergency reason:</b> {r.emergencyReason}</p>}
          {r.decisionNote && <p className="mt-2 rounded bg-yellow-50 p-2 text-sm">Decision note: {r.decisionNote}</p>}
        </div>

        <div className="rounded-lg border bg-white p-4">
          <h2 className="mb-2 font-semibold">Items</h2>
          <table className="w-full text-sm">
            <thead><tr className="text-left text-xs text-gray-500"><th className="py-1">#</th><th>Direction</th><th>Description</th><th>Qty</th><th>UoM</th><th>Cargo class</th></tr></thead>
            <tbody>
              {(r.items || []).map((i) => (
                <tr key={i.id} className="border-t"><td className="py-1">{i.lineNo}</td><td>{i.direction}</td><td>{i.description}</td><td>{i.qty}</td><td>{i.uom}</td><td>{cargoLabel[i.cargoClass] || i.cargoClass}</td></tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="rounded-lg border bg-white p-4">
          <h2 className="mb-2 font-semibold">Locations</h2>
          <ol className="list-decimal space-y-1 pl-5 text-sm">
            {(r.locations || []).map((l) => (
              <li key={l.id}><b>{l.role}:</b> {l.locationName} {l.address && `— ${l.address}`} {l.contactName && `(${l.contactName})`}
                {l.timeWindowStart && <span className="text-gray-500"> · {l.timeWindowStart}–{l.timeWindowEnd || '?'}</span>}</li>
            ))}
          </ol>
        </div>
      </div>

      <div className="space-y-4">
        <div className="rounded-lg border bg-white p-4">
          <h2 className="mb-2 font-semibold">Actions</h2>
          {canEdit && (
            <Link to={`/requests/${r.id}/edit`} className="mb-2 block rounded bg-blue-600 px-3 py-1.5 text-center text-sm text-white">Edit & resubmit</Link>
          )}
          {canResubmit && (
            <button onClick={() => submit.mutate()} className="w-full rounded border px-3 py-1.5 text-sm hover:bg-gray-50">Resubmit without changes</button>
          )}
          {canDecide && (
            <div className="space-y-2">
              <select className="w-full rounded border px-2 py-1.5 text-sm" value={action} onChange={(e) => setAction(e.target.value)}>
                <option value="approve">Approve</option>
                <option value="revision">Request revision</option>
                <option value="reject">Reject</option>
              </select>
              <textarea className="w-full rounded border px-2 py-1.5 text-sm" rows={2} placeholder="Note (optional)" value={note} onChange={(e) => setNote(e.target.value)} />
              <button onClick={() => decide.mutate()} disabled={decide.isPending}
                className="w-full rounded bg-green-600 px-3 py-1.5 text-sm text-white hover:bg-green-700 disabled:opacity-50">
                {decide.isPending ? '…' : 'Submit decision'}
              </button>
            </div>
          )}
          {canValidate && (
            <div className="space-y-2">
              <p className="text-xs text-gray-500">Distribution validation — requester asked for <b>{r.requestedPriority}</b>.</p>
              <select aria-label="Validation decision" className="w-full rounded border px-2 py-1.5 text-sm" value={validation.decision}
                onChange={(e) => setValidation((v) => ({ ...v, decision: e.target.value }))}>
                <option value="validate">Validate</option>
                <option value="revision">Request revision</option>
                <option value="reject">Reject</option>
              </select>
              {validation.decision === 'validate' && (
                <select aria-label="Operational priority" className="w-full rounded border px-2 py-1.5 text-sm"
                  value={validation.priority || r.requestedPriority || r.priority}
                  onChange={(e) => setValidation((v) => ({ ...v, priority: e.target.value }))}>
                  {['low', 'normal', 'high', 'urgent'].map((p) => <option key={p} value={p}>Operational priority: {p}</option>)}
                </select>
              )}
              <textarea className="w-full rounded border px-2 py-1.5 text-sm" rows={2}
                placeholder={validation.decision === 'validate' ? 'Note (optional)' : 'Reason (required)'}
                value={note} onChange={(e) => setNote(e.target.value)} />
              <button onClick={() => validate.mutate()} disabled={validate.isPending}
                className="w-full rounded bg-green-600 px-3 py-1.5 text-sm text-white hover:bg-green-700 disabled:opacity-50">
                {validate.isPending ? '…' : 'Submit validation'}
              </button>
            </div>
          )}
          {canEmergencyApprove && (
            <button onClick={() => { if (confirm('Emergency-approve this request (skips normal approval)?')) emergencyApprove.mutate() }}
              disabled={emergencyApprove.isPending}
              className="mt-2 w-full rounded bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700 disabled:opacity-50">
              Emergency approve
            </button>
          )}
          {mutationError && <p className="mt-2 text-xs text-red-600">{mutationError.message}</p>}
          {canCancel && (
            <button onClick={() => { if (confirm('Cancel this request?')) cancel.mutate() }}
              className="mt-2 w-full rounded border border-red-300 px-3 py-1.5 text-sm text-red-600 hover:bg-red-50">
              Cancel request
            </button>
          )}
        </div>

        <div className="rounded-lg border bg-white p-4">
          <h2 className="mb-2 font-semibold">Approval trail</h2>
          <ul className="space-y-2 text-sm">
            {(r.approvals || []).map((a) => (
              <li key={a.id} className="border-l-2 border-gray-200 pl-2">
                <b>{a.action}</b> by {a.approver?.name}
                <div className="text-xs text-gray-500">{a.decidedAt ? new Date(a.decidedAt).toLocaleString('id-ID') : ''}</div>
                {a.note && <div className="text-xs text-gray-600">{a.note}</div>}
              </li>
            ))}
            {(r.approvals || []).length === 0 && <li className="text-gray-400">No decisions yet</li>}
          </ul>
        </div>
      </div>
    </div>
  )
}
