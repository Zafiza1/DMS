import { renderToStaticMarkup } from 'react-dom/server'
import { describe, expect, it } from 'vitest'
import { PanelNote } from './Dashboard.jsx'

const q = (over = {}) => ({ isLoading: false, error: null, refetch: () => {}, ...over })
const html = (queries) => renderToStaticMarkup(<PanelNote queries={queries} empty="Belum ada permintaan." />)

describe('Dashboard PanelNote (UXR-049)', () => {
  it('never shows a failed load as an empty panel', () => {
    const out = html([q(), q({ error: { message: 'Server sedang bermasalah', correlationId: 'abc-123' } })])
    expect(out).toContain('role="alert"')
    expect(out).toContain('Data tidak dapat dimuat.')
    expect(out).toContain('Server sedang bermasalah')
    expect(out).toContain('abc-123')
    expect(out).toContain('Coba lagi')
    expect(out).not.toContain('Belum ada permintaan.')
  })

  it('announces loading politely and shows the empty text only when every query succeeded', () => {
    expect(html([q({ isLoading: true })])).toContain('role="status"')
    expect(html([q({ isLoading: true })])).not.toContain('Belum ada permintaan.')
    expect(html([q(), q()])).toContain('Belum ada permintaan.')
  })
})
