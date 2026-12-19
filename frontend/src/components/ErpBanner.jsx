import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { tr } from '../i18n'
import { Alert } from './ui'

/**
 * ERP warning banner for the holders of "Sync now" (Admin Distribusi, Manager; API-SPEC §5.8 status `banner`).
 * Shown on every screen except the ERP page itself, which renders the same message. Marks mock data as "data contoh".
 */
export default function ErpBanner() {
  const { data } = useQuery({
    queryKey: ['erp', 'status'],
    queryFn: () => api('/integrations/erp/status').then((r) => r.data),
    staleTime: 60_000,
    refetchInterval: 300_000,
    retry: false,
  })
  if (!data?.banner) return null
  return (
    <Alert tone="warning" role="alert" className="mb-6" title={tr('Sinkronisasi ERP perlu perhatian', 'ERP sync needs attention')}>
      {data.banner.message}{data.mock ? ` ${tr('(data contoh)', '(sample data)')}` : ''}{' '}
      <Link to="/integrations/erp" className="font-medium underline">{tr('Lihat integrasi ERP', 'Open the ERP integration')}</Link>
    </Alert>
  )
}
