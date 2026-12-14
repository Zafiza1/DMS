import { renderToStaticMarkup } from 'react-dom/server'
import { describe, expect, it } from 'vitest'
import { ApiError, Banner, Dialog, EmptyView, ErrorState, Field, InlineError, LoadingState, QueryState, bannerRole, errorId, firstError } from './index'

const html = (el) => renderToStaticMarkup(el)

describe('Banner', () => {
  it('interrupts for errors and waits its turn for the rest', () => {
    expect(bannerRole('error')).toBe('alert')
    expect(bannerRole('warning')).toBe('status')
    const out = html(<Banner tone="error" title="Gagal">Pesan</Banner>)
    expect(out).toContain('role="alert"')
    expect(out).toContain('aria-live="assertive"')
    expect(html(<Banner tone="info">x</Banner>)).toContain('aria-live="polite"')
  })

  it('offers a labelled dismiss button only when asked', () => {
    expect(html(<Banner>x</Banner>)).not.toContain('<button')
    expect(html(<Banner onDismiss={() => {}}>x</Banner>)).toContain('aria-label="Tutup pesan"')
  })
})

describe('Field and InlineError', () => {
  it('wires label, aria-invalid and aria-describedby to the error', () => {
    const out = html(<Field label="Email" id="e" error="Email sudah dipakai" required>{(p) => <input {...p} />}</Field>)
    expect(out).toContain('for="e"')
    expect(out).toContain('aria-invalid="true"')
    expect(out).toContain(`aria-describedby="${errorId('e')}"`)
    expect(out).toContain('Email sudah dipakai')
  })

  it('has no invalid state or error text without an error', () => {
    const out = html(<Field label="Nama" id="n">{(p) => <input {...p} />}</Field>)
    expect(out).not.toContain('aria-invalid')
    expect(out).not.toContain('field-error')
  })

  it('renders nothing for an empty InlineError', () => {
    expect(html(<InlineError id="x">{null}</InlineError>)).toBe('')
  })

  it('reads the first message of a Laravel error map', () => {
    expect(firstError({ email: ['a', 'b'] }, 'email')).toBe('a')
    expect(firstError({ email: 'solo' }, 'email')).toBe('solo')
    expect(firstError(undefined, 'email')).toBeUndefined()
  })
})

describe('API error and states', () => {
  it('shows the server message and the correlation id, never invented text', () => {
    const out = html(<ApiError error={{ message: 'Pengguna tidak ditemukan', correlationId: 'c-9' }} />)
    expect(out).toContain('Pengguna tidak ditemukan')
    expect(out).toContain('c-9')
    expect(html(<ApiError error={null} />)).toBe('')
  })

  it('announces loading as a status', () => {
    expect(html(<LoadingState />)).toContain('role="status"')
  })

  it('error state is an alert with a retry button', () => {
    const out = html(<ErrorState error={{ message: 'Server sibuk' }} onRetry={() => {}} />)
    expect(out).toContain('role="alert"')
    expect(out).toContain('Server sibuk')
    expect(out).toContain('Coba lagi')
    expect(html(<ErrorState error={{ message: 'x' }} />)).not.toContain('Coba lagi')
  })

  it('empty view shows title and hint', () => {
    expect(html(<EmptyView title="Kosong">Tambah dulu</EmptyView>)).toContain('Tambah dulu')
  })

  it('QueryState picks loading, error, empty or content', () => {
    const q = (o) => ({ isLoading: false, error: null, refetch() {}, ...o })
    expect(html(<QueryState query={q({ isLoading: true })}>ok</QueryState>)).toContain('role="status"')
    expect(html(<QueryState query={q({ error: { message: 'gagal' } })}>ok</QueryState>)).toContain('gagal')
    expect(html(<QueryState query={q()} isEmpty empty={<p>kosong</p>}>ok</QueryState>)).toContain('kosong')
    expect(html(<QueryState query={q()}>ok</QueryState>)).toBe('ok')
  })
})

describe('Dialog', () => {
  it('is a labelled modal dialog with its footer', () => {
    const out = html(<Dialog title="Konfirmasi" onClose={() => {}} footer={<button type="button">Ya</button>}>Isi</Dialog>)
    expect(out).toContain('role="dialog"')
    expect(out).toContain('aria-modal="true"')
    expect(out).toMatch(/aria-labelledby="[^"]+"/)
    expect(out).toContain('Konfirmasi')
    expect(out).toContain('Ya')
  })
})
