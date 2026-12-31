import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import Icon from '../components/Icon'
import { Alert, Badge, Card, EmptyState, Loading, PageHeader, Pagination, Segmented } from '../components/ui'
import { formatDateTime } from '../format'
import { useKeptState } from '../keptFilters'
import { tr } from '../i18n'
import {
  RUN_STATUSES, isActiveRun, itemOutcome, reasonText, runCounts, runDuration, runStatus, triggerLabel,
} from './ErpModel'

const POLL_MS = 3000

/** SCR-15 (T-081, API-SPEC §5.8): ERP sync status, "Sync now", run log with per-document outcomes, quarantine. */
export default function ErpSync() {
  const { can } = useAuth()
  const qc = useQueryClient()
  const [tab, setTab] = useState('runs')

  const status = useQuery({
    queryKey: ['erp', 'status'],
    queryFn: () => api('/integrations/erp/status').then((r) => r.data),
    refetchInterval: (q) => (isActiveRun(q.state.data?.lastRun?.status) ? POLL_MS : 60_000),
  })
  const s = status.data

  const sync = useMutation({
    mutationFn: () => api('/integrations/erp/sync', { method: 'POST' }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['erp'] })
    },
  })
  const running = isActiveRun(s?.lastRun?.status)

  if (!can('erp:log-view')) {
    return <Alert tone="warning" role="alert">{tr('Anda tidak memiliki akses ke integrasi ERP.', 'You do not have access to the ERP integration.')}</Alert>
  }

  return (
    <div>
      <PageHeader
        title={tr('Integrasi ERP', 'ERP integration')}
        description={tr('Permintaan dari ERP ditarik otomatis secara terjadwal. Pantau hasil setiap sinkronisasi dan dokumen yang dikarantina.', 'Requests are pulled from the ERP on a schedule. Follow each run and the quarantined documents.')}
        meta={s?.mock && <Badge tone="amber" title={tr('Data contoh ERP aktif: data bukan dari ERP sungguhan', 'Mock ERP driver: data is not from the real ERP')}>{tr('Data contoh', 'Sample data')}</Badge>}
        actions={(
          <>
            {can('erp:connection') && <Link to="/integrations/erp/connection" className="btn btn-secondary"><Icon name="shield" />{tr('Pengaturan koneksi', 'Connection settings')}</Link>}
            {can('erp:sync') && (
              <button type="button" className="btn btn-primary" disabled={sync.isPending || running || !s?.connected} onClick={() => sync.mutate()}
                title={!s?.connected ? tr('Koneksi ERP belum diatur', 'ERP connection not configured') : undefined}>
                <Icon name="refresh" className={running ? 'animate-spin' : undefined} />
                {running ? tr('Sinkronisasi berjalan…', 'Sync running…') : sync.isPending ? tr('Memulai…', 'Starting…') : tr('Sinkronkan sekarang', 'Sync now')}
              </button>
            )}
          </>
        )}
      />

      {sync.error && <Alert tone="error" role="alert" className="mb-3">{sync.error.message}</Alert>}
      {status.error && <Alert tone="error" className="mb-3">{tr('Status ERP tidak dapat dimuat', 'ERP status could not be loaded')}: {status.error.message}</Alert>}
      {s?.banner && <Alert tone="warning" role="alert" className="mb-3" title={tr('Perlu perhatian', 'Needs attention')}>{s.banner.message}</Alert>}

      {status.isLoading ? <Loading /> : s && <StatusTiles s={s} />}
      {s?.deliveryUpdates?.enabled && <DeliveryUpdates d={s.deliveryUpdates} />}

      <div className="mt-3">
        <Segmented label={tr('Bagian', 'Section')} value={tab} onChange={setTab} options={[
          ['runs', tr('Riwayat sinkronisasi', 'Sync runs')],
          ['quarantine', tr('Karantina', 'Quarantine'), s?.quarantined || null],
        ]} />
      </div>
      <div className="mt-4">
        {tab === 'runs' ? <RunLog polling={running} /> : <Quarantine canRetry={can('erp:quarantine-retry')} />}
      </div>
    </div>
  )
}

