import { useState, useSyncExternalStore } from 'react'
import { tr } from '../i18n'
import { askInstall, installPrompt, isApple, isInstalled, onInstallChange } from '../install'
import Icon from './Icon'

/** "Install app": the browser's install question when it offers one, otherwise the steps for this device. */
export default function InstallApp({ className = '' }) {
  const ready = useSyncExternalStore(onInstallChange, installPrompt, installPrompt)
  const [help, setHelp] = useState(false)
  if (isInstalled()) return null

  return (
    <div>
      <button type="button" className={className} aria-expanded={ready ? undefined : help}
        onClick={() => (ready ? askInstall() : setHelp(!help))}>
        <Icon name="download" className="size-[18px]" />{tr('Pasang aplikasi', 'Install app')}
      </button>
      {help && !ready && (
        <p role="status" className="px-3 pt-1 pb-2 text-sm text-slate-600">
          {isApple()
            ? tr('Di Safari, ketuk tombol Bagikan, lalu pilih "Tambah ke Layar Utama".', 'In Safari, tap the Share button, then choose "Add to Home Screen".')
            : tr('Buka menu peramban (titik tiga), lalu pilih "Instal aplikasi" atau "Tambahkan ke layar utama".', 'Open the browser menu (three dots), then choose "Install app" or "Add to home screen".')}
        </p>
      )}
    </div>
  )
}
