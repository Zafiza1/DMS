// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { Dialog } from './index'

afterEach(cleanup)

function Harness({ onClose = () => {}, ...props }) {
  const [open, setOpen] = useState(false)
  return (
    <div>
      <button type="button" onClick={() => setOpen(true)}>Buka</button>
      {open && (
        <Dialog title="Judul" onClose={() => { onClose(); setOpen(false) }} {...props}>
          <button type="button">Satu</button>
          <button type="button">Dua</button>
        </Dialog>
      )}
    </div>
  )
}
const backdrop = () => screen.getByRole('dialog').previousSibling

describe('Dialog', () => {
  it('moves focus in, traps Tab both ways, closes on Escape and returns focus to the opener', async () => {
    const user = userEvent.setup()
    render(<Harness />)
    const opener = screen.getByRole('button', { name: 'Buka' })
    await user.click(opener)
    expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Satu' }))
    await user.tab()
    expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Dua' }))
    await user.tab() // wraps to the close button at the top
    expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Tutup' }))
    await user.tab({ shift: true })
    expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Dua' }))
    await user.keyboard('{Escape}')
    expect(screen.queryByRole('dialog')).toBeNull()
    expect(document.activeElement).toBe(opener)
  })

  it('ignores Escape and backdrop while busy', async () => {
    const user = userEvent.setup()
    const onClose = vi.fn()
    render(<Harness busy onClose={onClose} />)
    await user.click(screen.getByRole('button', { name: 'Buka' }))
    await user.keyboard('{Escape}')
    await user.click(backdrop())
    expect(onClose).not.toHaveBeenCalled()
  })

  it('closes on a backdrop click only when nothing was typed', async () => {
    const user = userEvent.setup()
    const dirtyClose = vi.fn()
    const { unmount } = render(<Harness dirty onClose={dirtyClose} />)
    await user.click(screen.getByRole('button', { name: 'Buka' }))
    await user.click(backdrop())
    expect(dirtyClose).not.toHaveBeenCalled()
    await user.keyboard('{Escape}')
    expect(dirtyClose).toHaveBeenCalledTimes(1)
    unmount()
    const cleanClose = vi.fn()
    render(<Harness onClose={cleanClose} />)
    await user.click(screen.getByRole('button', { name: 'Buka' }))
    await user.click(backdrop())
    expect(cleanClose).toHaveBeenCalledTimes(1)
  })

  it('has a close button that works even after typing, but not while busy', async () => {
    const user = userEvent.setup()
    const onClose = vi.fn()
    const { unmount } = render(<Harness dirty onClose={onClose} />)
    await user.click(screen.getByRole('button', { name: 'Buka' }))
    await user.click(screen.getByRole('button', { name: 'Tutup' }))
    expect(onClose).toHaveBeenCalledTimes(1)
    unmount()
    const busyClose = vi.fn()
    render(<Harness busy onClose={busyClose} />)
    await user.click(screen.getByRole('button', { name: 'Buka' }))
    expect(screen.getByRole('button', { name: 'Tutup' }).disabled).toBe(true)
    expect(busyClose).not.toHaveBeenCalled()
  })

  it('caps its height to the screen and scrolls the body', async () => {
    const user = userEvent.setup()
    render(<Harness />)
    await user.click(screen.getByRole('button', { name: 'Buka' }))
    const dialog = screen.getByRole('dialog')
    expect(dialog.className).toMatch(/max-h-\[calc\(100dvh/)
    expect(screen.getByRole('button', { name: 'Satu' }).parentElement.className).toMatch(/overflow-y-auto/)
  })
})
