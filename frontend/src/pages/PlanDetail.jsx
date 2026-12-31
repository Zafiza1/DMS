import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import Icon from '../components/Icon'
import { ViolationList } from '../components/plan/ConstraintPanel'
import LoadingDocuments from '../components/plan/LoadingDocuments'
import { Alert, Badge, Card, Details, EmptyState, Loading, PageHeader, StatusBadge, Steps } from '../components/ui'
import { changeStatus, titleCase } from '../labels'
import PlanChangeForm from './PlanChangeForm'
import { BUILDERS, CHANGE_KINDS, CREW_READERS, VIEWERS, formatWib, qtySummary, snapshotDiff } from './PlanModel'
import { isSuperAdmin } from './FleetModel'
import { tr } from '../i18n'

const kindLabel = (kind) => ({ ...Object.fromEntries(CHANGE_KINDS), split: tr('Pecah', 'Split'), other: tr('Lainnya', 'Other') })[kind]

const networkOnly = (count, error) => !error?.status && count < 2

/**
 * Plan detail (T-033): what the plan carries, the actions the viewer may take in its state (approve /
 * reject for an independent manager, cancel, open the builder, request a controlled change), its
 * change requests with their decisions, and the approved version history. The API enforces every
 * rule; the screen only offers what would be allowed.
 */
