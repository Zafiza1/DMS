/**
 * Installing the office app on a phone or computer (`public/manifest.webmanifest`, `public/sw.js`, scope `/`).
 * Chrome, Edge and Samsung Internet announce an install prompt once, possibly before React runs, so it is kept here.
 * iPhone has no prompt: the person adds the page to the home screen from the share menu.
 */
let prompt = null
const listeners = new Set()

function setPrompt(next) {
  prompt = next
  listeners.forEach((fn) => fn())
}

export function initInstall() {
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault() // our own button asks, in the language on screen
    setPrompt(event)
  })
  window.addEventListener('appinstalled', () => setPrompt(null))
  if (import.meta.env?.PROD && 'serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {})
  }
}

export const installPrompt = () => prompt

export function onInstallChange(fn) {
  listeners.add(fn)
  return () => listeners.delete(fn)
}

/** Shows the browser's own install question. A prompt works once; the browser sends a new one if it was dismissed. */
export async function askInstall() {
  const event = prompt
  if (!event) return
  setPrompt(null)
  await event.prompt()
}

/** The page already runs as an installed app. */
export function isInstalled() {
  return window.matchMedia?.('(display-mode: standalone)').matches === true || window.navigator.standalone === true
}

/** iPadOS calls itself a Mac, but a Mac has no touch screen. */
export function isApple(nav = window.navigator) {
  return /iPhone|iPad|iPod/.test(nav.userAgent) || (/Macintosh/.test(nav.userAgent) && nav.maxTouchPoints > 1)
}
