import { Component } from 'react'
import { useLocation } from 'react-router-dom'
import { tr } from '../i18n.jsx'

const CHUNK_ERROR = /dynamically imported module|Importing a module script failed|ChunkLoadError|Loading chunk|Unable to preload CSS/i

/** True when a lazy page could not be downloaded, usually because a new version was deployed (UXR-001). */
export const isChunkError = (error) => CHUNK_ERROR.test(String(error?.message ?? error ?? ''))

/** Shown instead of a blank page when rendering fails (UXR-001, NFR-010). */
export function ErrorFallback({ error, homeHref = '/' }) {
  const chunk = isChunkError(error)
  return (
    <div role="alert" className="mx-auto flex min-h-[60vh] max-w-md flex-col items-center justify-center px-4 py-12 text-center">
      <p className="text-lg font-semibold text-slate-900">
        {chunk ? tr('Versi baru aplikasi tersedia', 'A new version of the app is available') : tr('Terjadi kesalahan pada tampilan', 'Something went wrong on this screen')}
      </p>
      <p className="mt-2 text-sm text-slate-600">
        {chunk
          ? tr('Halaman ini belum bisa dimuat. Muat ulang untuk memakai versi terbaru.', 'This page could not be loaded. Reload to use the latest version.')
          : tr('Data Anda yang sudah tersimpan tidak terpengaruh. Muat ulang halaman, atau kembali ke beranda.', 'Data you already saved is not affected. Reload the page or go back to the home page.')}
      </p>
      <div className="mt-3 flex flex-wrap justify-center gap-2">
        <button type="button" className="btn btn-primary" onClick={() => window.location.reload()}>{tr('Muat ulang', 'Reload')}</button>
        {!chunk && <a className="btn btn-secondary" href={homeHref}>{tr('Ke beranda', 'Go to home')}</a>}
      </div>
    </div>
  )
}

class Boundary extends Component {
  state = { error: null }

  static getDerivedStateFromError(error) {
    return { error }
  }

  componentDidCatch(error, info) {
    console.error('DMS render error', error, info?.componentStack)
  }

  componentDidUpdate(prev) {
    if (this.state.error && prev.resetKey !== this.props.resetKey) this.setState({ error: null })
  }

  render() {
    return this.state.error ? <ErrorFallback error={this.state.error} homeHref={this.props.homeHref} /> : this.props.children
  }
}

/** Catches render and lazy-load errors below it; navigating to another page clears the error. Needs a Router above. */
export default function ErrorBoundary({ homeHref, children }) {
  const { pathname } = useLocation()
  return <Boundary resetKey={pathname} homeHref={homeHref}>{children}</Boundary>
}