export default function PlanDetail() {
  const { id } = useParams()
  const [params, setParams] = useSearchParams()
  const { user, can } = useAuth()
  const allowed = can(...VIEWERS)
  const tab = params.get('tab') || 'plan'

  const planQuery = useQuery({ queryKey: ['plan', id], queryFn: () => api(`/plans/${id}`), enabled: allowed, retry: networkOnly })
  const changesQuery = useQuery({ queryKey: ['plan-changes', id], queryFn: () => api(`/plans/${id}/changes`), enabled: allowed, retry: networkOnly })
  const versionsQuery = useQuery({ queryKey: ['plan-versions', id], queryFn: () => api(`/plans/${id}/versions`), enabled: allowed, retry: networkOnly })
  const crewQuery = useQuery({
    queryKey: ['crew', 'active=1&limit=100'], queryFn: () => api('/crew?active=1&limit=100'), enabled: can(...CREW_READERS), retry: networkOnly,
  })
  // Vehicles named by change requests (plates for the approver), fetched one by one: a capped list misses some.
  const changeVehicleIds = [...new Set((changesQuery.data?.data || []).flatMap((c) => (c.proposedChange?.trips || []).map((t) => t.vehicle_id)).filter(Boolean))]
  const vehicleQueries = useQueries({
    queries: changeVehicleIds.map((vehicleId) => ({
      queryKey: ['vehicle', vehicleId], queryFn: () => api(`/vehicles/${vehicleId}`), enabled: can(...CREW_READERS), retry: networkOnly,
    })),
  })

  const [changing, setChanging] = useState(false)
  const changeVehicles = useQuery({
    queryKey: ['vehicles', 'usable'], queryFn: () => api('/vehicles?status=available,assigned&limit=100'), enabled: changing, retry: networkOnly,
  })

  if (!allowed) return <Alert tone="error">{tr('Anda tidak memiliki akses ke rencana distribusi.', 'You do not have access to distribution plans.')}</Alert>
  if (planQuery.error) {
    return <Alert tone="error" title={planQuery.error.status === 404 ? tr('Rencana tidak ditemukan.', 'Plan not found.') : tr('Rencana tidak dapat dimuat', 'Could not load the plan')}>{planQuery.error.status === 404 ? tr('Mungkin sudah dihapus, atau tautannya salah.', 'It may have been removed, or the link is wrong.') : planQuery.error.message}</Alert>
  }
  if (!planQuery.data) return <Loading />

  const plan = planQuery.data.data
  const changes = changesQuery.data?.data || []
  const versions = versionsQuery.data?.data || []
  const crew = crewQuery.data?.data || []
  const vehicles = vehicleQueries.map((q) => q.data?.data).filter(Boolean)
  const vehiclesLoading = vehicleQueries.some((q) => q.isLoading)
  // Names for crew ids: the plan's own trips first (also for viewers without crew access), then the crew list.
  const crewNames = Object.fromEntries([
    ...crew.map((c) => [c.id, c.name]),
    ...plan.trips.flatMap((t) => t.crew).filter((c) => c.name).map((c) => [c.crewMemberId, c.name]),
  ])
  const pending = changes.filter((c) => c.status === 'pending').length
  const setTab = (next) => setParams({ tab: next }, { replace: true })
  const latest = versions[0]
  const tabs = [['plan', tr('Rencana', 'Plan'), null], ['changes', tr('Permintaan perubahan', 'Change requests'), pending || null], ['versions', tr('Versi', 'Versions'), versions.length || null]]
  const stoppedLabel = plan.status === 'cancelled' ? tr('Dibatalkan', 'Cancelled') : plan.status === 'superseded' ? tr('Digantikan', 'Superseded') : null

  const onTabKeys = (e) => {
    const keys = tabs.map(([k]) => k)
    const at = keys.indexOf(tab)
    const next = { ArrowRight: (at + 1) % keys.length, ArrowLeft: (at - 1 + keys.length) % keys.length, Home: 0, End: keys.length - 1 }[e.key]
    if (next === undefined) return
    e.preventDefault()
    setTab(keys[next])
    document.getElementById(`tab-${keys[next]}`)?.focus()
  }

  return (
    <div>
      <PageHeader
        back={{ to: '/plans', label: tr('Daftar rencana', 'Plan list') }}
        title={<>{tr('Rencana', 'Plan')} <span className="font-mono">{plan.code}</span></>}
        meta={<><StatusBadge kind="plan" status={plan.status} /><Badge tone="slate">{tr('Versi', 'Version')} {plan.version}</Badge></>}
        description={tr(`${plan.trips.length} perjalanan · ${plan.shipments.length} kiriman · disusun ${plan.createdBy || '—'}`, `${plan.trips.length} trip(s) · ${plan.shipments.length} shipment(s) · built by ${plan.createdBy || '—'}`)}
      />

      <Card className="mb-3" bodyClassName="px-4 py-5 sm:px-4">
        <Steps label={tr('Progres rencana', 'Plan progress')} steps={PLAN_STEPS} stopped={stoppedLabel} complete={plan.status === 'active'}
          current={stoppedLabel ? (plan.approvedAt ? 'active' : plan.submittedAt ? 'pending_approval' : 'draft') : plan.status} />
        <NextStep plan={plan} user={user} can={can} pendingChanges={pending} />
      </Card>

      {plan.lastDecision && ['draft', 'cancelled'].includes(plan.status) && (
        <Alert tone={plan.lastDecision.action === 'rejected' ? 'warning' : 'error'} className="mb-3"
          title={plan.lastDecision.action === 'rejected' ? tr('Dikembalikan oleh Manajer Distribusi', 'Sent back by the Distribution Manager') : tr('Rencana dibatalkan', 'Plan cancelled')}>
          “{plan.lastDecision.note || tr('tanpa catatan', 'no note')}” — {plan.lastDecision.by}, {formatWib(plan.lastDecision.at)}
        </Alert>
      )}

      <div className="mb-3 grid gap-3 lg:grid-cols-3">
        <Card title={tr('Siapa melakukan apa', 'Who did what')} className="min-w-0 lg:col-span-2">
          <Details columns="sm:grid-cols-2" items={[
            [tr('Disusun oleh', 'Built by'), `${plan.createdBy || '—'} · ${formatWib(plan.createdAt)}`],
            [tr('Diajukan oleh', 'Submitted by'), plan.submittedBy ? `${plan.submittedBy} · ${formatWib(plan.submittedAt)}` : tr('Belum diajukan', 'Not submitted yet')],
            [plan.version > 1 ? tr('Pertama disetujui oleh', 'First approved by') : tr('Disetujui oleh', 'Approved by'), plan.approvedBy ? `${plan.approvedBy} · ${formatWib(plan.approvedAt)}` : tr('Belum disetujui', 'Not approved yet')],
            latest && latest.version > 1 && [tr(`Versi ${latest.version} disetujui oleh`, `Version ${latest.version} approved by`), `${latest.createdBy || '—'} · ${formatWib(latest.createdAt)}`],
            plan.notes && [tr('Catatan', 'Notes'), plan.notes, true],
          ]} />
        </Card>
        <Card title={tr('Tindakan', 'Actions')}>
          <PlanActions plan={plan} user={user} can={can} onRequestChange={() => setChanging(true)} />
        </Card>
      </div>

      {changing && (
        <div className="mb-3">
          {changeVehicles.data
            ? <PlanChangeForm plan={plan} vehicles={changeVehicles.data.data} crew={crew}
                onDone={() => { setChanging(false); setTab('changes') }} onCancel={() => setChanging(false)} />
            : <Loading />}
        </div>
      )}

      <div role="tablist" aria-label={tr('Bagian rencana', 'Plan sections')} onKeyDown={onTabKeys} className="flex gap-3 border-b border-slate-200">
        {tabs.map(([key, label, count]) => (
          <button key={key} type="button" role="tab" id={`tab-${key}`} aria-controls="plan-tabpanel" aria-selected={tab === key} tabIndex={tab === key ? 0 : -1} onClick={() => setTab(key)}
            className={`-mb-px inline-flex items-center gap-2 border-b-2 px-1 pb-3 text-sm font-medium transition-colors ${
              tab === key ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800'}`}>
            {label}
            {count != null && <span className={`rounded-full px-2 py-0.5 text-xs ${key === 'changes' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'}`}>{key === 'changes' ? tr(`${count} menunggu`, `${count} waiting`) : count}</span>}
          </button>
        ))}
      </div>
      <div role="tabpanel" id="plan-tabpanel" aria-labelledby={`tab-${tab}`} className="pt-6">
        {tab === 'plan' && <PlanContent plan={plan} />}
        {tab === 'changes' && (
          <ChangeList plan={plan} changes={changes} loading={changesQuery.isLoading} error={changesQuery.error} user={user} can={can} vehicles={vehicles} vehiclesLoading={vehiclesLoading} crewNames={crewNames} />
        )}
        {tab === 'versions' && <VersionHistory versions={versions} loading={versionsQuery.isLoading} error={versionsQuery.error} crewNames={crewNames} />}
      </div>
    </div>
  )
}

