// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { searchErpItems } from '../api/requests'
import ErpItemInput from './ErpItemInput'

vi.mock('../api/requests', () => ({ searchErpItems: vi.fn() }))

const picked = vi.fn()
function Host() {
  const [text, setText] = useState('')
  return <ErpItemInput label="Item 1 nama" value={text} onChange={setText} onPick={(i) => { picked(i); setText(i.name) }} />
}
const show = () => render(<QueryClientProvider client={new QueryClient()}><Host /></QueryClientProvider>)

describe('ErpItemInput', () => {
  afterEach(() => { cleanup(); vi.clearAllMocks() })

  it('searches the ERP while typing and picks with the keyboard', async () => {
    const items = [{ code: 'A.1', name: 'Baut M10', uom: 'PCS' }, { code: 'A.2', name: 'Baut M12', uom: 'PCS' }]
    searchErpItems.mockResolvedValue({ ok: true, items })
    show()
    const input = screen.getByRole('combobox', { name: 'Item 1 nama' })
    await userEvent.type(input, 'baut')
    expect(await screen.findByRole('option', { name: /Baut M12/ })).toBeTruthy()
    expect(searchErpItems).toHaveBeenCalledTimes(1)
    expect(searchErpItems).toHaveBeenCalledWith('baut')
    await userEvent.keyboard('{ArrowDown}{ArrowDown}{Enter}')
    expect(picked).toHaveBeenCalledWith(items[1])
    expect(input.value).toBe('Baut M12')
    expect(screen.queryByRole('listbox')).toBeNull()
  })

  it('asks nothing for one character and leaves free text alone when the ERP fails', async () => {
    searchErpItems.mockResolvedValue({ ok: false, error: 'ERP_UNREACHABLE' })
    show()
    const input = screen.getByRole('combobox')
    await userEvent.type(input, 'b')
    await new Promise((r) => setTimeout(r, 450))
    expect(searchErpItems).not.toHaveBeenCalled()
    await userEvent.type(input, 'aut')
    await waitFor(() => expect(screen.getByText(/ERP tidak dapat dihubungi/)).toBeTruthy())
    expect(input.value).toBe('baut')
  })
})
