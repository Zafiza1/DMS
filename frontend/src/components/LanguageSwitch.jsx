import { LANGUAGES, tr, useI18n } from '../i18n'

/** Topbar language dropdown (Bahasa Indonesia / English); a native select, so keyboard and screen readers just work. */
export default function LanguageSwitch() {
  const { lang, setLang } = useI18n()
  return (
    <label className="relative flex items-center">
      <span className="sr-only">{tr('Bahasa', 'Language')}</span>
      <select value={lang} onChange={(e) => setLang(e.target.value)} title={tr('Bahasa', 'Language')}
        className="h-8 w-14 cursor-pointer sm:w-auto appearance-none rounded-lg border border-line bg-white py-0 pr-7 pl-2.5 text-xs font-semibold text-slate-700 hover:border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none">
        {LANGUAGES.map((l) => <option key={l.code} value={l.code}>{l.short} · {l.label}</option>)}
      </select>
      <svg aria-hidden="true" viewBox="0 0 24 24" className="pointer-events-none absolute right-2 size-3.5 text-slate-400" fill="none" stroke="currentColor" strokeWidth="2"><path d="m6 9 6 6 6-6" /></svg>
    </label>
  )
}
