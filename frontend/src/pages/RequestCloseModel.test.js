import { describe, expect, it } from 'vitest'
import { closeBody, closeErrors, leftOf, tomorrow } from './RequestCloseModel'

const line = { id: 'a', qty: 10, reportedQty: null }
const delivery = { items: [line], trips: [{ result: 'partial' }] }

describe('closing a request', () => {
  it('sees what is missing only once a quantity is filled in', () => {
    expect(leftOf(delivery, { a: '' })).toBe(false)
    expect(leftOf(delivery, { a: '10' })).toBe(false)
    expect(leftOf(delivery, { a: '6' })).toBe(true)
    expect(leftOf({ items: [{ id: 'b', qty: null }], trips: [{ result: 'failed' }] }, {})).toBe(true)
  })

  it('asks for quantities within the request, and a reason when goods are missing', () => {
    const form = { qty: { a: '' }, remaining: 'replan', neededBy: '', note: '', short: false }
    expect(Object.keys(closeErrors([line], form))).toEqual(['a'])
    expect(Object.keys(closeErrors([line], { ...form, qty: { a: '11' } }))).toEqual(['a'])
    expect(Object.keys(closeErrors([line], { ...form, qty: { a: '6' }, short: true }))).toEqual(['neededBy', 'note'])
    expect(closeErrors([line], { ...form, qty: { a: '10' } })).toEqual({})
  })

  it('sends the choice for the rest only when something is missing', () => {
    const form = { qty: { a: '6' }, remaining: 'replan', neededBy: '2027-01-05', note: ' Toko tutup ', short: true }
    expect(closeBody([line], form)).toEqual({ items: [{ request_item_id: 'a', delivered_qty: 6 }], note: 'Toko tutup', remaining: 'replan', needed_by: '2027-01-05' })
    expect(closeBody([line], { ...form, qty: { a: '10' }, note: '', short: false })).toEqual({ items: [{ request_item_id: 'a', delivered_qty: 10 }], note: null })
    expect(tomorrow(new Date(2026, 11, 31, 23))).toBe('2027-01-01')
  })
})
