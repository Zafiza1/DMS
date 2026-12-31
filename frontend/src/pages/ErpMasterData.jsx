import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../api/client'
import Icon from '../components/Icon'
import { Alert, Badge, Card } from '../components/ui'
import { formatDateTime } from '../format'
import { tr } from '../i18n'
import { isActiveRun, runStatus } from './ErpModel'

const PATH = '/integrations/erp/master-data'
const KEY = ['erp', 'master-data']

const sectionName = (key) => ({
  warehouses: tr('Gudang', 'Warehouses'),
  sites: tr('Lokasi perusahaan', 'Company sites'),
  customers: tr('Pelanggan & alamat kirim', 'Customers & delivery addresses'),
  employees: tr('Karyawan', 'Employees'),
  requesters: tr('Nama pemohon', 'Requester names'),
}[key] ?? key)

/** Takes all master data of the ERP at once; the panels below it are for picking by hand. */
export default function ErpMasterData() {
  const qc = useQueryClient()
  const last = useQuery({
    queryKey: KEY,
    queryFn: () => api(PATH).then((r) => r.data ?? null),
    refetchInterval: (q) => (isActiveRun(q.state.data?.status) ? 3000 : false),
  })
  const pull = useMutation({ mutationFn: () => api(PATH, { method: 'POST' }), onSuccess: () => qc.invalidateQueries({ queryKey: KEY }) })
  const state = last.data
  const running = isActiveRun(state?.status)
  const status = state ? runStatus(state.status) : null

  return (
    <Card title={tr('Data induk dari ERP', 'Master data from the ERP')} className="mt-4"
      description={tr('Menarik semua gudang, lokasi, pelanggan beserta alamatnya, dan karyawan yang aktif di ERP. Berjalan sendiri setiap malam. Isian yang sudah ada di DMS tidak ditimpa, kecuali nama, jabatan, departemen, nomor HP, lokasi dan status karyawan yang mengikuti ERP.', 'Takes all warehouses, sites, customers with their addresses, and employees that are active in the ERP. Runs by itself every night. What DMS already holds is kept, except the name, position, department, mobile number, site and status of employees, which follow the ERP.')}>
      <button type="button" className="btn btn-primary" disabled={pull.isPending || running} onClick={() => pull.mutate()}>
        <Icon name="refresh" className={running ? 'animate-spin' : undefined} />
        {running ? tr('Sedang menarik data…', 'Taking the data…') : tr('Tarik semua data induk', 'Take all master data')}
      </button>
      {(pull.error || last.error) && <Alert tone="error" className="mt-3" role="alert">{(pull.error || last.error).message}</Alert>}
      {state && (
        <div className="mt-3 text-sm text-slate-700" role="status">
          <p><Badge tone={status.tone}>{status.label}</Badge> {formatDateTime(state.finishedAt || state.startedAt)}</p>
          <ul className="mt-2 space-y-1">
            {Object.entries(state.sections ?? {}).map(([key, s]) => (
              <li key={key}>
                <span className="font-medium text-slate-900">{sectionName(key)}</span>:{' '}
                {s.error
                  ? <span className="text-red-700">{s.error}</span>
                  : [
                      `${s.created} ${tr('baru', 'new')}`, `${s.linked} ${tr('dihubungkan', 'linked')}`, `${s.updated} ${tr('diperbarui', 'updated')}`, `${s.unchanged} ${tr('tetap', 'unchanged')}`,
                      s.inactive > 0 && `${s.inactive} ${tr('nonaktif di ERP, dilewati', 'inactive in the ERP, left out')}`, s.failed > 0 && `${s.failed} ${tr('gagal', 'failed')}`,
                    ].filter(Boolean).join(' · ')}
              </li>
            ))}
          </ul>
          {state.newDepartments?.length > 0 && (
            <Alert tone="info" className="mt-3">{tr('Departemen baru dari ERP', 'New departments from the ERP')}: {state.newDepartments.join(', ')}</Alert>
          )}
          {state.newCrew > 0 && <p className="mt-2">{tr(`${state.newCrew} sopir dan kernet baru terdaftar dari ERP. Isi SIM setiap sopir sebelum ditugaskan.`, `${state.newCrew} new drivers and helpers from the ERP. Enter each driver's licence before planning them.`)}</p>}
          {state.employeePhones > 0 && <p className="mt-2">{tr(`${state.employeePhones} karyawan punya nomor HP di ERP.`, `${state.employeePhones} employees have a mobile number in the ERP.`)}</p>}
          {state.employeePhones === 0 && (
            <Alert tone="warning" className="mt-3">{tr('ERP tidak mengirim nomor HP karyawan. Minta tim ERP menambahkannya ke API karyawan.', 'The ERP sent no mobile numbers of employees. Ask the ERP team to add them to its employee API.')}</Alert>
          )}
        </div>
      )}
    </Card>
  )
}
