import { renderToStaticMarkup } from 'react-dom/server'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { setLanguageForTests } from '../i18n'
import { askInstall, initInstall, installPrompt, isApple } from '../install'
import InstallApp from './InstallApp'

function browser({ standalone = false } = {}) {
  const on = {}
  vi.stubGlobal('window', {
    addEventListener: (type, fn) => { on[type] = fn },
    matchMedia: () => ({ matches: standalone }),
    navigator: { userAgent: 'Android' },
  })
  return on
}

afterEach(() => { vi.unstubAllGlobals(); setLanguageForTests('id') })

describe('install app', () => {
  it('names the button in the language on screen and hides it in the installed app', () => {
    browser()
    const html = () => renderToStaticMarkup(<InstallApp />)
    expect(html()).toContain('Pasang aplikasi')
    setLanguageForTests('en')
    expect(html()).toContain('Install app')
    browser({ standalone: true })
    expect(html()).toBe('')
  })

  it('keeps the browser prompt and uses it once', async () => {
    const on = browser()
    initInstall()
    const event = { preventDefault: vi.fn(), prompt: vi.fn() }
    on.beforeinstallprompt(event)
    expect(event.preventDefault).toHaveBeenCalled()
    expect(installPrompt()).toBe(event)
    await askInstall()
    await askInstall()
    expect(event.prompt).toHaveBeenCalledTimes(1)
  })

  it('tells an iPhone or iPad from a Mac', () => {
    expect(isApple({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 19_0)', maxTouchPoints: 5 })).toBe(true)
    expect(isApple({ userAgent: 'Mozilla/5.0 (Macintosh)', maxTouchPoints: 5 })).toBe(true)
    expect(isApple({ userAgent: 'Mozilla/5.0 (Macintosh)', maxTouchPoints: 0 })).toBe(false)
  })
})
