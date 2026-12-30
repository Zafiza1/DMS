// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import ChangePasswordPage from './ChangePasswordPage'

afterEach(cleanup)

async function fill(next, again) {
  await userEvent.type(screen.getByLabelText('Kata sandi saat ini'), 'awal-kantor')
  await userEvent.type(screen.getByLabelText('Kata sandi baru'), next)
  await userEvent.type(screen.getByLabelText('Ulangi kata sandi baru'), again)
  await userEvent.click(screen.getByRole('button', { name: 'Simpan kata sandi' }))
}

describe('field ChangePasswordPage', () => {
  it('sends the current and the new password', async () => {
    const changePassword = vi.fn().mockResolvedValue(undefined)
    render(<ChangePasswordPage actions={{ changePassword }} />)
    await fill('truk-biru-77', 'truk-biru-77')
    expect(changePassword).toHaveBeenCalledWith({ current: 'awal-kantor', next: 'truk-biru-77' })
  })

  it('stops when the repeat differs, and shows the reason the server gives', async () => {
    const changePassword = vi.fn().mockRejectedValue({ message: 'umum', body: { error: { details: [{ message: 'Kata sandi terlalu umum' }] } } })
    render(<ChangePasswordPage actions={{ changePassword }} />)
    await fill('truk-biru-77', 'lain')
    expect(screen.getByRole('alert').textContent).toBe('Kata sandi baru tidak sama')
    expect(changePassword).not.toHaveBeenCalled()
    await userEvent.clear(screen.getByLabelText('Ulangi kata sandi baru'))
    await userEvent.type(screen.getByLabelText('Ulangi kata sandi baru'), 'truk-biru-77')
    await userEvent.click(screen.getByRole('button', { name: 'Simpan kata sandi' }))
    expect((await screen.findByRole('alert')).textContent).toBe('Kata sandi terlalu umum')
  })
})
