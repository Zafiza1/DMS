// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Link, MemoryRouter, Route, Routes, useSearchParams } from 'react-router-dom'
import { afterEach, beforeEach, expect, it, vi } from 'vitest'

const auth = { user: { id: 1, roles: [], permissions: [] }, can: () => false, hasRole: () => false, logout: vi.fn() }
vi.mock('../auth/AuthContext', () => ({ useAuth: () => auth }))
vi.mock('../api/client', async (orig) => ({ ...(await orig()), api: vi.fn(async () => ({ data: [] })) }))
const { Layout } = await import('./Layout')

function List() {
  const [params, setParams] = useSearchParams()
  return (
    <>
      <p data-testid="search">{params.toString()}</p>
      <button type="button" onClick={() => setParams({ q: 'edi', cursor: 'abc' })}>Saring</button>
      <button type="button" onClick={() => setParams({})}>Bersihkan</button>
      <Link to="/other">Pindah</Link>
    </>
  )
}
const show = () => render(
  <QueryClientProvider client={new QueryClient()}>
    <MemoryRouter initialEntries={['/locations']}><Routes><Route element={<Layout />}>
      <Route path="/locations" element={<List />} />
      <Route path="/other" element={<Link to="/locations">Balik</Link>} />
    </Route></Routes></MemoryRouter>
  </QueryClientProvider>,
)
const click = (name, role = 'button') => userEvent.click(screen.getByRole(role, { name }))

beforeEach(() => { sessionStorage.clear(); auth.user.id = 1 })
afterEach(cleanup)

it('puts the filter back after another menu, and keeps it cleared once cleared', async () => {
  show()
  await click('Saring')
  await click('Pindah', 'link')
  await click('Balik', 'link')
  expect(screen.getByTestId('search').textContent).toBe('q=edi')

  await click('Bersihkan')
  expect(screen.getByTestId('search').textContent).toBe('')
  await click('Pindah', 'link')
  await click('Balik', 'link')
  expect(screen.getByTestId('search').textContent).toBe('')
})

it('never shows the filter of another user', async () => {
  show()
  await click('Saring')
  cleanup()
  auth.user.id = 2
  show()
  expect(screen.getByTestId('search').textContent).toBe('')
})
