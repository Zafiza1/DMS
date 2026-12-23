import { describe, expect, it } from 'vitest'
import { detailErrors, duplicateMatches, formatWindow, mapUrl, toForm, toPayload, EMPTY_LOCATION } from './LocationModel'

describe('LocationModel', () => {
  it('formats the time window and falls back to 24 jam', () => {
    expect(formatWindow({ timeWindowStart: '08:00', timeWindowEnd: '16:00' })).toBe('08:00-16:00')
    expect(formatWindow({ timeWindowStart: null, timeWindowEnd: null })).toBe('24 jam')
  })

  it('builds the payload: blanks become null, code only on create, confirm_duplicate only when asked', () => {
    const form = { ...EMPTY_LOCATION, code: ' C-1 ', name: ' PT Maju ', address: 'Jl. A', city: 'Gresik', region: 'Jatim', latitude: '-7.1', is_active: false }
    expect(toPayload(form)).toEqual({
      name: 'PT Maju', type: 'customer', address: 'Jl. A', city: 'Gresik', region: 'Jatim',
      latitude: -7.1, longitude: null, contact_name: null, contact_phone: null, time_window_start: null, time_window_end: null,
      access_notes: null, erp_partner_code: null, company: null,
    })
    const full = toPayload(form, { withCode: true, withActive: true, confirmDuplicate: true })
    expect(full).toMatchObject({ code: 'C-1', is_active: false, confirm_duplicate: true })
  })

  it('maps a resource back to form strings', () => {
    expect(toForm({ code: 'A', name: 'N', type: 'warehouse', latitude: -7.5, timeWindowStart: '08:00', isActive: false }))
      .toMatchObject({ code: 'A', type: 'warehouse', latitude: '-7.5', time_window_start: '08:00', is_active: false, contact_name: '' })
  })

  it('reads duplicate matches and field errors from the error envelope', () => {
    const err = { message: 'm', body: { error: { details: [{ field: 'name', issue: 'POSSIBLE_DUPLICATE', matches: [{ id: '1', name: 'X' }] }] } } }
    expect(duplicateMatches(err)).toEqual([{ id: '1', name: 'X' }])
    expect(detailErrors(err)).toEqual({})
    const taken = { message: 'm', body: { error: { details: [{ field: 'code', issue: 'LOCATION_CODE_TAKEN', message: 'Kode sudah dipakai' }] } } }
    expect(duplicateMatches(taken)).toBeNull()
    expect(detailErrors(taken)).toEqual({ code: ['Kode sudah dipakai'] })
  })

  it('links to a map only with coordinates', () => {
    expect(mapUrl({ latitude: -7.1, longitude: 112.6 })).toContain('mlat=-7.1&mlon=112.6')
    expect(mapUrl({ latitude: null, longitude: null })).toBeNull()
  })
})
