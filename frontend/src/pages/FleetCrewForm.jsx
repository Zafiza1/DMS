import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Badge, Loading, PageHeader } from '../components/ui'
import { CREW_ROLES, FLEET_MAINTAINERS, fieldErrors, loadErrorMessage, retryNetworkOnly } from './FleetModel'
import { NotPermitted } from './FleetVehicleForm'
import { tr } from '../i18n'

/**
 * Crew member detail, create and edit (T-031, FR-021). Crew are deactivated, never deleted. A driver
 * needs a licence number (the API enforces it). A maintainer links the record to a field-app login of the
 * same role (driver ↔ driver, helper ↔ helper); without a link the person cannot sign in to the field app.
 */
const LICENSE_CLASSES = ['A', 'B1', 'B2', 'C', 'D', 'A Umum', 'B1 Umum', 'B2 Umum']

/**
 * KTP and SIM numbers never come back from the API, so an empty field means "unchanged" on edit:
 * PII is only sent when typed, and phone only when it differs from what was loaded.
 */
export function crewBody(form, member, employee) {
  const body = { role: form.role, is_active: form.isActive }
  if (employee) body.employee_id = employee.id
  else body.name = form.name.trim()
  const phone = form.phone.trim()
  if (!member || phone !== (member.phone || '')) body.phone = phone || null
  if (form.licenseNo.trim()) body.license_no = form.licenseNo.trim()
  if (form.idNumber.trim()) body.id_number = form.idNumber.trim()
  if (!member || form.licenseClass !== (member.licenseClass || '')) body.license_class = form.licenseClass || null
  if (!member || form.licenseExpiresOn !== (member.licenseExpiresOn || '')) body.license_expires_on = form.licenseExpiresOn || null
  // The field-app login link is sent only when chosen (create) or changed (edit), so an untouched form keeps it.
  const userId = form.userId || ''
  if (member ? userId !== (member.userId || '') : userId) body.user_id = userId || null
  return body
}

export default function FleetCrewForm() {
  const { id } = useParams()
  const [params] = useSearchParams()
  const { can } = useAuth()
  // "Make driver" on an employee: the crew record is added to that employee.
  const employeeId = id ? null : params.get('employee')
  const employee = useQuery({ queryKey: ['employees', 'record', employeeId], queryFn: () => api(`/employees/${employeeId}`), enabled: Boolean(employeeId), retry: retryNetworkOnly })
  const { data, isLoading, error } = useQuery({
    queryKey: ['crew-member', id],
    queryFn: () => api(`/crew/${id}`),
    enabled: Boolean(id),
    retry: retryNetworkOnly,
  })

  if (!id && !can(...FLEET_MAINTAINERS)) {
    return <NotPermitted back="/fleet/crew" label={tr('Sopir & kru', 'Drivers & crew')} what={tr('menambah kru', 'add crew members')} />
  }
  if ((id && isLoading) || (employeeId && employee.isLoading)) return <Loading />
  if (error || employee.error) return <Alert tone="error" title={tr('Data orang ini tidak dapat dibuka', 'Could not open this person')}>{loadErrorMessage(error || employee.error)}</Alert>

  return <CrewEditor key={id || 'new'} member={data?.data} employee={employeeId ? employee.data?.data : undefined} startRole={params.get('role')} startUser={params.get('user')} />
}

