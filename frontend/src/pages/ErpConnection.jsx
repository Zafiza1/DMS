import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api/client'
import Icon from '../components/Icon'
import { Alert, Badge, Card, Loading, PageHeader } from '../components/ui'
import { formatDateTime } from '../format'
import { tr } from '../i18n'
import ErpMasterData from './ErpMasterData'
import ErpStatusKey from './ErpStatusKey'
import ErpWarehouses, { ErpCustomers } from './ErpWarehouses'
import { AUTH_TYPES, MAX_INTERVAL, MIN_INTERVAL, connectionBody, needsNewSecret, reasonText, toConnectionForm } from './ErpModel'

/** Field-level messages for the URL policy issues (T-071): the server message stays the fallback. */
const URL_ISSUES = {
  HOST_NOT_ALLOWED: ['Host tidak ada di daftar yang diizinkan server. Minta tim infrastruktur menambahkannya.', 'Host is not on the server allow-list. Ask the infrastructure team to add it.'],
  PORT_NOT_ALLOWED: ['Port ini tidak diizinkan.', 'This port is not allowed.'],
  URL_INSECURE: ['Gunakan alamat https://.', 'Use an https:// address.'],
}

/** SCR-19 (T-081, T-071, API-SPEC §5.8): ERP connection settings, Super Admin only. The secret is write-only. */
export default function ErpConnection() {
  const conn = useQuery({ queryKey: ['erp', 'connection'], queryFn: () => api('/integrations/erp/connection').then((r) => r.data) })
  if (conn.isLoading) return <Loading />
  if (conn.error) return <Alert tone="error" role="alert">{conn.error.status === 403 ? tr('Hanya Super Admin yang dapat mengatur koneksi ERP.', 'Only a Super Admin can manage the ERP connection.') : conn.error.message}</Alert>
  return <ConnectionEditor saved={conn.data} />
}

