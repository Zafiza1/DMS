import { originInfo } from '../pages/RequestModel'
import { Badge } from './ui'

/** Where a request came from, ERP or manual entry; the same badge on every screen that lists requests. */
export default function SourceBadge({ source }) {
  const origin = originInfo(source)
  return <Badge tone={origin.tone} title={origin.hint}>{origin.label}</Badge>
}