function CrewEditor({ member, employee, startRole, startUser }) {
  const creating = !member
  const { can } = useAuth()
  const canEdit = can(...FLEET_MAINTAINERS)
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [form, setForm] = useState({
    name: member?.name || employee?.name || '',
    role: member?.role || (startRole === 'helper' ? 'helper' : 'driver'),
    phone: member?.phone || employee?.phone || '',
    licenseNo: '',
    idNumber: '',
    licenseClass: member?.licenseClass || '',
    licenseExpiresOn: member?.licenseExpiresOn || '',
    isActive: member ? member.isActive : true,
    userId: member?.userId || startUser || '',
  })
  const [saved, setSaved] = useState(false)
  const set = (key) => (e) => {
    setSaved(false)
    const value = e.target.type === 'checkbox' ? e.target.checked : e.target.value
    // A login only fits its own role: changing the role drops the chosen login.
    setForm((f) => ({ ...f, [key]: value, ...(key === 'role' && value !== f.role ? { userId: '' } : {}) }))
  }
  const fieldRole = ['driver', 'helper'].includes(form.role)
  const candidates = useQuery({
    queryKey: ['crew-login-candidates', form.role, member?.id],
    queryFn: () => api(`/crew/login-candidates?role=${form.role}${member ? `&crewMember=${member.id}` : ''}`),
    enabled: canEdit && fieldRole,
    retry: retryNetworkOnly,
  })

  const save = useMutation({
    mutationFn: () => api(creating ? '/crew' : `/crew/${member.id}`, {
      method: creating ? 'POST' : 'PATCH',
      body: crewBody(form, member, employee),
    }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['crew'] })
      qc.invalidateQueries({ queryKey: ['employees'] })
      qc.setQueryData(['crew-member', res.data.id], res)
      if (creating) navigate(`/fleet/crew/${res.data.id}`, { replace: true })
      else { setSaved(true); setForm((f) => ({ ...f, licenseNo: '', idNumber: '' })) }
    },
  })
  const errors = fieldErrors(save.error)
  const err = (key) => errors[key] && <span className="text-xs font-medium text-red-600">{errors[key]}</span>
  const input = 'border px-3 py-2'

  return (
    <div>
      <PageHeader
        back={{ to: creating ? '/fleet/crew' : `/fleet/crew/${member.id}`, label: creating ? tr('Sopir & kru', 'Drivers & crew') : tr('Detail kru', 'Crew detail') }}
        title={creating ? employee?.name || tr('Tambah anggota kru', 'Add crew member') : member.name}
        meta={member && (member.isActive ? <Badge tone="emerald" dot>{tr('Aktif', 'Active')}</Badge> : <Badge tone="slate" dot>{tr('Nonaktif', 'Inactive')}</Badge>)}
        description={creating ? tr('Sopir wajib punya nomor SIM. Kru tidak pernah dihapus — nonaktifkan saja.', 'Drivers need a licence number. Crew are never deleted — set them inactive instead.') : undefined}
      />

      <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label={tr('Anggota kru', 'Crew member')}
        className="card grid max-w-2xl gap-3 p-4 text-sm sm:grid-cols-2 sm:p-4">
        <fieldset disabled={!canEdit} className="contents">
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{tr('Nama *', 'Name *')}</span>
            <input value={form.name} onChange={set('name')} disabled={Boolean(employee)} required maxLength={120} className={input} />
            {err('name')}
          </label>
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">{tr('Peran *', 'Role *')}</span>
            <select value={form.role} onChange={set('role')} className={input}>
              {CREW_ROLES.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
            </select>
            {err('role')}
          </label>
          {canEdit && (
            <>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">{tr('Telepon', 'Phone')}</span>
                <input type="tel" value={form.phone} onChange={set('phone')} maxLength={30} className={input} />
                {err('phone')}
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">{tr('No. SIM', 'Licence no. (SIM)')}{creating && form.role === 'driver' && ' *'}</span>
                <input value={form.licenseNo} onChange={set('licenseNo')} required={creating && form.role === 'driver'} maxLength={40} className={`${input} font-mono`}
                  placeholder={creating ? '' : tr('Kosongkan untuk mempertahankan nomor tersimpan', 'Leave empty to keep the stored number')} autoComplete="off" />
                {err('license_no')}
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">{tr('No. KTP (16 digit)', 'KTP no. (16 digits)')}</span>
                <input value={form.idNumber} onChange={set('idNumber')} inputMode="numeric" maxLength={16} className={`${input} font-mono`}
                  placeholder={creating ? '' : tr('Kosongkan untuk mempertahankan nomor tersimpan', 'Leave empty to keep the stored number')} autoComplete="off" />
                {err('id_number')}
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">{tr('Golongan SIM', 'Licence class')}</span>
                <select value={form.licenseClass} onChange={set('licenseClass')} className={input}>
                  <option value="">—</option>
                  {LICENSE_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}
                </select>
                {err('license_class')}
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">{tr('SIM berlaku sampai', 'Licence valid until')}</span>
                <input type="date" value={form.licenseExpiresOn} onChange={set('licenseExpiresOn')} className={input} />
                {err('license_expires_on')}
              </label>
              <label className="flex flex-col gap-1 sm:col-span-2">
                <span className="text-xs text-gray-500">{tr('Akun aplikasi lapangan', 'Field app login')}</span>
                <select value={form.userId} onChange={set('userId')} disabled={!fieldRole || candidates.isLoading} className={input}>
                  <option value="">{tr('— Tanpa akun (kru eksternal / vendor) —', '— No login (external / vendor crew) —')}</option>
                  {(candidates.data?.data || []).map((u) => <option key={u.id} value={u.id}>{u.name} (@{u.username})</option>)}
                </select>
                <span className="text-xs text-slate-500">
                  {candidates.isError
                    ? tr('Daftar akun tidak dapat dimuat.', 'Could not load the logins.')
                    : tr('Hanya akun aktif dengan peran yang sama dan belum tertaut ke kru lain. Tanpa akun, orang ini tidak bisa masuk aplikasi lapangan.', 'Only active logins with the same role not linked to other crew. Without a login this person cannot sign in to the field app.')}
                </span>
                {err('user_id')}
              </label>
            </>
          )}
          {!creating && (
            <label className="flex items-center gap-2 sm:col-span-2">
              <input type="checkbox" checked={form.isActive} onChange={set('isActive')} />
              {tr('Aktif (kru nonaktif tidak dapat ditugaskan ke perjalanan)', 'Active (inactive crew cannot be assigned to trips)')}
            </label>
          )}
        </fieldset>
        {member && !canEdit && <p className="text-xs text-slate-500 sm:col-span-2">{tr('Akun aplikasi lapangan', 'Field app login')}: {member.hasLogin ? tr('tertaut', 'linked') : tr('belum tertaut', 'not linked')}</p>}

        {canEdit ? (
          <div className="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 sm:col-span-2">
            <button type="submit" disabled={save.isPending} className="btn btn-primary">
              <Icon name="save" />{save.isPending ? tr('Menyimpan…', 'Saving…') : creating ? tr('Tambah anggota kru', 'Add crew member') : tr('Simpan perubahan', 'Save changes')}
            </button>
            {saved && <span role="status" className="inline-flex items-center gap-1 font-medium text-emerald-700"><Icon name="checkCircle" />{tr('Tersimpan', 'Saved')}</span>}
            {save.error && <span role="alert" className="text-red-600">{Object.keys(errors).length ? tr('Perbaiki isian yang ditandai merah.', 'Please fix the fields marked in red.') : save.error.message}</span>}
          </div>
        ) : (
          <p className="text-xs text-slate-500 sm:col-span-2"><Icon name="info" className="mr-1 inline size-3.5" />{tr('Hanya-baca — data kru dikelola oleh koordinator armada.', 'Read only — crew data is maintained by the fleet coordinator.')}</p>
        )}
      </form>
    </div>
  )
}