function ConnectionEditor({ saved }) {
  const qc = useQueryClient()
  const [form, setForm] = useState(() => toConnectionForm(saved))
  const [done, setDone] = useState(false)
  const set = (key) => (e) => { setDone(false); setForm((f) => ({ ...f, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })) }

  const save = useMutation({
    mutationFn: () => api('/integrations/erp/connection', { method: 'PUT', body: connectionBody(form) }),
    onSuccess: (res) => {
      qc.setQueryData(['erp', 'connection'], res.data)
      qc.invalidateQueries({ queryKey: ['erp', 'status'] })
      setForm((f) => ({ ...f, secret: '' }))
      setDone(true)
    },
  })
  const test = useMutation({ mutationFn: () => api('/integrations/erp/connection/test', { method: 'POST' }).then((r) => r.data) })

  const secretNeeded = needsNewSecret(saved, form)
  const issue = save.error?.issue
  const urlProblem = issue && URL_ISSUES[issue] ? tr(...URL_ISSUES[issue]) : save.error?.errors?.base_url
  const secretProblem = save.error?.code === 'SECRET_REQUIRED_FOR_NEW_HOST' ? save.error.message : save.error?.errors?.secret
  const otherError = save.error && !urlProblem && !secretProblem ? save.error.message : null
  const input = 'input'

  return (
    <div>
      <PageHeader
        back={{ to: '/integrations/erp', label: tr('Integrasi ERP', 'ERP integration') }}
        title={tr('Koneksi ERP', 'ERP connection')}
        meta={saved?.isActive ? <Badge tone="emerald" dot>{tr('Aktif', 'Active')}</Badge> : <Badge tone="slate" dot>{tr('Nonaktif', 'Inactive')}</Badge>}
        description={tr(`Sistem: ${saved?.system || 'ERP'}. Alamat harus https dan terdaftar di daftar host yang diizinkan server. Kunci rahasia tidak pernah ditampilkan kembali.`, `System: ${saved?.system || 'ERP'}. The address must be https and on the server allow-list. The secret is never shown again.`)}
      />
      <div className="grid items-start gap-3 lg:grid-cols-3">
        <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label={tr('Pengaturan koneksi ERP', 'ERP connection settings')}
          className="card grid gap-3 p-4 text-sm sm:grid-cols-2 sm:p-4 lg:col-span-2">
          <label className="flex flex-col gap-1 sm:col-span-2">
            <span className="text-xs text-gray-500">{tr('Alamat dasar (base URL) *', 'Base URL *')}</span>
            <input type="url" required maxLength={255} value={form.baseUrl} onChange={set('baseUrl')} placeholder="https://erp.perusahaan.co.id/api" className={`${input} font-mono`} />
            {urlProblem && <span className="text-xs font-medium text-red-600">{urlProblem}</span>}
          </label>
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{tr('Jenis autentikasi *', 'Authentication *')}</span>
            <select value={form.authType} onChange={set('authType')} className={input}>
              {AUTH_TYPES.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
            </select>
          </label>
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{tr(`Interval sinkronisasi (menit, ${MIN_INTERVAL}–${MAX_INTERVAL}) *`, `Sync interval (minutes, ${MIN_INTERVAL}–${MAX_INTERVAL}) *`)}</span>
            <input type="number" required min={MIN_INTERVAL} max={MAX_INTERVAL} step={1} value={form.intervalMinutes} onChange={set('intervalMinutes')} className={input} />
            {save.error?.errors?.interval_minutes && <span className="text-xs font-medium text-red-600">{save.error.errors.interval_minutes}</span>}
          </label>
          <label className="flex flex-col gap-1 sm:col-span-2">
            <span className="text-xs text-gray-500">{secretNeeded ? tr('Kunci rahasia baru * (wajib karena host berubah)', 'New secret * (required because the host changed)') : tr('Kunci rahasia (kosongkan untuk tetap memakai yang tersimpan)', 'Secret (leave empty to keep the stored one)')}</span>
            <input type="password" autoComplete="new-password" minLength={8} maxLength={4096} required={secretNeeded} value={form.secret} onChange={set('secret')}
              placeholder={saved?.hasSecret && !secretNeeded ? '••••••••' : ''} className={`${input} font-mono`} />
            <span className="text-xs text-slate-500">
              {saved?.hasSecret
                ? tr(`Tersimpan${saved.secretChangedAt ? `, diganti ${formatDateTime(saved.secretChangedAt)}` : ''}. Mengganti host membuang kunci lama.`, `Stored${saved.secretChangedAt ? `, changed ${formatDateTime(saved.secretChangedAt)}` : ''}. Changing the host discards the old secret.`)
                : tr('Belum ada kunci rahasia tersimpan.', 'No secret stored yet.')}
            </span>
            {secretProblem && <span className="text-xs font-medium text-red-600">{secretProblem}</span>}
          </label>
          <label className="flex items-center gap-2 sm:col-span-2">
            <input type="checkbox" checked={form.isActive} onChange={set('isActive')} />
            <span>{tr('Aktifkan sinkronisasi terjadwal', 'Enable scheduled sync')}</span>
          </label>
          <div className="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 sm:col-span-2">
            <button type="submit" className="btn btn-primary" disabled={save.isPending}>
              <Icon name="save" />{save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Simpan koneksi', 'Save connection')}
            </button>
            {done && <span role="status" className="inline-flex items-center gap-1 font-medium text-emerald-700"><Icon name="checkCircle" />{tr('Tersimpan', 'Saved')}</span>}
            {otherError && <span role="alert" className="text-red-600">{otherError}</span>}
          </div>
        </form>

        <Card title={tr('Uji koneksi', 'Test connection')} description={tr('Mencoba menghubungi ERP dengan pengaturan yang tersimpan (simpan dulu bila ada perubahan).', 'Pings the ERP with the saved settings (save your changes first).')}>
          <button type="button" className="btn btn-secondary w-full" disabled={test.isPending} onClick={() => test.mutate()}>
            <Icon name="zap" />{test.isPending ? tr('Menguji…', 'Testing…') : tr('Uji koneksi', 'Test connection')}
          </button>
          {test.data?.ok === true && test.data.missingRights?.length > 0 && (
            <Alert tone="warning" className="mt-3" role="alert">
              {tr('Koneksi berhasil, tetapi API key belum punya hak', 'Connection works, but the API key lacks the right')}: {test.data.missingRights.join(', ')}.
              {test.data.missingRights.includes('sales_orders.read') && ` ${tr('Tanpa sales_orders.read sinkronisasi pasti gagal.', 'Without sales_orders.read every sync fails.')}`}
            </Alert>
          )}
          {test.data?.ok === true && !test.data.missingRights?.length && <Alert tone="success" className="mt-3" role="status">{tr('Koneksi berhasil.', 'Connection works.')}</Alert>}
          {test.data?.ok === false && <Alert tone="error" className="mt-3" role="alert">{reasonText(test.data.error) || tr('Koneksi gagal.', 'Connection failed.')}</Alert>}
          {test.error && <Alert tone="error" className="mt-3" role="alert">{test.error.message}</Alert>}
        </Card>
      </div>
      {saved?.baseUrl && <ErpStatusKey current={saved.statusKey} />}
      {saved?.hasSecret && <><ErpMasterData /><ErpWarehouses /><ErpCustomers /></>}
    </div>
  )
}
