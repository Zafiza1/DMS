import { formatDateTime } from '../format'
import { tr } from '../i18n'
import { Badge } from './ui'

const status = (s) => ({
  PREPARED: { label: tr('Sudah disiapkan', 'Prepared'), tone: 'blue' },
  READY: { label: tr('Siap diambil', 'Ready for pickup'), tone: 'amber' },
  HANDED_OVER: { label: tr('Sudah diserahkan', 'Handed over'), tone: 'emerald' },
}[s] ?? { label: s, tone: 'slate' })

/** How far the ERP warehouses are with the goods. Information only; `null` (unknown, or not from the ERP) shows nothing. */
export default function ErpPickups({ pickups, className = '' }) {
  if (!Array.isArray(pickups)) return null
  if (pickups.length === 0) return <p className={className}><Badge tone="slate">{tr('Gudang: belum disiapkan', 'Warehouse: not prepared yet')}</Badge></p>
  return (
    <ul className={`space-y-0.5 text-xs text-slate-600 ${className}`} aria-label={tr('Status gudang di ERP', 'Warehouse status in the ERP')}>
      {pickups.map((p, i) => {
        const at = p.status === 'HANDED_OVER' ? p.handedOverAt : p.status === 'READY' ? p.readyAt : p.preparedAt
        return <li key={i}><Badge tone={status(p.status).tone}>{status(p.status).label}</Badge> {[p.warehouse, at && formatDateTime(at)].filter(Boolean).join(' · ')}</li>
      })}
    </ul>
  )
}
