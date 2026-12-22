// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Link, MemoryRouter, Route, Routes } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ErrorBoundary, { isChunkError } from './ErrorBoundary.jsx'

afterEach(() => {
  cleanup()
  vi.restoreAllMocks()
})
beforeEach(() => {
  vi.spyOn(console, 'error').mockImplementation(() => {}) // React and the boundary log the caught error
})

function Broken({ error }) {
  throw error
}

// The navigation link sits outside the boundary, like the sidebar of the real layout.
function renderAt(path, error) {
  return render(
    <MemoryRouter initialEntries={[path]}>
      <Link to="/ok">ke halaman lain</Link>
      <ErrorBoundary>
        <Routes>
          <Route path="/broken" element={<Broken error={error} />} />
          <Route path="/ok" element={<p>Halaman normal</p>} />
        </Routes>
      </ErrorBoundary>
    </MemoryRouter>,
  )
}

describe('ErrorBoundary (UXR-001)', () => {
  it('shows a recoverable message instead of a blank page when a screen throws', () => {
    renderAt('/broken', new Error('boom'))
    expect(screen.getByRole('alert').textContent).toContain('Terjadi kesalahan pada tampilan')
    expect(screen.getByRole('button', { name: 'Muat ulang' })).toBeTruthy()
    expect(screen.getByRole('link', { name: 'Ke beranda' }).getAttribute('href')).toBe('/')
  })

  it('asks for a reload when a lazy page could not be downloaded after a deploy', () => {
    renderAt('/broken', new TypeError('Failed to fetch dynamically imported module: /assets/Plans-abc.js'))
    expect(screen.getByRole('alert').textContent).toContain('Versi baru aplikasi tersedia')
    expect(screen.queryByRole('link', { name: 'Ke beranda' })).toBeNull()
  })

  it('clears the error when the user navigates to another page', async () => {
    renderAt('/broken', new Error('boom'))
    expect(screen.getByRole('alert')).toBeTruthy()
    await userEvent.setup().click(screen.getByRole('link', { name: 'ke halaman lain' }))
    expect(screen.queryByRole('alert')).toBeNull()
    expect(screen.getByText('Halaman normal')).toBeTruthy()
  })

  it('recognises chunk-load errors from the major browsers', () => {
    expect(isChunkError(new TypeError('Failed to fetch dynamically imported module: x.js'))).toBe(true)
    expect(isChunkError(new TypeError('Importing a module script failed.'))).toBe(true)
    expect(isChunkError({ name: 'ChunkLoadError', message: 'Loading chunk 3 failed' })).toBe(true)
    expect(isChunkError(new Error('Cannot read properties of undefined'))).toBe(false)
  })
})
