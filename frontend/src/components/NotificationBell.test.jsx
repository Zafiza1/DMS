// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { badgeText, notificationLink } from './NotificationModel'

vi.mock('../api/notifications', () => ({
  getUnreadCount: vi.fn(), listNotifications: vi.fn(), markNotificationRead: vi.fn(), markAllNotificationsRead: vi.fn(),
}))
const api = await import('../api/notifications')
const { default: NotificationBell } = await import('./NotificationBell')

const item = (over = {}) => ({ id: 'n1', event: 'request.submitted', message: 'Permintaan DR-1 menunggu validasi Anda', entityType: 'request', entityId: 'r1', data: {}, readAt: null, createdAt: '2026-12-16T01:00:00Z', ...over })
const renderBell = () => render(
  <QueryClientProvider client={new QueryClient()}><MemoryRouter><NotificationBell /></MemoryRouter></QueryClientProvider>,
)

beforeEach(() => {
  vi.clearAllMocks()
  api.getUnreadCount.mockResolvedValue({ data: { unreadCount: 3 } })
  api.listNotifications.mockResolvedValue({ data: [item(), item({ id: 'n2', readAt: 'x', message: 'Rencana PLN-1 disetujui' })], meta: { unreadCount: 3 } })
  api.markNotificationRead.mockResolvedValue({})
  api.markAllNotificationsRead.mockResolvedValue({})
})
afterEach(cleanup)

describe('NotificationBell', () => {
  it('shows the unread count and lists notifications in Indonesian', async () => {
    renderBell()
    expect((await screen.findByTestId('notification-badge')).textContent).toBe('3')
    await userEvent.click(screen.getByRole('button', { name: /Notifikasi, 3 belum dibaca/ }))
    expect(await screen.findByText('Permintaan DR-1 menunggu validasi Anda')).toBeTruthy()
    expect(screen.getByText('Rencana PLN-1 disetujui')).toBeTruthy()
  })

  it('marks an item read when opened and all as read on request', async () => {
    renderBell()
    await userEvent.click(await screen.findByRole('button', { name: /Notifikasi/ }))
    await userEvent.click(await screen.findByText('Permintaan DR-1 menunggu validasi Anda'))
    await waitFor(() => expect(api.markNotificationRead).toHaveBeenCalledWith('n1'))

    await userEvent.click(screen.getByRole('button', { name: /Notifikasi/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Tandai semua dibaca' }))
    await waitFor(() => expect(api.markAllNotificationsRead).toHaveBeenCalled())
  })

  it('shows an empty state', async () => {
    api.getUnreadCount.mockResolvedValue({ data: { unreadCount: 0 } })
    api.listNotifications.mockResolvedValue({ data: [], meta: {} })
    renderBell()
    await userEvent.click(await screen.findByRole('button', { name: 'Notifikasi' }))
    expect(await screen.findByText('Belum ada notifikasi')).toBeTruthy()
    expect(screen.queryByTestId('notification-badge')).toBeNull()
  })
})

describe('NotificationModel', () => {
  it('maps entities to screens and caps the badge', () => {
    expect(notificationLink({ entityType: 'request', entityId: 'r1' })).toBe('/requests/r1')
    expect(notificationLink({ entityType: 'plan', entityId: 'p1' })).toBe('/plans/p1')
    expect(notificationLink({ entityType: 'plan_change', entityId: 'c1', data: { plan_id: 'p9' } })).toBe('/plans/p9')
    expect(notificationLink({ entityType: 'x', entityId: 'c1' })).toBeNull()
    expect(badgeText(0)).toBe('')
    expect(badgeText(120)).toBe('99+')
  })
})
