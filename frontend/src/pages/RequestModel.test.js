import { describe, expect, it } from 'vitest'
import { apiFieldErrors, cargoGap, checkForm, firstStopIndex, missingCargo, newForm, originInfo, toForm, toPayload, typeAvailable } from './RequestModel'

const filled = (over = {}) => ({
  ...newForm('dep-1'),
  request_type_id: 't1', requester_name: ' Budi ', ...over,
})
const stop = (id, role) => ({ role, location: { id, name: id }, contact_name: '', contact_phone: '', time_window_start: '', time_window_end: '' })

describe('toPayload', () => {
  it('sends cargo dimensions as numbers and blanks as null (a draft may leave them out)', () => {
    const body = toPayload(filled({ cargo_weight_kg: '1000', cargo_volume_m3: '6.5', cargo_area_m2: '' }))
    expect(body).toMatchObject({ cargo_weight_kg: 1000, cargo_volume_m3: 6.5, cargo_area_m2: null, requester_name: 'Budi' })
  })

  it('never sends the retired emergency keys or line volume', () => {
    const body = toPayload(filled({ items: [{ direction: 'outbound', description: 'Tabung', qty: '2', uom: 'tabung', weight_kg: '30', cargo_class: 'general' }] }))
    expect(Object.keys(body)).not.toContain('is_emergency')
    expect(Object.keys(body)).not.toContain('emergency_reason')
    expect(body.items[0]).not.toHaveProperty('volume_m3')
    expect(body.items[0]).toMatchObject({ qty: 2, weight_kg: 30 })
  })

  it('keeps the urgent reason only for urgent priority', () => {
    expect(toPayload(filled({ priority: 'normal', urgent_reason: 'sisa' })).urgent_reason).toBeNull()
    expect(toPayload(filled({ priority: 'urgent', urgent_reason: ' Pasokan rumah sakit habis ' })).urgent_reason).toBe('Pasokan rumah sakit habis')
  })

  it('sends stops as location ids and skips unpicked stops', () => {
    const form = filled({ stops: [stop('a'), { ...stop(''), location: null }, stop('b')], warehouseStops: [stop('g')] })
    const sent = (typeCode) => toPayload(form, { typeCode }).locations.map((l) => [l.location_id, l.role])
    expect(sent('DLV')).toEqual([['g', 'pickup'], ['a', 'delivery'], ['b', 'delivery']])
    expect(sent('PUP')).toEqual([['a', 'pickup'], ['b', 'pickup'], ['g', 'delivery']])
    expect(firstStopIndex(form, 'DLV')).toBe(1)
    expect(firstStopIndex(form, 'PUP')).toBe(0)
  })

  it('omits stops on an edit that did not touch them, and carries expected_updated_at', () => {
    const body = toPayload(filled({ stopsTouched: false }), { isEdit: true, updatedAt: 't1' })
    expect(body).not.toHaveProperty('locations')
    expect(body.expected_updated_at).toBe('t1')
    expect(toPayload(filled({ stopsTouched: true, stops: [stop('a', 'pickup')] }), { isEdit: true, updatedAt: 't1' }).locations).toHaveLength(1)
  })
})

describe('toForm', () => {
  const resource = {
    type: { id: 't1' }, departmentId: 'd1', requesterName: 'Budi', channel: 'email', requestedPriority: 'urgent', urgentReason: 'Kehabisan stok',
    cargoWeightKg: '1000.000', cargoVolumeM3: null, cargoAreaM2: '4',
    items: [{ direction: 'outbound', description: 'Tabung', qty: '10', uom: 'tabung', weightKg: '500', cargoClass: 'pressurized_gas' }],
    locations: [{ role: 'pickup', locationName: 'Gudang', locationId: 'l1' }, { role: 'delivery', locationName: 'Pabrik' }],
  }

  it('maps the cargo fields and keeps what the ERP/older rows lack empty', () => {
    const f = toForm(resource)
    expect(f).toMatchObject({ cargo_weight_kg: '1000', cargo_volume_m3: '', cargo_area_m2: '4', priority: 'urgent', urgent_reason: 'Kehabisan stok' })
  })

  it('shows the delivery points only, and keeps one without a location id as a name that must be re-picked', () => {
    const f = toForm(resource)
    expect(f.warehouseStops[0].location.id).toBe('l1')
    expect(f.stops).toHaveLength(1)
    expect(f.stops[0]).toMatchObject({ location: null, keptName: 'Pabrik' })
  })
})

