// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { openBlob } from './openBlob'

afterEach(() => vi.restoreAllMocks())

describe('openBlob (T086-01)', () => {
  it('saves a PDF under its own name instead of opening a blob: tab', () => {
    URL.createObjectURL = vi.fn(() => 'blob:x')
    URL.revokeObjectURL = vi.fn()
    const open = vi.spyOn(window, 'open').mockImplementation(() => null)
    const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {})

    expect(openBlob(new Blob(['%PDF'], { type: 'application/pdf' }), 'stnk.pdf')).toBe('download')
    expect(click).toHaveBeenCalled()
    expect(open).not.toHaveBeenCalled()
  })

  it('opens an image in a new tab', () => {
    URL.createObjectURL = vi.fn(() => 'blob:y')
    URL.revokeObjectURL = vi.fn()
    const open = vi.spyOn(window, 'open').mockImplementation(() => null)

    expect(openBlob(new Blob(['x'], { type: 'image/png' }), 'foto.png')).toBe('tab')
    expect(open).toHaveBeenCalledWith('blob:y', '_blank', 'noopener')
  })
})
