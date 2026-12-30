import { useKeptState } from '../keptFilters'
import { tr, locale } from '../i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { cancelChange, confirmChange, listRoleChanges, rejectChange } from '../api/admin'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, Dialog, EmptyView, QueryState } from '../components/feedback'
import { Badge, Card, PageHeader, Pagination } from '../components/ui'
import { changeActions, changeStatus, describeChange, roleName } from './AdminModel'

const option = (value, id, en) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) })
const STATUSES = [option('pending', 'Menunggu', 'Pending'), option('applied', 'Diterapkan', 'Applied'), option('rejected', 'Ditolak', 'Rejected'), option('cancelled', 'Dibatalkan', 'Cancelled'), option('expired', 'Kedaluwarsa', 'Expired'), option('', 'Semua', 'All')]

const fmt = (iso) => (iso ? new Date(iso).toLocaleString(locale(), { dateStyle: 'medium', timeStyle: 'short' }) : '-')

/** Dialog copy per action. Confirm names the change, as SCR-18 asks ("Berikan peran Manager kepada Doni?"). */
function dialogCopy(action, change) {
  const target = change.targetName || tr('pengguna', 'the user')
  if (action === 'confirm') {
    if (change.changeType === 'roles') {
      const add = (change.addRoles || []).map(roleName).join(', ')
      const rem = (change.removeRoles || []).map(roleName).join(', ')
      const text = [add && tr(`Berikan peran ${add} kepada ${target}`, `Give ${target} the ${add} role`), rem && tr(`Cabut peran ${rem} dari ${target}`, `Remove the ${rem} role from ${target}`)].filter(Boolean).join(tr(' dan ', ' and '))
      return { title: `${text}?`, body: tr('Manajer dan semua Super Admin akan diberi tahu.', 'The Manager and every Super Admin will be notified.'), button: tr('Konfirmasi perubahan', 'Confirm change'), done: tr('Perubahan dikonfirmasi dan diterapkan.', 'Change confirmed and applied.') }
    }
    return { title: `${describeChange(change)}: ${target}?`, body: tr('Sesi aktif pengguna dicabut. Manajer dan semua Super Admin akan diberi tahu.', 'The user\'s active sessions are revoked. The Manager and every Super Admin will be notified.'), button: tr('Konfirmasi perubahan', 'Confirm change'), done: tr('Perubahan dikonfirmasi dan diterapkan.', 'Change confirmed and applied.') }
  }
  if (action === 'reject') return { title: tr(`Tolak perubahan untuk ${target}?`, `Reject the change for ${target}?`), body: tr('Perubahan tidak akan diterapkan.', 'The change will not be applied.'), button: tr('Tolak', 'Reject'), done: tr('Perubahan ditolak.', 'Change rejected.') }
  return { title: tr('Batalkan permintaan Anda?', 'Cancel your request?'), body: tr(`Permintaan untuk ${target} dibatalkan.`, `The request for ${target} is cancelled.`), button: tr('Batalkan permintaan', 'Cancel request'), done: tr('Permintaan dibatalkan.', 'Request cancelled.') }
}

const CALLS = { confirm: confirmChange, reject: rejectChange, cancel: cancelChange }