function PlanActions({ plan, user, can, onRequestChange }) {
  const qc = useQueryClient()
  const [mode, setMode] = useState(null) // 'approve' | 'reject' | 'cancel'
  const [note, setNote] = useState('')
  const isBuilder = can(...BUILDERS)
  const isManager = can('plan:approve')
  const independent = isIndependentManager(plan, user, can)

  const act = useMutation({
    mutationFn: (action) => api(`/plans/${plan.id}/${action}`, {
      method: 'POST',
      body: action === 'approve' ? { note: note.trim() || null, expected_updated_at: plan.updatedAt } : { note: note.trim() },
    }),
    onSuccess: (res) => {
      qc.setQueryData(['plan', plan.id], res)
      qc.invalidateQueries({ queryKey: ['plans'] })
      qc.invalidateQueries({ queryKey: ['plan-versions', plan.id] })
      qc.invalidateQueries({ queryKey: ['plan-changes', plan.id] })
      qc.invalidateQueries({ queryKey: ['requests'] })
      setMode(null)
      setNote('')
    },
  })
  const open = (next) => { act.reset(); setNote(''); setMode(next) }
  const refresh = () => qc.invalidateQueries({ queryKey: ['plan', plan.id] })

  const canCancel = (['draft', 'pending_approval'].includes(plan.status) && isBuilder) || (plan.status === 'active' && isManager)
  const waitingOnOthers = plan.status === 'pending_approval' && isManager && !independent
  const nothing = !(plan.status === 'draft' && isBuilder) && !(plan.status === 'pending_approval' && independent) && !(plan.status === 'active' && isBuilder) && !canCancel

  if (['approve', 'reject', 'cancel'].includes(mode)) {
    return (
      <form onSubmit={(e) => { e.preventDefault(); act.mutate(mode) }} aria-label={tr('Keputusan rencana', 'Plan decision')} className="space-y-3 text-sm">
        <p className="font-medium text-slate-900">{mode === 'approve' ? tr(`Setujui versi ${plan.version}`, `Approve version ${plan.version}`) : mode === 'reject' ? tr('Kembalikan ke penyusun', 'Send back to planner') : tr('Batalkan rencana ini', 'Cancel this plan')}</p>
        {mode === 'approve' && (
          <>
            <p className="text-slate-600">{tr('Rencana menjadi aktif: permintaannya ditandai ', 'The plan becomes active: its requests are marked ')}<em>{tr('direncanakan', 'planned')}</em>{tr(' dan perjalanannya dijadwalkan.', ' and its trips are scheduled.')}</p>
            {plan.validation?.warnings > 0 && <Alert tone="warning">{tr(`Rencana memiliki ${plan.validation.warnings} peringatan — periksa tab Rencana dulu.`, `The plan has ${plan.validation.warnings} warning(s) — check the Plan tab first.`)}</Alert>}
          </>
        )}
        {mode === 'reject' && <p className="text-slate-600">{tr('Rencana kembali ke draf agar penyusun dapat memperbaikinya.', 'The plan goes back to draft so the planner can fix it.')}</p>}
        {mode === 'cancel' && plan.status === 'active' && <p className="text-slate-600">{tr('Permintaannya kembali ke antrean. Tidak bisa dilakukan bila ada perjalanan yang sudah berjalan.', 'Its requests go back to the queue. Not possible once a trip is on the road.')}</p>}
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{mode === 'approve' ? tr('Catatan (opsional)', 'Note (optional)') : tr('Alasan (ditampilkan ke penyusun, minimal 5 karakter)', 'Reason (shown to the planner, at least 5 characters)')}</span>
          <textarea value={note} onChange={(e) => setNote(e.target.value)} required={mode !== 'approve'} minLength={mode === 'approve' ? undefined : 5} maxLength={1000} rows={3} className="border px-3 py-2" />
        </label>
        {act.error && (
          <Alert tone="error">
            <p>{act.error.message}</p>
            {act.error.status === 409 && <button type="button" onClick={refresh} className="mt-1 font-medium underline">{tr('Muat ulang rencana', 'Reload plan')}</button>}
            {act.error.body?.validation && <div className="mt-2"><ViolationList violations={act.error.body.validation.violations} /></div>}
          </Alert>
        )}
        <div className="flex flex-col gap-2">
          <button type="submit" disabled={act.isPending} className={`btn ${mode === 'approve' ? 'btn-success' : 'btn-danger'}`}>
            {act.isPending ? tr('Memproses…', 'Processing…') : mode === 'approve' ? tr(`Setujui v${plan.version}`, `Approve v${plan.version}`) : mode === 'reject' ? tr('Kembalikan ke penyusun', 'Send back to planner') : tr('Batalkan rencana', 'Cancel plan')}
          </button>
          <button type="button" onClick={() => setMode(null)} className="btn btn-secondary">{tr('Kembali', 'Back')}</button>
        </div>
      </form>
    )
  }

  return (
    <section aria-label={tr('Tindakan rencana', 'Plan actions')} className="flex flex-col gap-2 text-sm">
      {plan.status === 'draft' && isBuilder && <Link to={`/plans/${plan.id}/edit`} className="btn btn-primary"><Icon name="pencil" />{tr('Buka di penyusun', 'Open in builder')}</Link>}
      {plan.status === 'pending_approval' && independent && (
        <>
          <button type="button" onClick={() => open('approve')} className="btn btn-success"><Icon name="check" />{tr('Setujui', 'Approve')}</button>
          <button type="button" onClick={() => open('reject')} className="btn btn-danger-outline">{tr('Kembalikan ke penyusun', 'Send back to planner')}</button>
        </>
      )}
      {plan.status === 'active' && isBuilder && (
        <button type="button" onClick={onRequestChange} className="btn btn-primary"><Icon name="pencil" />{tr('Ajukan perubahan', 'Request change')}</button>
      )}
      {canCancel && <button type="button" onClick={() => open('cancel')} className="btn btn-ghost text-red-600 hover:bg-red-50 hover:text-red-700">{tr('Batalkan rencana', 'Cancel plan')}</button>}
      {waitingOnOthers && <p className="text-slate-600">{tr('Anda menyusun atau mengajukan rencana ini, jadi Manajer Distribusi lain yang harus menyetujuinya — tidak ada yang menyetujui rencananya sendiri.', 'You built or submitted this plan, so another Distribution Manager must approve it — nobody approves their own plan.')}</p>}
      {plan.status === 'pending_approval' && !isManager && <p className="text-slate-600">{tr('Menunggu persetujuan Manajer Distribusi.', 'Awaiting approval by the Distribution Manager.')}</p>}
      {nothing && !waitingOnOthers && plan.status !== 'pending_approval' && <p className="text-slate-500">{tr('Tidak ada yang perlu Anda lakukan pada rencana ini.', 'Nothing for you to do on this plan.')}</p>}
    </section>
  )
}

