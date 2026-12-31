import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { EmptyState, PageHeader } from '../components/ui'
import { tr } from '../i18n'
import { GUIDE } from './guideContent'

/** The guide book: the flow and every menu, with a search and a table of contents. */
export default function Guide() {
  const { hash } = useLocation()
  const [q, setQ] = useState('')
  const words = q.trim().toLowerCase()
  const shown = GUIDE.filter((s) => !words || [s.title, s.text, ...s.points].filter(Boolean).some((pair) => tr(...pair).toLowerCase().includes(words)))

  useEffect(() => { if (hash) document.getElementById(hash.slice(1))?.scrollIntoView?.() }, [hash])

  return (
    <div>
      <PageHeader title={tr('Buku panduan', 'Guide book')} />
      <div className="grid gap-4 lg:grid-cols-[14rem_minmax(0,1fr)]">
        <nav aria-label={tr('Daftar isi', 'Contents')} className="lg:sticky lg:top-17 lg:self-start">
          <input type="search" className="input mb-2" value={q} onChange={(e) => setQ(e.target.value)} aria-label={tr('Cari di panduan', 'Search the guide')} placeholder={tr('Cari di panduan', 'Search the guide')} />
          <ul className="hidden text-sm lg:block">
            {shown.map((s) => <li key={s.id}><Link to={`#${s.id}`} className="block rounded-md px-2 py-1 text-slate-600 hover:bg-slate-100 hover:text-slate-900">{tr(...s.title)}</Link></li>)}
          </ul>
        </nav>
        <div className="card divide-y divide-line">
          {shown.length === 0 && <EmptyState icon="search" title={tr('Tidak ditemukan di panduan', 'Not found in the guide')} />}
          {shown.map((s) => {
            const List = s.ordered ? 'ol' : 'ul'
            return (
              <section key={s.id} id={s.id} aria-labelledby={`${s.id}-title`} className="max-w-3xl scroll-mt-16 px-5 py-4">
                <h2 id={`${s.id}-title`} className="text-base font-semibold text-slate-900">{tr(...s.title)}</h2>
                {s.text && <p className="mt-1 text-sm text-slate-700">{tr(...s.text)}</p>}
                <List className={`mt-2 space-y-1.5 pl-5 text-sm text-slate-700 ${s.ordered ? 'list-decimal' : 'list-disc'}`}>
                  {s.points.map((p) => <li key={p[0]}>{tr(...p)}</li>)}
                </List>
                {s.path && <Link to={s.path} className="link mt-2 inline-block text-sm">{tr('Buka menu', 'Open menu')}</Link>}
              </section>
            )
          })}
        </div>
      </div>
    </div>
  )
}
