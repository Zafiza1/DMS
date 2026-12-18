// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it } from 'vitest'
import { ProgressTracker } from './ui'

const steps = [{ key: 'created', label: 'Dibuat' }, { key: 'review', label: 'Tinjauan' }, { key: 'plan', label: 'Rencana' }]

afterEach(cleanup)

describe('ProgressTracker', () => {
  it('marks the steps after a stop as not reached instead of upcoming', () => {
    render(<ProgressTracker steps={steps} current="review" stopped="Ditolak" />)
    expect(screen.getByText('Ditolak')).toBeTruthy()
    expect(screen.getByText('Tidak dilanjutkan')).toBeTruthy()
    expect(screen.queryByText('Berikutnya')).toBeNull()
  })

  it('still shows upcoming steps while the process runs', () => {
    render(<ProgressTracker steps={steps} current="review" />)
    expect(screen.getByText('Berikutnya')).toBeTruthy()
    expect(screen.queryByText('Tidak dilanjutkan')).toBeNull()
  })
})
