import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Card, Details, Loading, PageHeader, PriorityBadge, StatusBadge, Steps } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { formatDateTime } from '../format'
import { APPROVAL_ACTIONS, DIRECTIONS, LOCATION_ROLES, PRIORITY, REQUEST_NEXT, pick, priority as priorityInfo } from '../labels'

const STEPS = [
  { key: 'submitted', label: 'Submitted' },
  { key: 'dept', label: 'Department approval' },
  { key: 'review', label: 'Distribution review' },
  { key: 'planning', label: 'Planning' },
  { key: 'delivery', label: 'Delivery' },
  { key: 'closing', label: 'Closed' },
]

/** Where the request stands in the flow, for the progress tracker. */
function progressOf(r) {
  const deptApproved = (r.approvals || []).some((a) => ['approve', 'emergency_approve', 'validate'].includes(a.action))
  const stoppedAt = deptApproved ? 'review' : 'dept'
  switch (r.status) {
    case 'draft': return { current: 'submitted' }
    case 'submitted': return { current: 'dept' }
    case 'in_review': return { current: 'review' }
    case 'validated': return { current: 'planning' }
    case 'planned':
    case 'in_progress': return { current: 'delivery' }
    case 'reconciliation': return { current: 'closing' }
    case 'closed': return { complete: true }
    case 'revision': return { current: stoppedAt, stopped: 'Needs revision' }
    case 'rejected': return { current: stoppedAt, stopped: 'Rejected' }
    case 'cancelled': return { current: stoppedAt, stopped: 'Cancelled' }
    default: return { current: 'submitted' }
  }
}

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
    setNote('')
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

  if (isLoading) return <Loading />
  if (error) {
    return <Alert tone="error" title={error.status === 404 ? 'Request not found' : 'Could not load the request'}>{error.status === 404 ? 'It may have been removed, or the link is wrong.' : error.message}</Alert>
  }
  if (!data?.data) return <Alert tone="error">Request not found.</Alert>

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
  const hasActions = canEdit || canResubmit || canDecide || canValidate || canEmergencyApprove || canCancel
  const progress = progressOf(r)
  const next = nextStep(r, { isOwn, canDecide, canValidate, canEdit })

  return (
    <div>
      <PageHeader
        back={{ to: isOwn ? '/requests' : '/queue', label: isOwn ? 'My requests' : 'Request queue' }}
        title={<span className="font-mono">{r.code}</span>}
        meta={<><StatusBadge status={r.status} /><PriorityBadge priority={r.priority} emergency={r.isEmergency} emergencyReason={r.emergencyReason} /></>}
        description={`${r.type?.name || r.type?.code || 'Request'} · requested by ${r.requester?.name || '—'} (${r.department || '—'})`}
      />

      <Card className="mb-6" bodyClassName="px-4 py-5 sm:px-6">
        <Steps steps={STEPS} {...progress} label="Request progress" />
        {next && (
          <div className={`mt-5 flex gap-3 rounded-lg px-4 py-3 text-sm ${next.you ? 'bg-blue-50 text-blue-900' : 'bg-slate-50 text-slate-700'}`}>
            <Icon name={next.you ? 'arrowRight' : 'clock'} className={`mt-0.5 size-4 ${next.you ? 'text-blue-600' : 'text-slate-400'}`} />
            <p><span className="font-semibold">{next.you ? 'Your turn: ' : 'Next step: '}</span>{next.text}</p>
          </div>
        )}
      </Card>

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="min-w-0 space-y-6 lg:col-span-2">
          <Card title="Request details">
            <Details items={[
              ['Needed by', formatDateTime(r.neededBy)],
              ['Submitted', formatDateTime(r.submittedAt)],
              ['Requested priority', priorityInfo(r.requestedPriority || r.priority).label],
              ['Operational priority', r.validatedAt ? `${priorityInfo(r.priority).label} — set by ${r.validatedBy || 'Distribution'}` : 'Set by Distribution during review'],
              ['Reference', r.businessRef?.type || r.businessRef?.no ? `${r.businessRef?.type || ''} ${r.businessRef?.no || ''}`.trim() : '—'],
              r.description && ['Description', r.description, true],
              r.specialRequirements && ['Special requirements', r.specialRequirements, true],
            ]} />
            {r.isEmergency && r.emergencyReason && <Alert tone="error" role="note" title="Emergency reason" className="mt-5">{r.emergencyReason}</Alert>}
            {r.decisionNote && <Alert tone="warning" title="Note from the reviewer" className="mt-5">{r.decisionNote}</Alert>}
          </Card>

          <Card title="Cargo" bodyClassName="">
            <div className="relative overflow-x-auto">
              <table className="table">
                <caption className="sr-only">Cargo lines</caption>
                <thead><tr><th scope="col">#</th><th scope="col">Description</th><th scope="col" className="text-right">Quantity</th><th scope="col" className="text-right">Weight</th><th scope="col">Direction</th><th scope="col">Cargo class</th></tr></thead>
                <tbody>
                  {(r.items || []).map((i) => (
                    <tr key={i.id}>
                      <td className="text-slate-400">{i.lineNo}</td>
                      <td className="font-medium text-slate-800">{i.description}</td>
                      <td className="text-right whitespace-nowrap">{i.qty ?? '—'} <span className="text-slate-500">{i.uom}</span></td>
                      <td className="text-right whitespace-nowrap">{i.weightKg != null ? `${Number(i.weightKg)} kg` : <span className="text-amber-700" title="The planner needs the weight to choose a vehicle">not given</span>}</td>
                      <td className="text-slate-600">{pick(DIRECTIONS, i.direction)}</td>
                      <td className="text-slate-600">{cargoLabel[i.cargoClass] || i.cargoClass}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Card>

          <Card title="Route">
            <ol className="relative space-y-5 border-l-2 border-dashed border-slate-200 pl-6">
              {(r.locations || []).map((l, i) => (
                <li key={l.id} className="relative">
                  <span className="absolute top-0 -left-[33px] flex size-6 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white">{i + 1}</span>
                  <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">{pick(LOCATION_ROLES, l.role)}</p>
                  <p className="font-medium text-slate-900">{l.locationName}</p>
                  {l.address && <p className="text-sm text-slate-600">{l.address}</p>}
                  <p className="mt-0.5 flex flex-wrap gap-x-4 text-xs text-slate-500">
                    {l.contactName && <span><Icon name="user" className="mr-1 inline size-3.5" />{l.contactName}{l.contactPhone && ` · ${l.contactPhone}`}</span>}
                    {l.timeWindowStart && <span><Icon name="clock" className="mr-1 inline size-3.5" />Open {l.timeWindowStart}–{l.timeWindowEnd || '?'}</span>}
                  </p>
                </li>
              ))}
            </ol>
          </Card>
        </div>

        <div className="space-y-6">
          {hasActions && (
            <Card title="Actions" description={canDecide ? 'You approve on behalf of the department.' : canValidate ? 'Check the request and set the operational priority.' : undefined}>
              <div className="space-y-4">
                {canEdit && (
                  <Link to={`/requests/${r.id}/edit`} className="btn btn-primary w-full"><Icon name="pencil" />Edit and resubmit</Link>
                )}
                {canResubmit && (
                  <button type="button" onClick={() => submit.mutate()} disabled={submit.isPending} className="btn btn-secondary w-full">
                    <Icon name="send" />{submit.isPending ? 'Resubmitting…' : 'Resubmit without changes'}
                  </button>
                )}
                {canDecide && (
                  <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); decide.mutate() }}>
                    <fieldset>
                      <legend className="field-label">Your decision</legend>
                      <div className="space-y-2">
                        {[['approve', 'Approve', 'Send to Distribution for review.'], ['revision', 'Request revision', 'Send back to the requester to correct.'], ['reject', 'Reject', 'This request will not go ahead.']].map(([v, l, h]) => (
                          <label key={v} className={`flex items-start gap-2 rounded-lg border p-2.5 text-sm ${action === v ? 'border-blue-500 bg-blue-50' : 'border-slate-200'}`}>
                            <input type="radio" name="decision" value={v} checked={action === v} onChange={() => setAction(v)} className="mt-0.5" />
                            <span><span className="font-medium">{l}</span><span className="block text-xs text-slate-500">{h}</span></span>
                          </label>
                        ))}
                      </div>
                    </fieldset>
                    <div>
                      <label htmlFor="decide-note" className="field-label">Note {action === 'approve' ? '(optional)' : '(tell the requester why)'}</label>
                      <textarea id="decide-note" className="input" rows={2} value={note} onChange={(e) => setNote(e.target.value)} />
                    </div>
                    <button type="submit" disabled={decide.isPending} className={`btn w-full ${action === 'approve' ? 'btn-success' : action === 'reject' ? 'btn-danger' : 'btn-primary'}`}>
                      {decide.isPending ? 'Saving…' : 'Confirm decision'}
                    </button>
                  </form>
                )}
                {canValidate && (
                  <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); validate.mutate() }}>
                    <p className="text-sm text-slate-600">The requester asked for <b>{priorityInfo(r.requestedPriority).label}</b> priority.</p>
                    <div>
                      <label htmlFor="validation-decision" className="field-label">Decision</label>
                      <select id="validation-decision" aria-label="Validation decision" className="input" value={validation.decision}
                        onChange={(e) => setValidation((v) => ({ ...v, decision: e.target.value }))}>
                        <option value="validate">Validate — ready to plan</option>
                        <option value="revision">Request revision</option>
                        <option value="reject">Reject</option>
                      </select>
                    </div>
                    {validation.decision === 'validate' && (
                      <div>
                        <label htmlFor="operational-priority" className="field-label">Operational priority</label>
                        <select id="operational-priority" aria-label="Operational priority" className="input"
                          value={validation.priority || r.requestedPriority || r.priority}
                          onChange={(e) => setValidation((v) => ({ ...v, priority: e.target.value }))}>
                          {['low', 'normal', 'high', 'urgent'].map((p) => <option key={p} value={p}>{PRIORITY[p].label}</option>)}
                        </select>
                        <p className="field-hint">Decides the order in the planning queue.</p>
                      </div>
                    )}
                    <div>
                      <label htmlFor="validate-note" className="field-label">{validation.decision === 'validate' ? 'Note (optional)' : 'Reason (required)'}</label>
                      <textarea id="validate-note" className="input" rows={2} required={validation.decision !== 'validate'} minLength={validation.decision !== 'validate' ? 5 : undefined} value={note} onChange={(e) => setNote(e.target.value)} />
                    </div>
                    <button type="submit" disabled={validate.isPending} className={`btn w-full ${validation.decision === 'validate' ? 'btn-success' : validation.decision === 'reject' ? 'btn-danger' : 'btn-primary'}`}>
                      {validate.isPending ? 'Saving…' : 'Confirm'}
                    </button>
                  </form>
                )}
                {canEmergencyApprove && (
                  <div className="rounded-lg border border-red-200 bg-red-50 p-3">
                    <p className="mb-2 text-sm text-red-900">As Distribution Manager you can approve this emergency directly, skipping the normal steps.</p>
                    <button type="button" onClick={() => { if (confirm('Emergency-approve this request? It skips the normal approval steps.')) emergencyApprove.mutate() }}
                      disabled={emergencyApprove.isPending} className="btn btn-danger w-full">
                      <Icon name="zap" />Emergency approve
                    </button>
                  </div>
                )}
                {mutationError && <Alert tone="error">{mutationError.message}</Alert>}
                {canCancel && (
                  <button type="button" onClick={() => { if (confirm('Cancel this request? This cannot be undone.')) cancel.mutate() }}
                    className="btn btn-ghost w-full text-red-600 hover:bg-red-50 hover:text-red-700">
                    Cancel request
                  </button>
                )}
              </div>
            </Card>
          )}

          <Card title="History">
            {(r.approvals || []).length === 0 ? <p className="text-sm text-slate-500">No decisions yet.</p> : (
              <ol className="space-y-4">
                {(r.approvals || []).map((a) => (
                  <li key={a.id} className="flex gap-3">
                    <span className="mt-1.5 size-2 shrink-0 rounded-full bg-blue-500" aria-hidden="true" />
                    <div className="text-sm">
                      <p><span className="font-medium text-slate-900">{APPROVAL_ACTIONS[a.action] || a.action}</span> <span className="text-slate-500">by {a.approver?.name}</span></p>
                      <p className="text-xs text-slate-400">{formatDateTime(a.decidedAt)}</p>
                      {a.note && <p className="mt-1 rounded-md bg-slate-50 px-2 py-1 text-slate-600">“{a.note}”</p>}
                    </div>
                  </li>
                ))}
              </ol>
            )}
          </Card>
        </div>
      </div>
    </div>
  )
}

/** One sentence on what happens next, phrased for the person looking at it. */
function nextStep(r, { isOwn, canDecide, canValidate, canEdit }) {
  if (canDecide) return { you: true, text: 'approve, send back or reject this request in the Actions panel.' }
  if (canValidate) return { you: true, text: 'review the request and set its operational priority in the Actions panel.' }
  if (canEdit) return { you: true, text: 'the reviewer asked for changes — edit the request and resubmit it.' }
  if (isOwn && r.status === 'rejected') return { you: true, text: 'the request was rejected. You can resubmit it as it is, or create a new one.' }
  const text = REQUEST_NEXT[r.status]
  return text ? { you: false, text } : null
}