function Tile({ label, children, hint }) {
  return (
    <div className="card p-4">
      <p className="text-xs font-medium text-slate-500">{label}</p>
      <div className="mt-1 text-base font-semibold text-slate-900">{children}</div>
      {hint && <p className="mt-0.5 text-xs text-slate-500">{hint}</p>}
    </div>
  )
}

function StatusTiles({ s }) {
  const last = s.lastRun ? runStatus(s.lastRun.status) : null
  return (
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <Tile label={tr('Koneksi', 'Connection')} hint={s.mock ? tr('Sumber contoh', 'Mock driver') : s.erpDriver?.toUpperCase()}>
        {s.connected ? <Badge tone="emerald" dot>{tr('Terhubung', 'Configured')}</Badge> : <Badge tone="slate" dot>{tr('Belum diatur', 'Not configured')}</Badge>}
      </Tile>
      <Tile label={tr('Sinkronisasi terakhir', 'Last run')} hint={s.lastRun?.finishedAt ? formatDateTime(s.lastRun.finishedAt) : s.lastRun ? tr('Belum selesai', 'Not finished') : null}>
        {last ? <Badge tone={last.tone} dot>{last.label}</Badge> : <span className="text-slate-500">{tr('Belum pernah', 'Never')}</span>}
      </Tile>
      <Tile label={tr('Jadwal berikutnya', 'Next scheduled run')}>
        {s.nextRunAt ? formatDateTime(s.nextRunAt) : <span className="text-slate-500">—</span>}
      </Tile>
      <Tile label={tr('Dokumen dikarantina', 'Quarantined documents')} hint={s.unidentifiedPayloads ? tr(`${s.unidentifiedPayloads} tidak teridentifikasi`, `${s.unidentifiedPayloads} unidentified`) : null}>
        <span className={s.quarantined ? 'text-amber-700' : undefined}>{s.quarantined}</span>
      </Tile>
    </div>
  )
}

/** The other direction: delivery steps the DMS reports to the ERP by itself. */
function DeliveryUpdates({ d }) {
  return (
    <div className="card mt-3 p-4 text-sm text-slate-700">
      <p>
        <span className="font-medium text-slate-900">{tr('Status pengiriman ke ERP', 'Delivery status to the ERP')}</span>:{' '}
        {d.lastSentAt ? `${tr('terakhir terkirim', 'last sent')} ${formatDateTime(d.lastSentAt)}` : tr('belum ada yang terkirim', 'nothing sent yet')} · {d.pending} {tr('menunggu', 'waiting')}
      </p>
      {d.error && <p className="mt-1 text-red-700">{tr('Pengiriman terakhir gagal dan dicoba lagi otomatis', 'The last attempt failed and is repeated by itself')}: {d.error}</p>}
      {d.refused > 0 && <p className="mt-1 text-amber-700">{d.refused} {tr('status ditolak ERP dalam 7 hari terakhir', 'updates refused by the ERP in the last 7 days')}: {d.refusedOrders.join(', ')}</p>}
    </div>
  )
}

