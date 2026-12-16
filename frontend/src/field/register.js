/** Registers `/app/sw.js` (scope `/app/`) in production builds and asks for persistent storage (ADR-0006 D2/D3). */
export function registerFieldWorker({ onUpdate } = {}) {
  if (import.meta.env?.PROD && 'serviceWorker' in navigator) {
    navigator.serviceWorker
      .register('/app/sw.js', { scope: '/app/' })
      .then((reg) => {
        reg.addEventListener('updatefound', () => {
          const w = reg.installing
          w?.addEventListener('statechange', () => {
            if (w.state === 'installed' && navigator.serviceWorker.controller) onUpdate?.(reg)
          })
        })
      })
      .catch(() => {})
  }
}

/** `navigator.storage.persist()`; resolves to false when denied or unsupported (UI shows the warning). */
export async function requestPersistence() {
  try {
    return (await navigator.storage?.persist?.()) ?? false
  } catch {
    return false
  }
}