/** Mirrors DistributionPlanPolicy::approve: a manager who neither created nor submitted the plan, or a Super Admin. */
function isIndependentManager(plan, user, can) {
  return can('plan:approve') && Boolean(plan.submittedById) && (isSuperAdmin(user) || (user?.id !== plan.createdById && user?.id !== plan.submittedById))
}

const PLAN_STEPS = [
  { key: 'draft', get label() { return tr('Draf', 'Draft') } },
  { key: 'pending_approval', get label() { return tr('Persetujuan manajer', 'Manager approval') } },
  { key: 'active', get label() { return tr('Aktif', 'Active') } },
]

/** The sentence under the progress tracker: who acts next. */
function NextStep({ plan, user, can, pendingChanges }) {
  const builder = can(...BUILDERS)
  let you = false
  let text
  if (plan.status === 'draft') {
    you = builder
    text = builder ? tr('buka rencana di penyusun, perbaiki masalah yang ada, lalu ajukan untuk persetujuan.', 'open the plan in the builder, fix any problems and submit it for approval.') : tr('penyusun sedang menyiapkan rencana ini.', 'the planner is preparing this plan.')
  } else if (plan.status === 'pending_approval') {
    you = isIndependentManager(plan, user, can)
    text = you ? tr('periksa perjalanan dan pemeriksaan batasan di bawah, lalu setujui rencana atau kembalikan.', 'check the trips and the constraint check below, then approve the plan or send it back.') : tr('Manajer Distribusi yang tidak menyusun rencana meninjau dan menyetujuinya.', 'a Distribution Manager who did not build the plan reviews and approves it.')
  } else if (plan.status === 'active') {
    you = pendingChanges > 0 && can('plan_change:approve')
    text = you
      ? tr(`${pendingChanges} permintaan perubahan menunggu keputusan — lihat tab Permintaan perubahan.`, `${pendingChanges} change request(s) wait for a decision — see the Change requests tab.`)
      : tr('rencana sudah disetujui dan perjalanan mengikutinya. Setiap perubahan melalui permintaan perubahan.', 'the plan is approved and the trips follow it. Any change goes through a change request.')
  } else {
    text = plan.status === 'cancelled' ? tr('rencana ini dibatalkan; permintaannya kembali ke antrean.', 'this plan was cancelled; its requests are back in the queue.') : tr('rencana ini sudah digantikan oleh yang lebih baru.', 'this plan was replaced by a newer one.')
  }
  return (
    <div className={`mt-3 flex gap-3 rounded-lg px-4 py-3 text-sm ${you ? 'bg-blue-50 text-blue-900' : 'bg-slate-50 text-slate-700'}`}>
      <Icon name={you ? 'arrowRight' : 'info'} className={`mt-0.5 size-4 ${you ? 'text-blue-600' : 'text-slate-400'}`} />
      <p><span className="font-semibold">{you ? tr('Giliran Anda: ', 'Your turn: ') : 'Status: '}</span>{text}</p>
    </div>
  )
}