describe('single note and request types', () => {
  it('merges an old description and special requirements into one note, without repeating equal text', () => {
    const form = toForm({ description: 'Pakai lift', specialRequirements: 'Jam 8 saja' })
    expect(form.description).toBe('Pakai lift\nJam 8 saja')
    expect(toPayload(form)).toMatchObject({ description: 'Pakai lift\nJam 8 saja', special_requirements: null })
    expect(toForm({ description: 'Sama', specialRequirements: 'Sama' }).description).toBe('Sama')
  })

  it('leaves the retired fields out of the body, so saved values are kept', () => {
    const body = toPayload(filled())
    for (const key of ['channel', 'channel_ref', 'business_ref_type']) expect(body).not.toHaveProperty(key)
  })

  it('opens only delivery and pickup for new requests', () => {
    expect(['DLV', 'PUP', 'MOV'].map(typeAvailable)).toEqual([true, true, false])
  })
})

describe('checkForm', () => {
  it('lets a draft through without cargo dimensions', () => {
    expect(checkForm(filled(), { submit: false })).toEqual({})
  })

  it('requires an urgent reason of 10 to 500 characters', () => {
    expect(checkForm(filled({ priority: 'urgent', urgent_reason: 'pendek' }), { submit: false }).urgent_reason).toBeTruthy()
    expect(checkForm(filled({ priority: 'urgent', urgent_reason: 'Pasokan rumah sakit habis' }), { submit: false }).urgent_reason).toBeUndefined()
  })

  it('flags an item row with values but no item name instead of dropping it (QA T-078 F2)', () => {
    const form = filled({})
    form.items = [{ ...form.items[0] }, { direction: 'outbound', description: ' ', qty: '5', uom: '', weight_kg: '', cargo_class: 'general' }]
    expect(checkForm(form, { submit: false }).items).toMatch(/^Barang 2: nama barang wajib diisi/)
    form.items[1] = { ...form.items[1], qty: '' }
    expect(checkForm(form, { submit: false }).items).toBeUndefined()
  })

  it('rejects negative or non numeric cargo values', () => {
    expect(checkForm(filled({ cargo_weight_kg: '-1', cargo_volume_m3: 'abc' }), { submit: false })).toHaveProperty('cargo_weight_kg')
    expect(checkForm(filled({ cargo_weight_kg: '-1', cargo_volume_m3: 'abc' }), { submit: false })).toHaveProperty('cargo_volume_m3')
  })

  it('needs an item and two stops to submit', () => {
    const e = checkForm(filled(), { submit: true })
    expect(Object.keys(e)).toEqual(['items', 'stops'])
    const ok = filled({
      items: [{ direction: 'outbound', description: 'X', qty: '1', uom: '', weight_kg: '', cargo_class: 'general' }],
      stops: [stop('a', 'pickup'), stop('b', 'delivery')],
    })
    expect(checkForm(ok, { submit: true })).toEqual({})
  })
})

describe('cargo helpers', () => {
  it('lists each dimension that is empty or not above 0', () => {
    expect(missingCargo({ cargo_weight_kg: '10', cargo_volume_m3: '0', cargo_area_m2: '' }).map((f) => f.short)).toEqual(['volume', 'luas permukaan'])
    expect(cargoGap({ cargoWeightKg: '5', cargoVolumeM3: null, cargoAreaM2: '2' })).toEqual(['volume'])
  })
})

describe('apiFieldErrors', () => {
  it('reads Laravel errors and the details[] of CARGO_DIMENSIONS_REQUIRED', () => {
    const err = { errors: { channel: ['Saluran wajib diisi.'] }, body: { error: { details: [{ field: 'cargo_area_m2' }, { field: 'cargo_volume_m3', message: 'Volume wajib.' }] } } }
    expect(apiFieldErrors(err)).toEqual({ channel: 'Saluran wajib diisi.', cargo_area_m2: 'Wajib diisi.', cargo_volume_m3: 'Volume wajib.' })
  })
})

describe('originInfo', () => {
  it('tells ERP from manual', () => {
    expect(originInfo('erp').label).toBe('ERP')
    expect(originInfo('manual').label).toBe('Manual')
    expect(originInfo(undefined).label).toBe('Manual')
  })
})
