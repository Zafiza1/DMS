import { describe, expect, it } from 'vitest'
import { CARD_LIMIT, buildMove, capacityLines, cardsFor, isCylinderItem, moveErrorText, parseMoveCount, remainingOf } from './cylinderModel'

const item = (over = {}) => ({ id: 'i1', description: 'oksigen', qty: 10, uom: 'tabung', remainingQty: 10, cargoClass: 'pressurized_gas', ...over })

describe('cylinder model', () => {
  it('detects cylinder items by flag, UoM or cargo class', () => {
    expect(isCylinderItem(item({ isCylinder: false }))).toBe(false)
    expect(isCylinderItem(item({ uom: 'tabung', cargoClass: 'general' }))).toBe(true)
    expect(isCylinderItem(item({ uom: 'kg', cargoClass: 'liquid_gas' }))).toBe(true)
    expect(isCylinderItem(item({ uom: 'karton', cargoClass: 'general' }))).toBe(false)
  })

  it('renders one card per remaining unit up to the limit and none above it', () => {
    expect(cardsFor(item())).toHaveLength(10)
    expect(cardsFor(item({ qty: 10, remainingQty: 3 })).map((c) => c.label)).toEqual(['t8', 't9', 't10'])
    expect(cardsFor(item({ qty: CARD_LIMIT, remainingQty: CARD_LIMIT }))).toHaveLength(CARD_LIMIT)
    expect(cardsFor(item({ qty: 60, remainingQty: 60 }))).toEqual([])
    expect(cardsFor(item({ uom: 'karton', cargoClass: 'general' }))).toEqual([])
    expect(cardsFor(item({ remainingQty: 0 }))).toEqual([])
  })

  it('falls back to the requested quantity when remaining is missing', () => {
    expect(remainingOf({ qty: 7 })).toBe(7)
    expect(remainingOf({ qty: 7, remainingQty: 2 })).toBe(2)
  })

  it('validates the move count with the spec messages', () => {
    expect(parseMoveCount('3', 10)).toEqual({ ok: true, n: 3 })
    expect(parseMoveCount('', 10).error).toBe('Jumlah harus bilangan bulat lebih dari 0')
    expect(parseMoveCount('0', 10).ok).toBe(false)
    expect(parseMoveCount('2,5', 10).ok).toBe(false)
    expect(parseMoveCount('-1', 10).ok).toBe(false)
    expect(parseMoveCount('5', 2).error).toBe('Sisa hanya 2 tabung')
  })

  it('builds the API move', () => {
    expect(buildMove(item(), 'TR-1', 3)).toEqual({ request_item_id: 'i1', to_trip_key: 'TR-1', qty: 3 })
    expect(buildMove(item(), 'TR-1', 3, 'TR-2').from_trip_key).toBe('TR-2')
  })

  it('reads the refusal text from the error envelope', () => {
    const err = { status: 422, message: 'Aturan bisnis dilanggar', body: { error: { details: [{ issue: 'CAPACITY_EXCEEDED', message: 'Hanya 4 dari 7 tabung yang muat' }] } } }
    expect(moveErrorText(err)).toBe('Hanya 4 dari 7 tabung yang muat')
    expect(moveErrorText({ status: 422, message: 'Sisa hanya 2 tabung' })).toBe('Sisa hanya 2 tabung')
    expect(moveErrorText({ status: 409, message: 'x' })).toMatch(/diubah di tempat lain/)
  })

  it('shows the three capacity dimensions as the API returns them', () => {
    const v = { code: 'CAPACITY_EXCEEDED', context: { details: [
      { dimension: 'weight', unit: 'kg', load: 5200, capacity: 4000 },
      { dimension: 'volume', unit: 'm3', load: 12.5, capacity: 10 },
      { dimension: 'area', unit: 'm2', load: 9, capacity: 8 },
    ] } }
    expect(capacityLines(v)).toEqual(['Berat 5.200 dari 4.000 kg', 'Volume 12,5 dari 10 m3', 'Luas dek 9 dari 8 m2'])
    expect(capacityLines({})).toEqual([])
  })
})
