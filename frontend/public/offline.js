/* Same language choice as the app (`src/i18n.jsx`); a separate file because the CSP allows no inline script. */
let english = false
try {
  english = localStorage.getItem('dms.lang') === 'en'
} catch {
  // blocked storage: Indonesian
}
if (english) {
  document.documentElement.lang = 'en'
  document.getElementById('title').textContent = 'No internet connection'
  document.getElementById('text').textContent = 'DMS needs the internet to show current data. Check your connection, then try again.'
  document.getElementById('retry').textContent = 'Try again'
}
document.getElementById('retry').addEventListener('click', () => location.reload())
window.addEventListener('online', () => location.reload())
