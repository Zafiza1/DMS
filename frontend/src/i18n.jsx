import { createContext, Fragment, useContext, useEffect, useMemo, useState } from 'react'

/**
 * Two-language UI (Bahasa Indonesia default, English). Text is written in place as `tr('Indonesia', 'English')`,
 * so both wordings sit next to each other and cannot drift. The choice is a per-browser convenience kept in
 * localStorage; the server keeps answering in Indonesian (its error messages are not translated yet).
 *
 * Changing the language remounts the app below the provider (keyed by language), so every `tr()` and label
 * getter re-reads the current language. Server data stays in the React Query cache; unsaved form input is lost,
 * which is why the switch sits in the topbar and not inside forms.
 */

export const LANGUAGES = [
  { code: 'id', label: 'Indonesia', short: 'ID' },
  { code: 'en', label: 'English', short: 'EN' },
]

const STORAGE_KEY = 'dms.lang'

function stored() {
  try {
    const value = window.localStorage.getItem(STORAGE_KEY)
    return LANGUAGES.some((l) => l.code === value) ? value : null
  } catch {
    return null
  }
}

let current = stored() || 'id'

/** Current language code ('id' or 'en'). */
export const lang = () => current

/** The wording for the current language. */
export const tr = (id, en) => (current === 'en' ? en : id)

/** Locale for Intl formatting in the current language. */
export const locale = () => (current === 'en' ? 'en-GB' : 'id-ID')

/** For tests: set the language without React. */
export function setLanguageForTests(code) {
  current = code
}

const I18nContext = createContext({ lang: 'id', setLang: () => {} })

export function I18nProvider({ children }) {
  const [code, setCode] = useState(current)
  current = code

  useEffect(() => {
    document.documentElement.lang = code
  }, [code])

  const value = useMemo(() => ({
    lang: code,
    setLang: (next) => {
      if (!LANGUAGES.some((l) => l.code === next)) return
      try {
        window.localStorage.setItem(STORAGE_KEY, next)
      } catch {
        // private mode or blocked storage: the choice lasts for this page only
      }
      current = next
      setCode(next)
    },
  }), [code])

  return <I18nContext.Provider value={value}><Fragment key={code}>{children}</Fragment></I18nContext.Provider>
}

export const useI18n = () => useContext(I18nContext)