function PlanContent({ plan }) {
  const qc = useQueryClient()
  const { can } = useAuth()
  const canAttach = can('plan:build', 'plan:loading-check') && ['draft', 'pending_approval', 'active'].includes(plan.status)
  const validation = plan.validation
  const clean = validation && validation.errors === 0 && validation.warnings === 0
  return (
    <div className="space-y-3 text-sm">
      {validation && (
        <Card title={tr('Pemeriksaan batasan', 'Constraint check')} description={tr('Pemeriksaan otomatis kapasitas, muatan, kru, jadwal, dan jumlah.', 'Automatic checks of capacity, cargo, crew, schedule and quantities.')}
          actions={clean ? <Badge tone="emerald"><Icon name="check" className="size-3" />{tr('Semua aman', 'All clear')}</Badge>
            : <span className="flex gap-1.5">{validation.errors > 0 && <Badge tone="red">{validation.errors} {tr('kesalahan', 'error(s)')}</Badge>}{validation.warnings > 0 && <Badge tone="amber">{validation.warnings} {tr('peringatan', 'warning(s)')}</Badge>}</span>}>
          {clean ? <p className="text-slate-600">{tr('Tidak ditemukan masalah.', 'No problems found.')}</p> : <ViolationList violations={validation.violations} />}
        </Card>
      )}

      <section aria-labelledby="trips-title">
        <h2 id="trips-title" className="mb-3 text-base font-semibold text-slate-900">{tr('Perjalanan', 'Trips')}</h2>
        <div className="grid gap-3 lg:grid-cols-2">
          {plan.trips.map((t) => (
            <article key={t.id} aria-label={tr(`Perjalanan ${t.code}`, `Trip ${t.code}`)} data-testid="plan-trip" className="card p-4">
              <header className="mb-3 flex flex-wrap items-center gap-2">
                <span className="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><Icon name="truck" className="size-5" /></span>
                <div className="mr-auto">
                  <p className="font-mono font-semibold text-slate-900">{t.code}</p>
                  <p className="text-xs text-slate-500">{t.vehicle ? `${t.vehicle.plateNo} · ${t.vehicle.type}` : tr('Belum ada kendaraan', 'No vehicle assigned')}</p>
                </div>
                <StatusBadge kind="trip" status={t.status} />
                {t.spkNo && <Link to={`/work-orders/${t.id}`} className="btn btn-secondary btn-sm font-mono">{t.spkNo}</Link>}
                <Link to={`/readiness/trips/${t.id}?plan=${plan.id}`} className="btn btn-secondary btn-sm">{tr('Pemuatan & kesiapan', 'Loading & readiness')}</Link>
              </header>
              <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="calendar" className="size-3.5" />{tr('Waktu', 'When')}</dt>
                <dd>{formatWib(t.scheduledDepartAt)}{t.plannedReturnAt && <span className="text-slate-500"> · {tr('kembali', 'back')} {formatWib(t.plannedReturnAt)}</span>}</dd>
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="mapPin" className="size-3.5" />{tr('Pemuatan', 'Loading')}</dt>
                <dd>{[t.loadingLocation?.name, t.loadingPoint, t.loadingAt && formatWib(t.loadingAt)].filter(Boolean).join(' · ') || <span className="text-amber-700">{tr('Titik pemuatan belum diisi', 'Loading point not filled in')}</span>}</dd>
                {t.loadingNotes && <><dt className="text-slate-500">{tr('Deskripsi pemuatan', 'Loading description')}</dt><dd className="whitespace-pre-line">{t.loadingNotes}</dd></>}
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="users" className="size-3.5" />{tr('Kru', 'Crew')}</dt>
                <dd>{t.crew.length ? t.crew.map((c) => c.name).join(', ') : t.spkNo && t.status !== 'cancelled' ? <Link to={`/work-orders/${t.id}`} className="link">{tr('Pilih kru di SPK', 'Choose the crew on the work order')}</Link> : tr('Dipilih setelah SPK terbit', 'Chosen once the work order exists')}</dd>
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="package" className="size-3.5" />{tr('Membawa', 'Carries')}</dt>
                <dd>{t.jobs.map((j) => `${j.requestCode} · ${j.shipmentCode}`).join(', ') || '—'}</dd>
                <dt className="flex items-center gap-1.5 text-slate-500"><Icon name="route" className="size-3.5" />{tr('Rute', 'Route')}</dt>
                <dd>{t.stops.map((s) => s.label).join(' → ') || '—'}</dd>
              </dl>
              <div className="mt-4 border-t border-slate-100 pt-3">
                <LoadingDocuments planId={plan.id} tripCode={t.code} documents={t.loadingDocuments} canEdit={canAttach}
                  onChanged={() => qc.invalidateQueries({ queryKey: ['plan', plan.id] })} />
              </div>
            </article>
          ))}
          {plan.trips.length === 0 && <p className="text-slate-500">{tr('Tidak ada perjalanan.', 'No trips.')}</p>}
        </div>
      </section>

      <Card title={tr('Kiriman', 'Shipments')} description={tr('Apa yang dikirim setiap permintaan, dan berapa banyak.', 'What each request sends, and how much.')} bodyClassName="">
        <TableColumns id="plan-shipments">
          <table className="table">
            <caption className="sr-only">{tr('Kiriman', 'Shipments')}</caption>
            <thead>
              <tr><th scope="col">{tr('Kiriman', 'Shipments')}</th><th scope="col">{tr('Permintaan', 'Request')}</th><th scope="col">{tr('Jumlah direncanakan', 'Planned quantity')}</th><th scope="col">Status</th></tr>
            </thead>
            <tbody>
              {plan.shipments.map((s) => (
                <tr key={s.id}>
                  <td className="font-mono">{s.code}</td>
                  <td><Link to={`/requests/${s.request.id}`} className="link font-mono">{s.request.code}</Link></td>
                  <td>{qtySummary(s.plannedQty)}</td>
                  <td className="text-slate-600">{titleCase(s.status)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableColumns>
      </Card>
    </div>
  )
}

function ChangeList({ plan, changes, loading, error, user, can, vehicles, vehiclesLoading, crewNames }) {
  if (loading) return <Loading />
  if (error) return <Alert tone="error">{error.message}</Alert>
  if (changes.length === 0) {
    return (
      <Card bodyClassName="">
        <EmptyState icon="pencil" title={tr('Belum ada permintaan perubahan', 'No change requests')}>
          {plan.status === 'active'
            ? tr('Rencana yang sudah disetujui diubah melalui permintaan perubahan: gunakan “Ajukan perubahan” di atas. Manajer Distribusi lalu menyetujuinya.', 'An approved plan is changed through a change request: use “Request change” above. A Distribution Manager then approves it.')
            : tr('Permintaan perubahan dapat dibuat setelah rencana disetujui.', 'Change requests are possible once the plan is approved.')}
        </EmptyState>
      </Card>
    )
  }
  return (
    <ul className="space-y-3">
      {changes.map((c) => <ChangeItem key={c.id} plan={plan} change={c} user={user} can={can} vehicles={vehicles} vehiclesLoading={vehiclesLoading} crewNames={crewNames} />)}
    </ul>
  )
}

function ChangeItem({ plan, change, user, can, vehicles, vehiclesLoading, crewNames }) {
  const qc = useQueryClient()
  const [mode, setMode] = useState(null)
  const [note, setNote] = useState('')
  const mine = change.requestedBy?.id === user?.id
  const canDecide = change.status === 'pending' && can('plan_change:approve') && (!mine || isSuperAdmin(user))
  const canWithdraw = change.status === 'pending' && mine

  const act = useMutation({
    mutationFn: (action) => api(`/plan-changes/${change.id}/${action}`, { method: 'POST', body: { note: note.trim() || null } }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['plan-changes', plan.id] })
      qc.invalidateQueries({ queryKey: ['plan', plan.id] })
      qc.invalidateQueries({ queryKey: ['plan-versions', plan.id] })
      setMode(null)
      setNote('')
    },
  })
  const stale = change.status === 'pending' && change.baseVersion !== plan.version

  return (
    <li data-testid="change-item" className={`card p-4 text-sm ${change.status === 'pending' ? 'border-amber-200' : ''}`}>
      <div className="flex flex-wrap items-center gap-2">
        <span className="font-semibold text-slate-900">{kindLabel(change.kind) || titleCase(change.kind)} {tr('perubahan', 'change')}</span>
        <StatusBadge kind="change" status={change.status} />
        <span className="text-xs text-slate-500">{tr('pada', 'on')} v{change.baseVersion}{change.resultingPlanVersion ? ` → v${change.resultingPlanVersion}` : ''}</span>
        <span className="ml-auto text-xs text-slate-500">{tr('oleh', 'by')} {change.requestedBy?.name} · {formatWib(change.requestedAt)}</span>
      </div>
      <p className="mt-2 text-slate-700">“{change.reason}”</p>
      <ChangeSummary plan={plan} change={change} vehicles={vehicles} vehiclesLoading={vehiclesLoading} crewNames={crewNames} />
      {change.decidedBy && (
        <p className="mt-3 text-xs text-slate-500">{changeStatus(change.status).label} {tr('oleh', 'by')} {change.decidedBy.name} · {formatWib(change.decidedAt)}{change.decisionNote ? ` — “${change.decisionNote}”` : ''}</p>
      )}
      {stale && <Alert tone="warning" className="mt-3">{tr(`Rencana sekarang v${plan.version}; permintaan ini dibuat pada v${change.baseVersion}, jadi hanya dapat ditolak atau ditarik.`, `The plan is now v${plan.version}; this request was made on v${change.baseVersion}, so it can only be rejected or withdrawn.`)}</Alert>}

      {(canDecide || canWithdraw) && !mode && (
        <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
          {canDecide && !stale && <button type="button" onClick={() => setMode('approve')} className="btn btn-success btn-sm">{tr('Setujui', 'Approve')}</button>}
          {canDecide && <button type="button" onClick={() => setMode('reject')} className="btn btn-danger-outline btn-sm">{tr('Kembalikan ke penyusun', 'Send back to planner')}</button>}
          {canWithdraw && <button type="button" onClick={() => setMode('cancel')} className="btn btn-secondary btn-sm">{tr('Tarik kembali', 'Withdraw')}</button>}
        </div>
      )}
      {change.status === 'pending' && mine && !isSuperAdmin(user) && can('plan_change:approve') && <p className="mt-2 text-xs text-slate-500">{tr('Manajer Distribusi lain yang memutuskan permintaan Anda sendiri.', 'Another Distribution Manager decides your own request.')}</p>}

      {mode && (
        <form onSubmit={(e) => { e.preventDefault(); act.mutate(mode) }} aria-label={tr('Keputusan perubahan', 'Change decision')} className="mt-4 space-y-3 rounded-lg bg-slate-50 p-4">
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{mode === 'reject' ? tr('Alasan (minimal 5 karakter)', 'Reason (at least 5 characters)') : tr('Catatan (opsional)', 'Note (optional)')}</span>
            <textarea value={note} onChange={(e) => setNote(e.target.value)} required={mode === 'reject'} minLength={mode === 'reject' ? 5 : undefined} maxLength={1000} rows={2} className="border px-3 py-2" />
          </label>
          {act.error && (
            <Alert tone="error">
              <p>{act.error.message}</p>
              {act.error.body?.validation && <div className="mt-2"><ViolationList violations={act.error.body.validation.violations} /></div>}
            </Alert>
          )}
          <div className="flex gap-2">
            <button type="submit" disabled={act.isPending} className={`btn btn-sm ${mode === 'approve' ? 'btn-success' : mode === 'reject' ? 'btn-danger' : 'btn-primary'}`}>
              {act.isPending ? tr('Memproses…', 'Processing…') : mode === 'approve' ? tr(`Setujui → v${plan.version + 1}`, `Approve → v${plan.version + 1}`) : mode === 'reject' ? tr('Kembalikan ke penyusun', 'Send back to planner') : tr('Tarik kembali', 'Withdraw')}
            </button>
            <button type="button" onClick={() => { setMode(null); act.reset() }} className="btn btn-secondary btn-sm">{tr('Kembali', 'Back')}</button>
          </div>
        </form>
      )}
    </li>
  )
}

/** What the change proposes, in plan terms (codes, plates, names) rather than ids. */
function ChangeSummary({ plan, change, vehicles, vehiclesLoading, crewNames }) {
  const p = change.proposedChange || {}
  const trip = (id) => plan.trips.find((t) => t.id === id)
  const shipment = (id) => plan.shipments.find((s) => s.id === id)
  const plate = (id) => vehicles.find((v) => v.id === id)?.plateNo || plan.trips.find((t) => t.vehicle?.id === id)?.vehicle?.plateNo || (vehiclesLoading ? '…' : tr('kendaraan lain', 'another vehicle'))
  const crewList = (rows) => rows.map((c) => `${crewNames[c.crew_member_id ?? c.crewMemberId] || tr('anggota kru', 'crew member')} (${c.role})`).join(', ') || tr('tidak ada', 'none')
  const lines = []
  for (const t of p.trips || []) {
    const current = trip(t.trip_id)
    const parts = []
    // Pending changes compare with the plan as it is now; decided ones only state what was proposed.
    const now = change.status === 'pending' && current
    if (t.vehicle_id) parts.push(`${tr('kendaraan', 'vehicle')} → ${plate(t.vehicle_id)}${now ? ` (${tr('kini', 'now')} ${current.vehicle?.plateNo || tr('tidak ada', 'none')})` : ''}`)
    if (t.crew) parts.push(`${tr('kru', 'crew')} → ${crewList(t.crew)}${now ? ` (${tr('kini', 'now')} ${crewList(current.crew)})` : ''}`)
    if (t.trip_date) parts.push(`${tr('tanggal', 'date')} ${t.trip_date}`)
    if ('shift' in t) parts.push(`shift ${t.shift || '—'}`)
    if (t.scheduled_depart_at) parts.push(`${tr('berangkat', 'depart')} ${formatWib(t.scheduled_depart_at)}`)
    if (t.planned_arrival_at) parts.push(`${tr('tiba', 'arrival')} ${formatWib(t.planned_arrival_at)}`)
    if (t.planned_return_at) parts.push(`${tr('kembali', 'return')} ${formatWib(t.planned_return_at)}`)
    if (t.stops) parts.push(tr(`${t.stops.length} titik`, `${t.stops.length} stop(s)`))
    if (t.shipments) parts.push(tr(`${t.shipments.length} tugas`, `${t.shipments.length} job(s)`))
    if (t.cancel) parts.push(tr('batalkan perjalanan', 'cancel trip'))
    lines.push(`${current?.code || tr('perjalanan', 'trip')}: ${parts.join(', ') || tr('perubahan', 'changes')}`)
  }
  for (const s of p.shipments || []) {
    const current = shipment(s.shipment_id)
    const now = change.status === 'pending' && current ? ` (${tr('kini', 'now')} ${qtySummary(current.plannedQty)})` : ''
    lines.push(`${current?.code || tr('kiriman', 'shipment')}: ${tr('jumlah', 'qty')} ${qtySummary(s.planned_qty)}${now}`)
  }
  for (const s of p.new_shipments || []) lines.push(`${tr('kiriman baru', 'new shipment')}: ${tr('jumlah', 'qty')} ${qtySummary(s.planned_qty)}`)
  for (const t of p.new_trips || []) lines.push(tr(`perjalanan baru pada ${t.trip_date}`, `new trip on ${t.trip_date}`))
  if (!lines.length) return null
  return (
    <ul className="mt-3 space-y-1 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">
      {lines.map((l, i) => <li key={i} className="flex gap-2"><Icon name="arrowRight" className="mt-0.5 size-3.5 text-slate-400" />{l}</li>)}
    </ul>
  )
}

function VersionHistory({ versions, loading, error, crewNames }) {
  const [openVersion, setOpenVersion] = useState(null)
  if (loading) return <Loading />
  if (error) return <Alert tone="error">{error.message}</Alert>
  if (versions.length === 0) {
    return (
      <Card bodyClassName="">
        <EmptyState icon="history" title={tr('Belum ada versi yang disetujui', 'No approved version yet')}>{tr('Versi 1 dicatat saat Manajer Distribusi menyetujui rencana. Setiap perubahan yang disetujui menambah versi baru.', 'Version 1 is recorded when a Distribution Manager approves the plan. Every approved change adds a new version.')}</EmptyState>
      </Card>
    )
  }
  const crewName = (id) => crewNames[id] || tr('anggota kru', 'crew member')

  return (
    <ol className="relative space-y-3 border-l-2 border-slate-200 pl-6 text-sm">
      {versions.map((v, i) => {
        const previous = versions[i + 1] // newest first
        const trips = v.snapshot.trips || []
        const changed = previous ? snapshotDiff(previous.snapshot, v.snapshot) : []
        return (
          <li key={v.version} data-testid="plan-version" className="card relative p-4">
            <span className={`absolute top-6 -left-[33px] size-3.5 rounded-full border-2 border-white ${i === 0 ? 'bg-blue-600' : 'bg-slate-300'}`} aria-hidden="true" />
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-semibold text-slate-900">v{v.version}</span>
              {i === 0 && <Badge tone="blue">{tr('Saat ini', 'Current')}</Badge>}
              <span className="text-xs text-slate-500">{tr('disetujui oleh', 'approved by')} {v.createdBy || '—'} · {formatWib(v.createdAt)}</span>
              {v.change ? <Badge tone="indigo">{(kindLabel(v.change.kind) || titleCase(v.change.kind)).toLowerCase()} {tr('perubahan', 'change')}: “{v.change.reason}”</Badge>
                : <Badge tone="slate">{tr('persetujuan awal', 'initial approval')}</Badge>}
              <button type="button" onClick={() => setOpenVersion(openVersion === v.version ? null : v.version)} aria-expanded={openVersion === v.version}
                className="btn btn-ghost btn-sm ml-auto">{openVersion === v.version ? tr('Sembunyikan salinan', 'Hide snapshot') : tr('Tampilkan salinan', 'Show snapshot')}</button>
            </div>
            {changed.length > 0 && (
              <p className="mt-2 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-900">{tr('Berubah dari', 'Changed from')} v{previous.version}: {changed.map(([code, d]) => `${code} (${d.join(', ')})`).join('; ')}</p>
            )}
            {openVersion === v.version && (
              <div className="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-700">
                {trips.map((t) => (
                  <p key={t.code}>
                    <span className="font-mono font-medium">{t.code}</span> · {t.vehicle || tr('tanpa kendaraan', 'no vehicle')} · {t.trip_date} · {tr('berangkat', 'depart')} {formatWib(t.scheduled_depart_at)}
                    {' · '}{tr('kru', 'crew')}: {(t.crew || []).map((c) => `${crewName(c.crew_member_id)} (${c.role})`).join(', ') || '—'}
                    {' · '}{tr('membawa', 'carries')}: {(t.jobs || []).map((j) => j.shipment).join(', ') || '—'}
                  </p>
                ))}
                {(v.snapshot.shipments || []).map((s) => (
                  <p key={s.code} className="text-slate-500"><span className="font-mono">{s.code}</span> · {s.request} · {tr('jumlah', 'quantity')} {qtySummary(s.planned_qty)} · {titleCase(s.status)}</p>
                ))}
                {v.snapshot.violations_at_approval?.length > 0 && <div className="pt-1"><ViolationList violations={v.snapshot.violations_at_approval} /></div>}
              </div>
            )}
          </li>
        )
      })}
    </ol>
  )
}
