import { describe, expect, it } from 'vitest'
import { setLanguageForTests } from '../i18n'
import {
  connectionBody, hostOf, isActiveRun, itemOutcome, needsNewSecret, reasonText, runCounts, runDuration, runStatus, toConnectionForm,
} from './ErpModel'

setLanguageForTests('id')

describe('ERP model', () => {
  it('labels run statuses and knows which ones still move', () => {
    expect(runStatus('failed')).toEqual({ label: 'Gagal', tone: 'red' })
    expect(runStatus('partial').tone).toBe('amber')
    expect(runStatus('weird').label).toBe('weird')
    expect(isActiveRun('queued')).toBe(true)
    expect(isActiveRun('running')).toBe(true)
    expect(isActiveRun('succeeded')).toBe(false)
    expect(itemOutcome('created').tone).toBe('emerald')
  })

  it('explains reason codes and keeps unknown ones', () => {
    expect(reasonText('UNMAPPED_DOC_TYPE')).toMatch(/belum dipetakan/)
    expect(reasonText('NEW_CODE_X')).toBe('NEW_CODE_X')
    expect(reasonText(null)).toBe('')
  })

  it('summarises counters and duration', () => {
    expect(runCounts({ read: 8, created: 3, updated: 0, failed: 1 })).toBe('8 dibaca · 3 dibuat · 1 gagal')
    expect(runCounts({ read: 0 })).toBe('Tidak ada dokumen baru')
    expect(runDuration('2026-12-19T01:00:00Z', '2026-12-19T01:01:05Z')).toBe('1 m 05 d')
    expect(runDuration('2026-12-19T01:00:00Z', '2026-12-19T01:00:42Z')).toBe('42 d')
    expect(runDuration('2026-12-19T01:00:00Z', null)).toBe('')
  })

  it('compares hosts like the server (scheme, host, port)', () => {
    expect(hostOf('https://ERP.example.com/api')).toBe('https://erp.example.com')
    expect(hostOf('https://erp.example.com:8443/x')).toBe('https://erp.example.com:8443')
    expect(hostOf('not a url')).toBe('')
  })

  it('asks for a new secret only when a saved host changes and none is typed', () => {
    const saved = { baseUrl: 'https://erp.example.com/api', hasSecret: true }
    const form = (baseUrl, secret = '') => ({ ...toConnectionForm(saved), baseUrl, secret })
    expect(needsNewSecret(saved, form('https://erp.example.com/v2'))).toBe(false) // same host, other path
    expect(needsNewSecret(saved, form('https://erp2.example.com/api'))).toBe(true)
    expect(needsNewSecret(saved, form('https://erp2.example.com/api', 'new-secret-123'))).toBe(false)
    expect(needsNewSecret({ baseUrl: null, hasSecret: false }, form('https://erp.example.com'))).toBe(false) // first save
  })

  it('maps the connection form and never sends an empty secret', () => {
    const f = toConnectionForm({ baseUrl: 'https://erp.example.com', authType: 'bearer', hasSecret: true, isActive: true, intervalMinutes: 30 })
    expect(f).toEqual({ baseUrl: 'https://erp.example.com', authType: 'bearer', secret: '', isActive: true, intervalMinutes: '30' })
    expect(connectionBody({ ...f, baseUrl: ' https://erp.example.com ' })).toEqual({ base_url: 'https://erp.example.com', auth_type: 'bearer', is_active: true, interval_minutes: 30 })
    expect(connectionBody({ ...f, secret: 'abcdefgh1' }).secret).toBe('abcdefgh1')
    expect(toConnectionForm(null)).toMatchObject({ baseUrl: '', authType: 'api_key', isActive: false, intervalMinutes: '15' })
  })
})
