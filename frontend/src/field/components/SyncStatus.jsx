const LABELS = {
  'needs-auth': 'Sesi berakhir, masuk lagi untuk mengirim data',
  'client-too-old': 'Aplikasi perlu diperbarui sebelum dipakai lagi',
  retry: 'Gagal mengirim, akan dicoba lagi',
  error: 'Pengiriman bermasalah',
}

/** Always-visible unsent counter ("belum terkirim", ADR-0006 D2) and the replay state. */
export default function SyncStatus({ sync }) {
  const unsent = sync.counts?.unsent ?? 0
  return (
    <p className="rounded bg-gray-100 p-2 text-sm" role="status">
      {unsent} belum terkirim{LABELS[sync.state] ? ` - ${LABELS[sync.state]}` : ''}
    </p>
  )
}
