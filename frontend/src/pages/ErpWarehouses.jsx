import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { Alert, Badge, Card } from '../components/ui'
import { tr } from '../i18n'
import { reasonText } from './ErpModel'

const STATUS = {
  linked: ['emerald', () => tr('Terhubung', 'Linked')],
  match: ['amber', () => tr('Nama sama di DMS', 'Same name in DMS')],
  new: ['slate', () => tr('Belum ada di DMS', 'Not in DMS yet')],
}

/** ERP records next to the DMS location master; the reader picks which ones DMS uses. `path` is also the key of the rows in the answer. */
function ErpPicker({ path, title, description, loadLabel, emptyText, invalidates }) {
  const qc = useQueryClient()
  const [chosen, setChosen] = useState([])
  const key = ['erp', path]
  const list = useQuery({ queryKey: key, queryFn: () => api(`/integrations/erp/${path}`).then((r) => r.data), enabled: false, retry: false })
  const save = useMutation({
    mutationFn: () => api(`/integrations/erp/${path}`, { method: 'POST', body: { codes: chosen } }).then((r) => r.data),
    onSuccess: (data) => {
      if (data.ok) { qc.setQueryData(key, data); setChosen([]) }
      return Promise.all(invalidates.map((k) => qc.invalidateQueries({ queryKey: [k] })))
    },
  })
  const rows = list.data?.[path] || []
  const failure = [list.data, save.data].find((d) => d?.ok === false)
  const toggle = (code) => setChosen((c) => (c.includes(code) ? c.filter((x) => x !== code) : [...c, code]))

  return (
    <Card title={title} className="mt-3"
      description={description}
      actions={<button type="button" className="btn btn-secondary" disabled={list.isFetching} onClick={() => list.refetch()}>{list.isFetching ? tr('Mengambil…', 'Loading…') : loadLabel}</button>}
      bodyClassName="">
      {(failure || list.error || save.error) && (
        <div className="p-4"><Alert tone="error" role="alert">{failure ? reasonText(failure.error) : (list.error || save.error).message}</Alert></div>
      )}
      {list.data?.ok && rows.length === 0 && <p className="p-4 text-sm text-slate-500">{emptyText}</p>}
      {rows.length > 0 && (
        <>
          <ul className="divide-y divide-slate-100 text-sm">
            {rows.map((w) => (
              <li key={w.code} className="flex flex-wrap items-center gap-3 px-4 py-2.5">
                <label className="flex min-w-48 items-center gap-2 font-medium text-slate-900">
                  <input type="checkbox" disabled={w.status === 'linked'} checked={w.status === 'linked' || chosen.includes(w.code)} onChange={() => toggle(w.code)} />
                  {w.name}
                </label>
                <Badge tone={STATUS[w.status][0]} dot>{STATUS[w.status][1]()}</Badge>
                {!w.isActive && <Badge tone="slate">{tr('Nonaktif di ERP', 'Inactive in the ERP')}</Badge>}
                {w.location && <Link to={`/locations/${w.location.id}`} className="text-blue-700 hover:underline">{w.location.code} · {w.location.name}</Link>}
                {w.address && <span className="basis-full pl-6 text-xs text-slate-500">{w.address}</span>}
              </li>
            ))}
          </ul>
          <div className="flex justify-end border-t border-line px-4 py-3">
            <button type="button" className="btn btn-primary" disabled={chosen.length === 0 || save.isPending} onClick={() => save.mutate()}>
              {save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Hubungkan yang dipilih', 'Link selected')}
            </button>
          </div>
        </>
      )}
    </Card>
  )
}

export default function ErpWarehouses() {
  return (
    <ErpPicker path="warehouses" invalidates={['locations']} title={tr('Gudang dari ERP', 'Warehouses from the ERP')}
      description={tr('Pilih gudang yang dipakai DMS. Gudang dengan nama sama dihubungkan, yang lain ditambahkan ke Lokasi.', 'Choose the warehouses DMS uses. One with the same name is linked, others are added to Locations.')}
      loadLabel={tr('Ambil daftar gudang', 'Get warehouses')} emptyText={tr('ERP tidak memiliki gudang.', 'The ERP has no warehouses.')} />
  )
}

export function ErpCustomers() {
  return (
    <ErpPicker path="customers" invalidates={['locations', 'customers']} title={tr('Pelanggan dari ERP', 'Customers from the ERP')}
      description={tr('Pilih alamat kirim yang dipakai DMS. Pelanggan dan lokasinya dihubungkan bila namanya sama, atau ditambahkan. Data yang sudah ada tidak diubah. Pelanggan dan alamat baru dari SO disalin otomatis saat sinkronisasi.', 'Choose the delivery addresses DMS uses. The customer and its location are linked when the name is the same, or added. Existing data is not changed. New customers and addresses of sales orders are copied during the sync.')}
      loadLabel={tr('Ambil daftar pelanggan', 'Get customers')} emptyText={tr('ERP tidak memiliki pelanggan.', 'The ERP has no customers.')} />
  )
}