/** SCR-18 step 2: pending four-eyes requests for a second Super Admin or a Manager to confirm or reject. */
export default function AdminRoleRequests() {
  const { user: me } = useAuth()
  const queryClient = useQueryClient()
  const [status, setStatus] = useKeptState(me?.id, 'role-requests', 'pending')
  const [cursor, setCursor] = useState(undefined)
  const [acting, setActing] = useState(null) // { action, change }
  const [notice, setNotice] = useState(null)
  const noticeRef = useRef(null)
  // The acted-on item leaves the list, so its opener is gone: park focus on the outcome message instead of <body>.
  useEffect(() => { if (notice) noticeRef.current?.focus() }, [notice])
  const query = useQuery({ queryKey: ['admin-role-changes', status, cursor], queryFn: () => listRoleChanges({ status, cursor, limit: 25 }) })
  const rows = query.data?.data || []

  return (
    <div>
      <PageHeader title={tr('Permintaan perubahan peran', 'Role change requests')} description={tr('Perubahan peran, kredensial, dan status akun Manajer atau Super Admin berlaku setelah orang kedua mengonfirmasi.', 'Role, credential and status changes for Manager or Super Admin accounts apply after a second person confirms them.')} />
      {notice && <div ref={noticeRef} tabIndex={-1} className="mb-3 outline-none"><Banner tone={notice.tone} onDismiss={() => setNotice(null)}>{notice.text}</Banner></div>}
      <Card bodyClassName="p-0">
        <div className="flex items-end gap-3 border-b border-slate-100 p-4">
          <div>
            <label htmlFor="change-status" className="field-label">Status</label>
            <select id="change-status" className="input" value={status} onChange={(e) => { setStatus(e.target.value); setCursor(undefined) }}>
              {STATUSES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </div>
        </div>
        <QueryState query={query} isEmpty={rows.length === 0}
          empty={<EmptyView icon="checkCircle" title={status === 'pending' ? tr('Tidak ada permintaan yang menunggu', 'No pending requests') : tr('Tidak ada permintaan', 'No requests')}>{tr('Permintaan baru muncul di sini setelah Super Admin mengajukannya.', 'New requests appear here once a Super Admin submits them.')}</EmptyView>}>
          <ul className="divide-y divide-slate-100">
            {rows.map((c) => <ChangeItem key={c.id} change={c} me={me} onAct={(action) => setActing({ action, change: c })} />)}
          </ul>
          <Pagination meta={query.data?.meta} onGo={setCursor} />
        </QueryState>
      </Card>
      {acting && (
        <ActionDialog {...acting} onClose={() => setActing(null)}
          onDone={(text) => {
            setActing(null)
            setNotice({ tone: 'success', text })
            queryClient.invalidateQueries({ queryKey: ['admin-role-changes'] })
            queryClient.invalidateQueries({ queryKey: ['admin-users'] })
            queryClient.invalidateQueries({ queryKey: ['admin-user'] })
          }}
          onStale={() => queryClient.invalidateQueries({ queryKey: ['admin-role-changes'] })} />
      )}
    </div>
  )
}

function ChangeItem({ change, me, onAct }) {
  const st = changeStatus(change)
  const act = changeActions(change, me)
  const blockedId = `blocked-${change.id}`
  return (
    <li className="space-y-2 px-4 py-4">
      <div className="flex flex-wrap items-center gap-2">
        <p className="font-medium text-slate-900">{change.targetName || tr('Pengguna', 'User')}: {describeChange(change)}</p>
        <Badge tone={st.tone}>{st.label}</Badge>
      </div>
      <p className="text-sm text-slate-600">{tr('Diminta oleh', 'Requested by')} {change.requestedByName || '-'}, {fmt(change.createdAt)}. {change.status === 'pending' && tr(`Berlaku sampai ${fmt(change.expiresAt)}.`, `Valid until ${fmt(change.expiresAt)}.`)}</p>
      {change.reason && <p className="text-sm text-slate-700">{tr('Alasan', 'Reason')}: &ldquo;{change.reason}&rdquo;</p>}
      {act.pending && (
        <div className="flex flex-wrap items-center gap-2 pt-1">
          <button type="button" className="btn btn-secondary btn-sm" disabled={!act.canDecide} aria-describedby={act.decideBlockedReason ? blockedId : undefined} onClick={() => onAct('reject')}>{tr('Tolak', 'Reject')}</button>
          <button type="button" className="btn btn-primary btn-sm" disabled={!act.canDecide} aria-describedby={act.decideBlockedReason ? blockedId : undefined} onClick={() => onAct('confirm')}>{tr('Konfirmasi perubahan', 'Confirm change')}</button>
          {act.canCancel && <button type="button" className="btn btn-ghost btn-sm" onClick={() => onAct('cancel')}>{tr('Batalkan permintaan', 'Cancel request')}</button>}
          {act.decideBlockedReason && <p id={blockedId} className="w-full text-sm text-slate-600">{act.decideBlockedReason}</p>}
        </div>
      )}
    </li>
  )
}

function ActionDialog({ action, change, onClose, onDone, onStale }) {
  const copy = dialogCopy(action, change)
  const mutation = useMutation({ mutationFn: () => CALLS[action](change.id), onSuccess: () => onDone(copy.done), onError: (err) => { if (err.code === 'ROLE_CHANGE_STALE') onStale() } })
  return (
    <Dialog title={copy.title} onClose={onClose} busy={mutation.isPending}
      footer={(
        <>
          <button type="button" className="btn btn-secondary" onClick={onClose} disabled={mutation.isPending}>{tr('Batal', 'Cancel')}</button>
          <button type="button" className={action === 'confirm' ? 'btn btn-primary' : 'btn btn-danger'} disabled={mutation.isPending} onClick={() => mutation.mutate()}>
            {mutation.isPending ? tr('Memproses…', 'Processing…') : copy.button}
          </button>
        </>
      )}>
      <ApiError error={mutation.error} focus />
      <p>{copy.body}</p>
    </Dialog>
  )
}
