import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api/client'
import Icon from '../components/Icon'
import { Alert, Card } from '../components/ui'
import { formatDateTime } from '../format'
import { tr } from '../i18n'

const PATH = '/integrations/erp/status-key'

/** The key with which the ERP reads delivery statuses from the DMS. It is shown once, right after it is made. */
export default function ErpStatusKey({ current }) {
  const qc = useQueryClient()
  const [copied, setCopied] = useState(false)
  const refresh = () => { setCopied(false); qc.invalidateQueries({ queryKey: ['erp', 'connection'] }) }
  const issue = useMutation({ mutationFn: () => api(PATH, { method: 'POST' }).then((r) => r.data.key), onSuccess: refresh })
  const revoke = useMutation({ mutationFn: () => api(PATH, { method: 'DELETE' }), onSuccess: () => { issue.reset(); refresh() } })
  const busy = issue.isPending || revoke.isPending
  const error = issue.error || revoke.error
  const sure = (text) => !current || window.confirm(text)
  const copy = () => navigator.clipboard?.writeText(issue.data).then(() => setCopied(true), () => {})

  return (
    <Card title={tr('Status pengiriman untuk ERP', 'Delivery status for the ERP')} className="mt-4"
      description={tr('ERP membaca tahap pengiriman SO dari DMS dengan kunci ini. Kunci hanya bisa membaca status, tidak bisa mengubah apa pun.', 'The ERP reads the delivery stage of its sales orders from the DMS with this key. It can only read statuses, never change anything.')}>
      <p className="text-sm text-slate-700">{tr('Alamat', 'Address')}: <code className="break-all">{`${window.location.origin}/api/v1/erp/delivery-status`}</code></p>
      <p className="mt-1 text-sm text-slate-700">
        {current
          ? <>{tr('Kunci aktif', 'Active key')}: <code>{current.prefix}…</code> · {tr('dibuat', 'made')} {formatDateTime(current.issuedAt)} · {current.lastUsedAt ? `${tr('terakhir dipakai', 'last used')} ${formatDateTime(current.lastUsedAt)}` : tr('belum pernah dipakai', 'never used')}</>
          : tr('Belum ada kunci.', 'No key yet.')}
      </p>
      {issue.data && (
        <Alert tone="success" className="mt-3" role="status">
          <p>{tr('Salin kunci ini sekarang. Setelah halaman ditutup, kunci tidak bisa dilihat lagi.', 'Copy this key now. It cannot be shown again once you leave this page.')}</p>
          <code className="mt-1 block break-all">{issue.data}</code>
          <button type="button" className="btn btn-secondary btn-sm mt-2" onClick={copy}>{copied ? tr('Tersalin', 'Copied') : tr('Salin kunci', 'Copy key')}</button>
        </Alert>
      )}
      {error && <Alert tone="error" className="mt-3" role="alert">{error.message}</Alert>}
      <div className="mt-3 flex flex-wrap gap-2">
        <button type="button" className="btn btn-secondary" disabled={busy}
          onClick={() => sure(tr('Kunci lama langsung tidak berlaku dan ERP berhenti membaca status sampai kunci baru dipasang. Lanjutkan?', 'The old key stops working at once, and the ERP reads no statuses until the new key is set. Continue?')) && issue.mutate()}>
          <Icon name="shield" />{current ? tr('Ganti kunci', 'Replace key') : tr('Buat kunci', 'Make a key')}
        </button>
        {current && (
          <button type="button" className="btn btn-ghost" disabled={busy}
            onClick={() => sure(tr('ERP tidak bisa lagi membaca status pengiriman. Cabut kunci?', 'The ERP will no longer be able to read delivery statuses. Revoke the key?')) && revoke.mutate()}>
            {tr('Cabut kunci', 'Revoke key')}
          </button>
        )}
      </div>
    </Card>
  )
}
