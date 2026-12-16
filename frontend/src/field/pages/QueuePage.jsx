import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import SyncStatus from '../components/SyncStatus.jsx'

/** Placeholder for SCR-26 (T-083): queue list, send now, and logout with the unsent-data guard (D10). */
export default function QueuePage({ queue, sync, actions }) {
  const [items, setItems] = useState([])
  const [guard, setGuard] = useState(null)
  const [word, setWord] = useState('')

  useEffect(() => {
    queue.list().then(setItems)
  }, [queue, sync])

  async function logout(force = false) {
    const res = await actions.logout({ force })
    if (res.blocked) setGuard(res)
  }

  return (
    <section className="space-y-3">
      <h1 className="text-xl font-semibold">Antrean</h1>
      <SyncStatus sync={sync} />
      <ul className="space-y-1 text-sm">
        {items.map((r) => (
          <li key={r.seq}>{r.type} - {r.status}{r.lastError?.code ? ` (${r.lastError.code})` : ''}</li>
        ))}
      </ul>
      <button className="rounded border p-2" onClick={() => actions.syncNow()}>Kirim sekarang</button>
      <button className="ml-2 rounded border p-2" onClick={() => logout(false)}>Keluar</button>
      {guard && (
        <div role="alertdialog" className="space-y-2 rounded border p-3 text-sm">
          <p>Ada {guard.count} data belum terkirim.</p>
          <p>Ketik HAPUS untuk menghapus semua dan keluar.</p>
          <input aria-label="Kata konfirmasi" className="rounded border p-1" value={word} onChange={(e) => setWord(e.target.value)} />
          <button className="ml-2 rounded bg-red-700 p-1 text-white disabled:opacity-50" disabled={word !== 'HAPUS'} onClick={() => logout(true)}>Hapus semua dan keluar</button>
          <button className="ml-2 rounded border p-1" onClick={() => setGuard(null)}>Batal</button>
        </div>
      )}
      <Link className="text-blue-700 underline" to="/trips">Perjalanan</Link>
    </section>
  )
}
