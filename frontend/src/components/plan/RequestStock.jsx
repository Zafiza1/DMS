import { useQuery } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { fetchRequestStock } from '../../api/plans'
import { formatQty } from '../../format'
import { tr } from '../../i18n'
import { Badge } from '../ui'

const STATES = {
  enough: ['emerald', () => tr('Stok cukup', 'In stock')],
  reserved: ['amber', () => tr('Stok sudah dipesan sebagian', 'Stock partly reserved')],
  short: ['red', () => tr('Stok kurang', 'Stock short')],
  unknown: ['slate', () => tr('Stok tidak bisa dicek', 'Stock cannot be checked')],
}

const figures = (l) => l.available === null
  ? tr(`${l.description}: kode barang, gudang atau satuannya tidak cocok dengan ERP`, `${l.description}: its item code, warehouse or unit does not match the ERP`)
  : tr(`${l.description}: butuh ${formatQty(l.qty)}, tersedia ${formatQty(l.available)}, fisik ${formatQty(l.onHand)} ${l.uom || ''}`, `${l.description}: needs ${formatQty(l.qty)}, available ${formatQty(l.available)}, on hand ${formatQty(l.onHand)} ${l.uom || ''}`)

/** ERP stock of one request in its own warehouses. A warning only; asked once the card is in view, so a long list does not flood the ERP. */
export default function RequestStock({ requestId }) {
  const ref = useRef(null)
  const [seen, setSeen] = useState(() => typeof IntersectionObserver === 'undefined')
  useEffect(() => {
    if (seen || !ref.current) return undefined
    const observer = new IntersectionObserver((entries) => { if (entries.some((e) => e.isIntersecting)) setSeen(true) })
    observer.observe(ref.current)
    return () => observer.disconnect()
  }, [seen])
  const query = useQuery({ queryKey: ['request-stock', requestId], queryFn: () => fetchRequestStock(requestId), enabled: seen, staleTime: 120_000, retry: false })
  const stock = query.data?.data
  if (stock?.ok && !stock.status) return null // nothing leaves a warehouse
  const [tone, label] = STATES[stock?.ok ? stock.status : 'unknown'] || STATES.unknown
  const problems = stock?.ok ? stock.lines.filter((l) => l.status !== 'enough') : []

  return (
    <div ref={ref} data-testid="request-stock" className="mt-0.5 min-h-5 text-xs">
      {(stock || query.error) && <Badge tone={tone}>{label()}</Badge>}
      {problems.map((l) => <p key={l.requestItemId} className="mt-0.5 text-slate-600">{figures(l)}</p>)}
    </div>
  )
}
