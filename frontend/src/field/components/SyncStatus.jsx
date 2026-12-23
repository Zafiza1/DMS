import Icon from '../../components/Icon'

const LABELS = {
  'needs-auth': 'Sesi berakhir, masuk lagi untuk mengirim data',
  'client-too-old': 'Aplikasi perlu diperbarui sebelum dipakai lagi',
  retry: 'Gagal mengirim, akan dicoba lagi',
  error: 'Pengiriman bermasalah',
}

/** Always-visible unsent counter ("belum terkirim", ADR-0006 D2) and the replay state. */
export default function SyncStatus({ sync }) {
  const unsent = sync.counts?.unsent ?? 0
  const calm = unsent === 0 && !LABELS[sync.state]
  return (
    <p className={`flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-medium ${calm ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900'}`} role="status">
      <Icon name={calm ? 'checkCircle' : 'refresh'} className="size-5" />
      <span>{unsent} belum terkirim{LABELS[sync.state] ? ` - ${LABELS[sync.state]}` : ''}</span>
    </p>
  )
}
