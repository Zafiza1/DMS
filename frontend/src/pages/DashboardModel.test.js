import { describe, expect, it } from 'vitest'
import { formatQty } from '../format'
import { setLanguageForTests } from '../i18n'
import { upcomingDates, upcomingOf } from './DashboardModel'

const trip = (id, phase, depart, attention = null) => ({ id, phase, attention, scheduledDepartAt: depart })

describe('upcomingDates', () => {
  it('lists today and the following days as local dates', () => {
    expect(upcomingDates(3, new Date(2026, 11, 31, 22, 0))).toEqual(['2026-12-31', '2027-01-01', '2027-01-02'])
    expect(upcomingDates(0, new Date(2026, 0, 5))).toEqual(['2026-01-05'])
  })
})

describe('upcomingOf', () => {
  it('keeps trips not started and on time, earliest departure first, across days', () => {
    const today = [
      trip('road', 'onRoad', '2026-12-18T06:00:00+07:00'),
      trip('late', 'notStarted', '2026-12-18T07:00:00+07:00', 'late_departure'),
      trip('noon', 'notStarted', '2026-12-18T12:00:00+07:00'),
      trip('done', 'finished', '2026-12-18T05:00:00+07:00'),
    ]
    const tomorrow = [trip('t2', 'notStarted', '2026-12-19T08:00:00+07:00'), trip('notime', 'notStarted', null)]
    const later = [trip('t1', 'notStarted', '2026-12-18T09:00:00+07:00')]
    expect(upcomingOf([today, tomorrow, later]).map((t) => t.id)).toEqual(['t1', 'noon', 't2', 'notime'])
  })

  it('caps the list and tolerates days that did not load', () => {
    const many = Array.from({ length: 9 }, (_, i) => trip(`x${i}`, 'notStarted', `2026-12-19T0${i}:00:00+07:00`))
    expect(upcomingOf([undefined, many], 4).map((t) => t.id)).toEqual(['x0', 'x1', 'x2', 'x3'])
    expect(upcomingOf(undefined)).toEqual([])
  })
})

describe('formatQty', () => {
  it('reads API decimals as quantities in the active language', () => {
    setLanguageForTests('id')
    expect(formatQty('10.000')).toBe('10')
    expect(formatQty('1500.500')).toBe('1.500,5')
    expect(formatQty(0)).toBe('0')
    expect(formatQty(null)).toBe('—')
    expect(formatQty('')).toBe('—')
    setLanguageForTests('en')
    expect(formatQty('1500.5')).toBe('1,500.5')
    setLanguageForTests('id')
  })
})
