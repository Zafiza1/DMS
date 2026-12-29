// @vitest-environment jsdom
import { act, cleanup, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import LoginPage from './LoginPage'

afterEach(cleanup)

describe('field LoginPage', () => {
  it('submits the typed credentials with the Masuk button', async () => {
    const login = vi.fn().mockResolvedValue(undefined)
    render(<LoginPage actions={{ login }} />)
    await userEvent.type(screen.getByLabelText('Nama pengguna'), 'budi')
    await userEvent.type(screen.getByLabelText('Kata sandi'), 'rahasia')
    await userEvent.click(screen.getByRole('button', { name: 'Masuk' }))
    expect(login).toHaveBeenCalledWith({ username: 'budi', password: 'rahasia' })
  })

  it('shows and hides the password', async () => {
    render(<LoginPage actions={{ login: vi.fn() }} />)
    const input = screen.getByLabelText('Kata sandi')
    expect(input).toHaveProperty('type', 'password')
    await userEvent.click(screen.getByRole('button', { name: 'Tampilkan kata sandi' }))
    expect(input).toHaveProperty('type', 'text')
    await userEvent.click(screen.getByRole('button', { name: 'Sembunyikan kata sandi' }))
    expect(input).toHaveProperty('type', 'password')
  })

  it('follows the browser online/offline events', () => {
    render(<LoginPage actions={{ login: vi.fn() }} />)
    act(() => { window.dispatchEvent(new Event('offline')) })
    expect(screen.getByText(/Tanpa internet/)).toBeTruthy()
    act(() => { window.dispatchEvent(new Event('online')) })
    expect(screen.getByText('Terhubung')).toBeTruthy()
  })

  it('offers Supervisor help when another user still has a queue on the device', async () => {
    const err = Object.assign(new Error('x'), { code: 'QUEUE_OTHER_USER' })
    const onAssist = vi.fn()
    render(<LoginPage actions={{ login: vi.fn().mockRejectedValue(err) }} onAssist={onAssist} />)
    await userEvent.type(screen.getByLabelText('Nama pengguna'), 'budi')
    await userEvent.type(screen.getByLabelText('Kata sandi'), 'x')
    await userEvent.click(screen.getByRole('button', { name: 'Masuk' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Bantuan Supervisor' }))
    expect(onAssist).toHaveBeenCalled()
  })
})
