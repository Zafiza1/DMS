import { useQuery, useQueryClient } from '@tanstack/react-query'
import { tr } from '../i18n'
import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { getUnreadCount, listNotifications, markAllNotificationsRead, markNotificationRead } from '../api/notifications'
import { formatDateTime } from '../format'
import Icon from './Icon'
import { badgeText, notificationLink } from './NotificationModel'

/** Bell with the unread count and a dropdown of the latest notifications (T-010). The count refreshes every minute. */
export default function NotificationBell() {
  const [open, setOpen] = useState(false)
  const wrapRef = useRef(null)
  const navigate = useNavigate()
  const client = useQueryClient()
  const count = useQuery({ queryKey: ['notifications', 'count'], queryFn: getUnreadCount, refetchInterval: 60000, retry: false })
  const list = useQuery({ queryKey: ['notifications', 'list'], queryFn: () => listNotifications({ per_page: 10 }), enabled: open, retry: false })
  const unread = count.data?.data?.unreadCount ?? 0
  const items = list.data?.data ?? []
  const refresh = () => client.invalidateQueries({ queryKey: ['notifications'] })

  useEffect(() => {
    if (!open) return undefined
    const onKey = (e) => { if (e.key === 'Escape') setOpen(false) }
    const onClick = (e) => { if (wrapRef.current && !wrapRef.current.contains(e.target)) setOpen(false) }
    document.addEventListener('keydown', onKey)
    document.addEventListener('mousedown', onClick)
    return () => {
      document.removeEventListener('keydown', onKey)
      document.removeEventListener('mousedown', onClick)
    }
  }, [open])

  const openItem = async (n) => {
    if (!n.readAt) await markNotificationRead(n.id).catch(() => {})
    refresh()
    setOpen(false)
    const to = notificationLink(n)
    if (to) navigate(to)
  }
  const readAll = async () => {
    await markAllNotificationsRead().catch(() => {})
    refresh()
  }

  return (
    <div ref={wrapRef} className="relative">
      <button type="button" onClick={() => setOpen((v) => !v)} className="btn btn-ghost btn-sm relative"
        aria-label={unread ? tr(`Notifikasi, ${unread} belum dibaca`, `Notifications, ${unread} unread`) : tr('Notifikasi', 'Notifications')} aria-expanded={open} aria-haspopup="true">
        <Icon name="bell" className="size-5" />
        {unread > 0 && (
          <span data-testid="notification-badge" className="absolute -top-1 -right-1 min-w-4 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4 font-semibold text-white">
            {badgeText(unread)}
          </span>
        )}
      </button>
      {open && (
        <div role="region" aria-label={tr('Daftar notifikasi', 'Notification list')} className="absolute right-0 z-50 mt-2 w-80 max-w-[90vw] rounded-lg border border-slate-200 bg-white shadow-lg">
          <div className="flex items-center justify-between border-b border-slate-200 px-3 py-2">
            <p className="text-sm font-semibold text-slate-900">{tr('Notifikasi', 'Notifications')}</p>
            <button type="button" onClick={readAll} disabled={!unread} className="text-xs font-medium text-blue-600 disabled:text-slate-400">{tr('Tandai semua dibaca', 'Mark all as read')}</button>
          </div>
          {list.isLoading && <p className="px-3 py-4 text-sm text-slate-500">{tr('Memuat…', 'Loading…')}</p>}
          {list.isError && <p className="px-3 py-4 text-sm text-red-600">{tr('Gagal memuat notifikasi', 'Could not load notifications')}</p>}
          {list.isSuccess && items.length === 0 && <p className="px-3 py-4 text-sm text-slate-500">{tr('Belum ada notifikasi', 'No notifications yet')}</p>}
          <ul className="max-h-96 divide-y divide-slate-100 overflow-y-auto">
            {items.map((n) => (
              <li key={n.id}>
                <button type="button" onClick={() => openItem(n)} className={`block w-full px-3 py-2 text-left hover:bg-slate-50 ${n.readAt ? '' : 'bg-blue-50/60'}`}>
                  <span className={`block text-sm ${n.readAt ? 'text-slate-600' : 'font-medium text-slate-900'}`}>{n.message}</span>
                  <span className="block text-xs text-slate-400">{formatDateTime(n.createdAt)}</span>
                </button>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  )
}
