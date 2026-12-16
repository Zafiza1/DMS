import { describe, expect, it } from 'vitest'
import { createPinService, pinProblem, retryDelayMs } from './pin'
import { createMemoryStore } from './storage/memory'

const make = (clock = { t: 1_000_000 }) => {
  const store = createMemoryStore()
  return { store, clock, pin: createPinService({ store, now: () => clock.t, iterations: 1000 }) }
}

describe('field PIN', () => {
  it('refuses weak or username-equal PINs', () => {
    for (const p of ['12345', 'abcdef', '111111', '123456', '987654']) expect(pinProblem(p)).toBeTruthy()
    expect(pinProblem('481516', '481516@x.id')).toBeTruthy()
    expect(pinProblem('482916', 'a@x.id')).toBeNull()
  })

  it('stores only a hash, verifies, and never keeps the PIN', async () => {
    const { pin, store } = make()
    await pin.set('482916')
    expect(JSON.stringify(await store.get('meta', 'pin'))).not.toContain('482916')
    expect((await pin.verify('482916')).ok).toBe(true)
  })

  it('backs off after 3 wrong tries and locks at 5 until clearLock', async () => {
    const { pin, clock } = make()
    await pin.set('482916')
    expect((await pin.verify('000001')).remaining).toBe(4)
    expect((await pin.verify('000001')).remaining).toBe(3)
    const third = await pin.verify('000001')
    expect(third.retryAfterMs).toBe(retryDelayMs(3))
    expect((await pin.verify('482916')).retryAfterMs).toBeGreaterThan(0) // right PIN still waits
    clock.t += 5000
    await pin.verify('000001')
    clock.t += 5000
    expect((await pin.verify('000001')).locked).toBe(true)
    clock.t += 60_000
    expect((await pin.verify('482916')).locked).toBe(true)
    await pin.clearLock()
    expect((await pin.verify('482916')).ok).toBe(true)
  })

  it('asks for the PIN after 8 hours without use', async () => {
    const { pin, clock } = make()
    await pin.set('482916')
    expect(await pin.needsUnlock()).toBe(false)
    clock.t += 8 * 3600 * 1000
    expect(await pin.needsUnlock()).toBe(true)
  })
})
