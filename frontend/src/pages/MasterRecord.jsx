import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Navigate, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { listDepartments } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, ErrorState, Field, LoadingState } from '../components/feedback'
import { Badge, Card, PageHeader, Segmented } from '../components/ui'
import { tr } from '../i18n'
import EmployeeCrewCard from './EmployeeCrewCard'
import { FLEET_MAINTAINERS, retryNetworkOnly } from './FleetModel'
import { MASTERS, isLocked, toBody, toValues } from './MasterModel'
import { apiFieldErrors } from './RequestModel'

/** One customer or employee: add, edit, activate or deactivate. Read-only without the manage permission. */
export default function MasterRecord({ kind }) {
  const { id } = useParams()
  const master = MASTERS[kind]
  const { can } = useAuth()
  const allowed = can(id ? master.view : master.manage)
  const record = useQuery({ queryKey: [kind, 'record', id], queryFn: () => api(`/${kind}/${id}`), enabled: Boolean(id) && allowed, retry: retryNetworkOnly })

  if (!allowed) return <Navigate to="/" replace />
  if (id && record.isLoading) return <LoadingState label={tr('Memuat data…', 'Loading data…')} />
  if (id && !record.data) return <ErrorState error={record.error} onRetry={() => record.refetch()} title={tr('Data tidak dapat dimuat', 'The data could not be loaded')} />
  return <RecordForm kind={kind} master={master} row={record.data?.data} readOnly={!can(master.manage)} />
}

function RecordForm({ kind, master, row, readOnly }) {
  const editing = Boolean(row)
  const fromErp = Boolean(row?.erpEmployeeId)
  const { can } = useAuth()
  const [crewRole, setCrewRole] = useState('')
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [values, setValues] = useState(() => toValues(master, row))
  const [missing, setMissing] = useState({})
  const hasDepartment = master.fields.some((f) => f.type === 'department')
  const departments = useQuery({ queryKey: ['departments'], queryFn: listDepartments, staleTime: 300000, enabled: hasDepartment })

  const save = useMutation({
    mutationFn: (body) => (editing ? api(`/${kind}/${row.id}`, { method: 'PATCH', body }) : api(`/${kind}`, { method: 'POST', body })),
    onSuccess: (response, body) => {
      qc.invalidateQueries({ queryKey: [kind] })
      // Activating or deactivating stays on the record; saving the form returns to the list.
      if ('is_active' in body) qc.setQueryData([kind, 'record', row.id], response)
      else if (crewRole) navigate(`/fleet/crew/new?employee=${response.data.id}&role=${crewRole}`)
      else navigate(`/${kind}`)
    },
  })
  const errors = { ...apiFieldErrors(save.error), ...missing }

  const submit = (e) => {
    e.preventDefault()
    const found = Object.fromEntries(master.fields.filter((f) => f.required && !String(values[f.key]).trim()).map((f) => [f.key, tr(`${f.label} wajib diisi.`, `${f.label} is required.`)]))
    setMissing(found)
    if (Object.keys(found).length === 0) save.mutate(toBody(master, values, row))
  }

  const control = (f) => (p) => {
    const common = { ...p, className: 'input', value: values[f.key], disabled: readOnly || isLocked(f, row), onChange: (e) => setValues((v) => ({ ...v, [f.key]: e.target.value })) }
    if (f.type === 'textarea') return <textarea {...common} rows={3} maxLength={f.max} />
    if (f.type === 'department') {
      const list = departments.data || []
      return (
        <select {...common}>
          <option value="">{tr('Tanpa departemen', 'No department')}</option>
          {list.map((d) => <option key={d.id} value={d.id}>{d.name} ({d.code})</option>)}
          {row?.departmentId && !list.some((d) => d.id === row.departmentId) && <option value={row.departmentId}>{row.department}</option>}
        </select>
      )
    }
    return <input {...common} type={f.type || 'text'} maxLength={f.max} placeholder={f.placeholder} />
  }

  return (
    <form onSubmit={submit} noValidate className="mx-auto max-w-4xl">
      <PageHeader back={{ to: `/${kind}`, label: master.title }} title={editing ? row.name : tr(`Tambah ${master.one}`, `Add ${master.one}`)}
        meta={editing && <Badge tone={row.isActive ? 'emerald' : 'gray'} dot>{row.isActive ? tr('Aktif', 'Active') : tr('Nonaktif', 'Inactive')}</Badge>}
        actions={editing && !readOnly && !fromErp && (
          <button type="button" disabled={save.isPending} onClick={() => save.mutate({ is_active: !row.isActive })} className={`btn ${row.isActive ? 'btn-danger-outline' : 'btn-success'}`}>
            {row.isActive ? tr('Nonaktifkan', 'Deactivate') : tr('Aktifkan', 'Activate')}
          </button>
        )} />
      {readOnly && <Banner tone="info" className="mb-3">{tr('Anda hanya dapat melihat data ini.', 'You can only view this record.')}</Banner>}
      {fromErp && !readOnly && <Banner tone="info" className="mb-3">{tr(`Data dari ERP (ID ${row.erpEmployeeId}). Nama dan status diubah di ERP. Jabatan, departemen, nomor HP, dan lokasi ditimpa bila ERP mengisinya.`, `From the ERP (ID ${row.erpEmployeeId}). Change name and status in the ERP. Position, department, mobile number and site are overwritten when the ERP has a value.`)}</Banner>}
      <ApiError error={save.error} className="mb-3" />
      <Card bodyClassName="p-4 sm:p-4">
        {kind === 'employees' && !editing && can(...FLEET_MAINTAINERS) && (
          <div className="mb-3">
            <Segmented label={tr('Jenis', 'Type')} value={crewRole} onChange={setCrewRole} options={[['', tr('Karyawan', 'Staff')], ['driver', tr('Sopir', 'Driver')], ['helper', tr('Kernet', 'Helper')]]} />
            {crewRole && <p className="mt-1 text-xs text-slate-500">{tr('Setelah disimpan, Anda langsung mengisi SIM dan data kru.', 'After saving you go straight to the licence and crew data.')}</p>}
          </div>
        )}
        <div className="grid gap-3 sm:grid-cols-2">
          {master.fields.map((f) => (
            <div key={f.key} className={f.type === 'textarea' ? 'sm:col-span-2' : ''}>
              <Field label={f.label} required={f.required} error={errors[f.key]} id={`master-${f.key}`} hint={editing && f.fixed && !readOnly ? tr('Tidak dapat diubah setelah dibuat.', 'Cannot be changed after creation.') : f.key === 'site_code' && row?.siteName !== row?.siteCode ? row.siteName : undefined}>{control(f)}</Field>
            </div>
          ))}
        </div>
      </Card>
      {kind === 'employees' && editing && <EmployeeCrewCard employee={row} />}
      {!readOnly && (
        <div className="mt-3 flex justify-end gap-3">
          <button type="button" onClick={() => navigate(`/${kind}`)} className="btn btn-secondary">{tr('Batal', 'Cancel')}</button>
          <button type="submit" disabled={save.isPending} className="btn btn-primary">{save.isPending ? tr('Menyimpan…', 'Saving…') : tr('Simpan', 'Save')}</button>
        </div>
      )}
    </form>
  )
}