function RunLog({ polling }) {
  const { user } = useAuth()
  const [statusFilter, setStatusFilter] = useKeptState(user?.id, 'erp-runs-status', '')
  const [trigger, setTrigger] = useKeptState(user?.id, 'erp-runs-trigger', '')
  const [cursor, setCursor] = useState(null)
  const [open, setOpen] = useState(null)
  const qs = new URLSearchParams({ limit: '20' })
  if (statusFilter) qs.set('status', statusFilter)
  if (trigger) qs.set('trigger', trigger)
  if (cursor) qs.set('cursor', cursor)
  const runs = useQuery({
    queryKey: ['erp', 'runs', qs.toString()],
    queryFn: () => api(`/integrations/erp/sync-runs?${qs}`),
    refetchInterval: polling ? POLL_MS : false,
  })
  const rows = runs.data?.data || []
  const filter = (setter) => (e) => { setCursor(null); setter(e.target.value) }

  return (
    <Card title={tr('Riwayat sinkronisasi', 'Sync runs')} bodyClassName=""
      actions={(
        <div className="flex flex-wrap gap-2 text-sm">
          <select aria-label="Status" value={statusFilter} onChange={filter(setStatusFilter)} className="input w-auto py-1.5">
            <option value="">{tr('Semua status', 'All statuses')}</option>
            {RUN_STATUSES.map((v) => <option key={v} value={v}>{runStatus(v).label}</option>)}
          </select>
          <select aria-label={tr('Pemicu', 'Trigger')} value={trigger} onChange={filter(setTrigger)} className="input w-auto py-1.5">
            <option value="">{tr('Semua pemicu', 'All triggers')}</option>
            <option value="schedule">{triggerLabel('schedule')}</option>
            <option value="manual">{triggerLabel('manual')}</option>
          </select>
        </div>
      )}>
      {runs.error && <Alert tone="error" className="m-4">{runs.error.message}</Alert>}
      {runs.isLoading ? <Loading /> : rows.length === 0 ? (
        <EmptyState icon="refresh" title={tr('Belum ada sinkronisasi', 'No sync runs yet')}>
          {statusFilter || trigger ? tr('Ubah atau hapus filter.', 'Change or clear the filters.') : tr('Hasil setiap sinkronisasi ERP akan tampil di sini.', 'Each ERP run will be listed here.')}
        </EmptyState>
      ) : (
        <ul className="divide-y divide-line">
          {rows.map((r) => {
            const st = runStatus(r.status)
            const expanded = open === r.id
            return (
              <li key={r.id}>
                <button type="button" aria-expanded={expanded} onClick={() => setOpen(expanded ? null : r.id)}
                  className="flex w-full flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-left hover:bg-slate-50">
                  <Icon name={expanded ? 'chevronDown' : 'chevronRight'} className="size-4 text-slate-400" />
                  <span className="w-40 text-sm font-medium text-slate-900">{formatDateTime(r.startedAt || r.queuedAt)}</span>
                  <Badge tone={st.tone} dot>{st.label}</Badge>
                  <span className="text-xs text-slate-500">{triggerLabel(r.trigger)}{r.triggeredBy ? ` · ${r.triggeredBy}` : ''}{runDuration(r.startedAt, r.finishedAt) ? ` · ${runDuration(r.startedAt, r.finishedAt)}` : ''}</span>
                  <span className="flex-1 text-right text-sm text-slate-600">{runCounts(r)}</span>
                </button>
                {r.errorCode && <p className="px-12 pb-3 text-sm text-red-700">{reasonText(r.errorCode)}{r.errorMessage ? ` — ${r.errorMessage}` : ''}</p>}
                {expanded && <RunItems id={r.id} polling={isActiveRun(r.status)} />}
              </li>
            )
          })}
        </ul>
      )}
      <Pagination meta={runs.data?.meta} onGo={setCursor} />
    </Card>
  )
}

function RunItems({ id, polling }) {
  const run = useQuery({
    queryKey: ['erp', 'run', id],
    queryFn: () => api(`/integrations/erp/sync-runs/${id}`).then((r) => r.data),
    refetchInterval: polling ? POLL_MS : false,
  })
  if (run.isLoading) return <div className="px-12 pb-4"><Loading /></div>
  if (run.error) return <Alert tone="error" className="mx-12 mb-3">{run.error.message}</Alert>
  const items = run.data?.items || []
  if (!items.length) return <p className="px-12 pb-4 text-sm text-slate-500">{tr('Tidak ada dokumen di sinkronisasi ini.', 'No documents in this run.')}</p>
  return (
    <div className="overflow-x-auto px-4 pb-4 sm:px-12">
      <TableColumns id="erp-run-items"><table className="table w-full text-sm">
        <caption className="sr-only">{tr('Dokumen dalam sinkronisasi', 'Documents in the run')}</caption>
        <thead><tr>
          <th scope="col">{tr('Dokumen', 'Document')}</th><th scope="col">{tr('Revisi', 'Revision')}</th>
          <th scope="col">{tr('Hasil', 'Outcome')}</th><th scope="col">{tr('Keterangan', 'Reason')}</th><th scope="col">{tr('Permintaan', 'Request')}</th>
        </tr></thead>
        <tbody>
          {items.map((it, i) => {
            const o = itemOutcome(it.outcome)
            return (
              <tr key={`${it.docType}-${it.docNo}-${i}`}>
                <td className="font-mono">{it.docType} {it.docNo}</td>
                <td>{it.revision ?? '—'}</td>
                <td><Badge tone={o.tone}>{o.label}</Badge></td>
                <td>{reasonText(it.reasonCode) || '—'}{it.fieldNames?.length ? <span className="text-xs text-slate-500"> ({it.fieldNames.join(', ')})</span> : null}</td>
                <td>{it.requestId ? <Link to={`/requests/${it.requestId}`} className="text-blue-600 hover:text-blue-800">{tr('Buka', 'Open')}</Link> : '—'}</td>
              </tr>
            )
          })}
        </tbody>
      </table></TableColumns>
      {run.data?.itemsTruncated && <p className="mt-2 text-xs text-slate-500">{tr('Hanya sebagian dokumen ditampilkan.', 'Only part of the documents is shown.')}</p>}
    </div>
  )
}

