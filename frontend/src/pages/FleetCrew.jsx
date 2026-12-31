import { useQuery } from '@tanstack/react-query'
import { Link, Navigate, useSearchParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import Icon from '../components/Icon'
import { Alert, Badge, Card, EmptyState, Loading, Pagination, Segmented } from '../components/ui'
import FleetTabs from './FleetTabs'
import { CREW_ROLES, FLEET_MAINTAINERS, PII_VIEWERS, documentStatus, retryNetworkOnly } from './FleetModel'
import { tr } from '../i18n'

/**
 * Drivers and crew (T-031, FR-021). Phone and licence are PII: the API returns them only to fleet
 * maintainers, and only then does this list show those columns (SECURITY-PLAN §6).
 */
export default function FleetCrew() {
  const [params, setParams] = useSearchParams()
  const { can } = useAuth()
  const inEmployees = can('employee:view') // one list of people; this page is for who may only see the fleet
  const canEdit = can(...FLEET_MAINTAINERS)
  const canSeePhone = can(...PII_VIEWERS)

  // Active crew by default: inactive people are rarely what a planner looks for.
  const active = params.has('active') ? params.get('active') : '1'
  const query = new URLSearchParams()
  if (params.get('role')) query.set('role', params.get('role'))
  if (active !== '') query.set('active', active)
  if (params.get('cursor')) query.set('cursor', params.get('cursor'))
  query.set('limit', '50')

  const { data, isLoading, isFetching, error } = useQuery({
    queryKey: ['crew', query.toString()],
    queryFn: () => api(`/crew?${query}`),
    placeholderData: (previous) => previous,
    enabled: !inEmployees,
    retry: retryNetworkOnly,
  })
  if (inEmployees) return <Navigate to="/employees" replace />
  const rows = data?.data || []

  const setFilter = (key, value) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    p.delete('cursor')
    p.set(key, value)
    if (key === 'role' && value === '') p.delete('role')
    return p
  })
  const goTo = (cursor) => setParams((prev) => {
    const p = new URLSearchParams(prev)
    if (cursor) p.set('cursor', cursor)
    else p.delete('cursor')
    return p
  })
  const roleLabel = Object.fromEntries(CREW_ROLES)

  return (
    <div>
      <FleetTabs action={canEdit && (
        <Link to="/fleet/crew/new" className="btn btn-primary"><Icon name="plus" />{tr('Tambah anggota kru', 'Add crew member')}</Link>
      )} />

      <section aria-label={tr('Filter', 'Filters')} className="mb-3 flex flex-wrap items-end gap-3 text-sm">
        <Segmented label={tr('Peran', 'Role')} value={params.get('role') || ''} onChange={(v) => setFilter('role', v)}
          options={[['', tr('Semua orang', 'Everyone')], ...CREW_ROLES.map(([v, label]) => [v, `${label}s`])]} />
        <Segmented label={tr('Aktif', 'Active')} value={active} onChange={(v) => setFilter('active', v)}
          options={[['1', tr('Aktif', 'Active')], ['0', tr('Nonaktif', 'Inactive')], ['', tr('Semua', 'All')]]} />
      </section>

      {error && <Alert tone="error" className="mb-3">{tr('Kru tidak dapat dimuat', 'Could not load crew')}: {error.message}</Alert>}
      <p aria-live="polite" className="sr-only">{isLoading ? tr('Memuat kru', 'Loading crew') : tr(`${rows.length} anggota kru ditampilkan`, `${rows.length} crew member(s) shown`)}</p>

      <Card bodyClassName="">
        {isLoading ? <div className="px-4"><Loading label={tr('Memuat kru…', 'Loading crew…')} /></div> : rows.length === 0 ? (
          <EmptyState icon="users" title={tr('Tidak ada orang di sini', 'No one here')} action={canEdit && <Link to="/fleet/crew/new" className="btn btn-primary"><Icon name="plus" />{tr('Tambah anggota kru', 'Add crew member')}</Link>}>
            {tr('Tidak ada sopir atau kru yang cocok dengan filter ini.', 'No drivers or crew match these filters.')}
          </EmptyState>
        ) : (
          <TableColumns id="crew">
            <table className="table">
              <caption className="sr-only">{tr('Sopir dan kru', 'Drivers and crew')}</caption>
              <thead>
                <tr>
                  <th scope="col">{tr('Nama', 'Name')}</th>
                  <th scope="col">{tr('Peran', 'Role')}</th>
                  {canSeePhone && <th scope="col">{tr('Telepon', 'Phone')}</th>}
                  <th scope="col">SIM</th>
                  <th scope="col">{tr('Aplikasi sopir', 'Driver app')}</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody className={isFetching && !isLoading ? 'opacity-60' : ''}>
                {rows.map((c) => (
                  <tr key={c.id} data-testid="crew-row" className={c.isActive ? '' : 'text-slate-500'}>
                    <td>
                      <Link to={`/fleet/crew/${c.id}`} className="flex items-center gap-3 font-medium text-slate-900 hover:text-blue-700">
                        <span className="flex size-8 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600" aria-hidden="true">
                          {c.name.split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase()}
                        </span>
                        {c.name}
                      </Link>
                    </td>
                    <td>{roleLabel[c.role] || c.role}</td>
                    {canSeePhone && <td>{c.phone || '—'}</td>}
                    <td><Badge tone={documentStatus(c.licenseStatus).tone} dot>{documentStatus(c.licenseStatus).label}</Badge></td>
                    <td>{c.hasLogin ? <Badge tone="blue">{tr('Tertaut', 'Linked')}</Badge> : <span className="text-slate-500">{tr('Belum tertaut', 'Not linked')}</span>}</td>
                    <td>{c.isActive ? <Badge tone="emerald" dot>{tr('Aktif', 'Active')}</Badge> : <Badge tone="slate" dot>{tr('Nonaktif', 'Inactive')}</Badge>}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </TableColumns>
        )}
        <Pagination meta={data?.meta} onGo={goTo} />
      </Card>
    </div>
  )
}
