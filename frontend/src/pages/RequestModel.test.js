import { describe, expect, it } from 'vitest'
import { apiFieldErrors, cargoGap, checkForm, missingCargo, newForm, originInfo, toForm, toPayload } from './RequestModel'

const filled = (over = {}) => ({
  ...newForm('dep-1'),
  request_type_id: 't1', requester_name: ' Budi ', channel: 'phone', ...over,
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
    const form = filled({ stops: [stop('a', 'pickup'), { ...stop('', 'delivery'), location: null }, stop('b', 'delivery')] })
    expect(toPayload(form).locations.map((l) => [l.location_id, l.role])).toEqual([['a', 'pickup'], ['b', 'delivery']])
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

  it('keeps a stop without a location id as a name that must be re-picked', () => {
    const f = toForm(resource)
    expect(f.stops[0].location.id).toBe('l1')
    expect(f.stops[1]).toMatchObject({ location: null, keptName: 'Pabrik' })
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

  it('flags an item row with values but no description instead of dropping it (QA T-078 F2)', () => {
    const form = filled({})
    form.items = [{ ...form.items[0] }, { direction: 'outbound', description: ' ', qty: '5', uom: '', weight_kg: '', cargo_class: 'general' }]
    expect(checkForm(form, { submit: false }).items).toMatch(/^Item 2: deskripsi wajib diisi/)
    form.items[1] = { ...form.items[1], qty: '' }
    expect(checkForm(form, { submit: false }).items).toBeUndefined()
  })

  it('rejects negative or non numeric cargo values', () => {
    expect(checkForm(filled({ cargo_weight_kg: '-1', cargo_volume_m3: 'abc' }), { submit: false })).toHaveProperty('cargo_weight_kg')
    expect(checkForm(filled({ cargo_weight_kg: '-1', cargo_volume_m3: 'abc' }), { submit: false })).toHaveProperty('cargo_volume_m3')
  })

  it('needs evidence, an item and two stops to submit a memo request', () => {
    const e = checkForm(filled({ channel: 'memo' }), { submit: true, evidenceCount: 0 })
    expect(Object.keys(e)).toEqual(expect.arrayContaining(['evidence', 'items', 'stops']))
    const ok = filled({
      channel: 'memo', items: [{ direction: 'outbound', description: 'X', qty: '1', uom: '', weight_kg: '', cargo_class: 'general' }],
      stops: [stop('a', 'pickup'), stop('b', 'delivery')],
    })
    expect(checkForm(ok, { submit: true, evidenceCount: 1 })).toEqual({})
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
