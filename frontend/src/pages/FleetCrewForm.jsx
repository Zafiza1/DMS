import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import FleetTabs from './FleetTabs'
import { CREW_ROLES, FLEET_MAINTAINERS, fieldErrors, loadErrorMessage, retryNetworkOnly } from './FleetModel'
import { NotPermitted } from './FleetVehicleForm'

/**
 * Crew member detail, create and edit (T-031, FR-021). Crew are deactivated, never deleted. A driver
 * needs a licence number (the API enforces it). Linking a driver-app login is not offered here yet;
 * an existing link is kept because PATCH only sends the fields of this form.
 */
export default function FleetCrewForm() {
  const { id } = useParams()
  const { hasRole } = useAuth()
  const { data, isLoading, error } = useQuery({
    queryKey: ['crew-member', id],
    queryFn: () => api(`/crew/${id}`),
    enabled: Boolean(id),
    retry: retryNetworkOnly,
  })

  if (!id && !hasRole(...FLEET_MAINTAINERS)) {
    return <NotPermitted back="/fleet/crew" label="Drivers & crew" what="add crew members" />
  }
  if (id && isLoading) return <p className="text-gray-500">Loading…</p>
  if (error) return <p role="alert" className="text-red-600">{loadErrorMessage(error)}</p>

  return <CrewEditor key={id || 'new'} member={data?.data} />
}

function CrewEditor({ member }) {
  const creating = !member
  const { hasRole } = useAuth()
  const canEdit = hasRole(...FLEET_MAINTAINERS)
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [form, setForm] = useState({
    name: member?.name || '',
    role: member?.role || 'driver',
    phone: member?.phone || '',
    licenseNo: member?.licenseNo || '',
    isActive: member ? member.isActive : true,
  })
  const [saved, setSaved] = useState(false)
  const set = (key) => (e) => {
    setSaved(false)
    setForm((f) => ({ ...f, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))
  }

  const save = useMutation({
    mutationFn: () => api(creating ? '/crew' : `/crew/${member.id}`, {
      method: creating ? 'POST' : 'PATCH',
      body: {
        name: form.name.trim(),
        role: form.role,
        phone: form.phone.trim() || null,
        license_no: form.licenseNo.trim() || null,
        is_active: form.isActive,
      },
    }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['crew'] })
      qc.setQueryData(['crew-member', res.data.id], res)
      if (creating) navigate(`/fleet/crew/${res.data.id}`, { replace: true })
      else setSaved(true)
    },
  })
  const errors = fieldErrors(save.error)
  const err = (key) => errors[key] && <span className="text-xs text-red-600">{errors[key]}</span>
  const input = 'rounded border px-2 py-1 disabled:bg-gray-50 disabled:text-gray-700'

  return (
    <div>
      <FleetTabs />
      <div className="mb-3 flex items-center gap-3">
        <Link to="/fleet/crew" className="text-sm text-blue-600 hover:underline">← Drivers &amp; crew</Link>
        <h2 className="text-lg font-semibold">{creating ? 'New crew member' : member.name}</h2>
      </div>

      <form onSubmit={(e) => { e.preventDefault(); save.mutate() }} aria-label="Crew member"
        className="grid max-w-2xl gap-3 rounded-lg border bg-white p-4 text-sm sm:grid-cols-2">
        <fieldset disabled={!canEdit} className="contents">
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">Name *</span>
            <input value={form.name} onChange={set('name')} required maxLength={120} className={input} />
            {err('name')}
          </label>
          <label className="flex flex-col gap-1">
            <span className="text-xs text-gray-500">Role *</span>
            <select value={form.role} onChange={set('role')} className={input}>
              {CREW_ROLES.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
            </select>
            {err('role')}
          </label>
          {canEdit && (
            <>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">Phone</span>
                <input type="tel" value={form.phone} onChange={set('phone')} maxLength={30} className={input} />
                {err('phone')}
              </label>
              <label className="flex flex-col gap-1">
                <span className="text-xs text-gray-500">Licence no. (SIM){form.role === 'driver' && ' *'}</span>
                <input value={form.licenseNo} onChange={set('licenseNo')} required={form.role === 'driver'} maxLength={40} className={`${input} font-mono`} />
                {err('license_no')}
              </label>
            </>
          )}
          {!creating && (
            <label className="flex items-center gap-2 sm:col-span-2">
              <input type="checkbox" checked={form.isActive} onChange={set('isActive')} />
              Active (inactive crew cannot be assigned to trips)
            </label>
          )}
        </fieldset>
        {member && <p className="text-xs text-gray-500 sm:col-span-2">Driver app login: {member.hasLogin ? 'linked' : 'not linked'}</p>}

        {canEdit ? (
          <div className="flex items-center gap-3 sm:col-span-2">
            <button type="submit" disabled={save.isPending} className="rounded bg-blue-600 px-3 py-1.5 text-white hover:bg-blue-700 disabled:opacity-50">
              {save.isPending ? 'Saving…' : creating ? 'Create crew member' : 'Save changes'}
            </button>
            {saved && <span role="status" className="text-green-700">Saved</span>}
            {save.error && <span role="alert" className="text-red-600">{Object.keys(errors).length ? 'Please fix the fields marked in red.' : save.error.message}</span>}
          </div>
        ) : (
          <p className="text-xs text-gray-500 sm:col-span-2">Read only — crew data is maintained by the fleet coordinator.</p>
        )}
      </form>
    </div>
  )
}
