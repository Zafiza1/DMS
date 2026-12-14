import { afterEach, describe, expect, it, vi } from 'vitest'
import { readableErrors } from '../components/plan/planModel'
import { api, fieldErrors } from './client'

// T-058 N1: body of a constraint refusal (BUSINESS_RULE_VIOLATION) as the backend answers it.
const constraintBody = {
  message: 'Plan has errors',
  validation: { errors: 1, warnings: 0, violations: [{ code: 'QTY_MISMATCH', severity: 'error', message: 'qty differs' }] },
  error: {
    code: 'BUSINESS_RULE_VIOLATION',
    message: 'Aturan bisnis tidak terpenuhi, periksa pelanggaran yang tercantum',
    details: [{ field: 'item', issue: 'QTY_MISMATCH', severity: 'error', message: 'qty differs', entity: 'i-1' }],
    correlationId: 'c-1',
  },
}

const validationBody = {
  message: 'The name field is required.',
  errors: { name: ['The name field is required.'] },
  error: { code: 'VALIDATION_FAILED', message: 'x', details: [{ field: 'name', issue: 'required', message: 'The name field is required.' }], correlationId: 'c-2' },
}

afterEach(() => vi.unstubAllGlobals())

async function failWith(status, body) {
  vi.stubGlobal('localStorage', { getItem: () => null, setItem() {}, removeItem() {} })
  vi.stubGlobal('fetch', async () => ({ ok: false, status, json: async () => body }))
  return api('/x').catch((e) => e)
}

describe('fieldErrors', () => {
  it('ignores the violation array of a constraint 422', () => {
    expect(fieldErrors(constraintBody)).toBeUndefined()
  })

  it('keeps the legacy errors map of a validation 422', () => {
    expect(fieldErrors(validationBody)).toEqual({ name: ['The name field is required.'] })
  })

  it('accepts a plain details map', () => {
    expect(fieldErrors({ error: { details: { name: ['bad'] } } })).toEqual({ name: ['bad'] })
  })
})

describe('api() on a constraint 422', () => {
  it('prints no [object Object] and keeps the violations for ViolationList', async () => {
    const err = await failWith(422, constraintBody)
    expect(err.status).toBe(422)
    expect(err.errors).toBeUndefined()
    expect(readableErrors(err.errors).join(' ')).not.toContain('[object Object]')
    expect(err.body.validation.violations).toHaveLength(1)
  })

  it('still lists field errors of a validation 422', async () => {
    const err = await failWith(422, validationBody)
    expect(readableErrors(err.errors)).toEqual(['The this field field is required.'])
  })
})