function Quarantine({ canRetry }) {
  const qc = useQueryClient()
  const [cursor, setCursor] = useState(null)
  const list = useQuery({
    queryKey: ['erp', 'quarantine', cursor],
    queryFn: () => api(`/integrations/erp/quarantine?limit=20${cursor ? `&cursor=${encodeURIComponent(cursor)}` : ''}`),
  })
  const retry = useMutation({
    mutationFn: (id) => api(`/integrations/erp/quarantine/${id}/retry`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['erp'] }),
  })
  const rows = list.data?.data || []
  return (
    <Card title={tr('Dokumen dikarantina', 'Quarantined documents')} bodyClassName=""
      description={tr('Dokumen yang gagal berulang kali tidak dibaca lagi sampai dicoba ulang. Perbaiki data di ERP dulu, lalu coba lagi.', 'Documents that failed repeatedly are skipped until retried. Fix the data in the ERP first, then retry.')}>
      {retry.error && <Alert tone="error" role="alert" className="m-4">{retry.error.message}</Alert>}
      {retry.isSuccess && <Alert tone="info" className="m-4">{tr('Dokumen akan dibaca ulang pada sinkronisasi berikutnya.', 'The document will be read again on the next run.')}</Alert>}
      {list.error && <Alert tone="error" className="m-4">{list.error.message}</Alert>}
      {list.isLoading ? <Loading /> : rows.length === 0 ? (
        <EmptyState icon="checkCircle" title={tr('Tidak ada dokumen dikarantina', 'No quarantined documents')} />
      ) : (
        <TableColumns id="erp-quarantine">
          <table className="table w-full text-sm">
            <caption className="sr-only">{tr('Dokumen dikarantina', 'Quarantined documents')}</caption>
            <thead><tr>
              <th scope="col">{tr('Dokumen', 'Document')}</th><th scope="col">{tr('Alasan', 'Reason')}</th>
              <th scope="col">{tr('Gagal', 'Failures')}</th><th scope="col">{tr('Dikarantina', 'Quarantined')}</th>{canRetry && <th scope="col"><span className="sr-only">{tr('Aksi', 'Action')}</span></th>}
            </tr></thead>
            <tbody>
              {rows.map((q) => (
                <tr key={q.id}>
                  <td className="font-mono">{q.docType} {q.docNo}{q.lastRevision != null ? <span className="text-xs text-slate-500"> rev {q.lastRevision}</span> : null}</td>
                  <td>{reasonText(q.reasonCode)}</td>
                  <td>{q.consecutiveFailures}×</td>
                  <td>{formatDateTime(q.quarantinedAt)}</td>
                  {canRetry && (
                    <td className="text-right">
                      <button type="button" className="btn btn-secondary btn-sm" disabled={retry.isPending} onClick={() => retry.mutate(q.id)}>
                        <Icon name="refresh" className="size-3.5" />{tr('Coba lagi', 'Retry')}
                      </button>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </TableColumns>
      )}
      <Pagination meta={list.data?.meta} onGo={setCursor} />
    </Card>
  )
}
