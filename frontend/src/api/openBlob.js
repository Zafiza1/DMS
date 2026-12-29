import { tr } from '../i18n.jsx'

/**
 * Show a downloaded file (T-086 review T086-01). A `blob:` document inherits the page's Content-Security-Policy, and
 * ADR-0006 D1 sets `object-src 'none'`, which can stop the browser's PDF viewer inside it. So a PDF is saved under its
 * own name; an image (allowed by `img-src blob:`) opens in a new tab.
 */
export function openBlob(blob, name = tr('berkas', 'file')) {
  const url = URL.createObjectURL(blob)
  const isPdf = blob.type === 'application/pdf' || /\.pdf$/i.test(name)
  if (isPdf) {
    const a = document.createElement('a')
    a.href = url
    a.download = name
    a.rel = 'noopener'
    document.body.appendChild(a)
    a.click()
    a.remove()
  } else {
    window.open(url, '_blank', 'noopener')
  }
  setTimeout(() => URL.revokeObjectURL(url), 60000)
  return isPdf ? 'download' : 'tab'
}
