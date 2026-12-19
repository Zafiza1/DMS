import { describe, expect, it } from 'vitest'
import { EMPTY_VEHICLE, attachmentProblem, toVehicleForm, vehicleBody } from './VehicleFormModel'

const apiVehicle = {
  id: 'v1', plateNo: 'B 9101 DMS', type: 'Truk Box', ownership: 'rental',
  capacityWeightKg: '8000.000', capacityVolumeM3: '30.500', capacityDeckAreaM2: '14.000',
  capacityDims: { length_m: 6.2, width_m: 2.3, height_m: 2.2 }, equipment: ['Terpal', 'APAR'], eligibleCargo: ['general'],
  brand: 'Hino', model: 'Dutro', year: 2021, colour: 'Putih', chassisNo: 'MJE123', engineNo: 'W04D99', fuelType: 'Solar',
  odometerKm: 120500, odometerReadOn: '2026-12-01', requiredLicenseClass: 'B1', homeDepotId: 'loc-1', gpsDeviceId: 'GPS-7',
  taxDueOn: '2027-03-01', vendorName: 'PT Sewa', contractNo: 'K-01', contractFrom: '2026-01-01', contractTo: '2027-01-01',
  documents: [
    { type: 'stnk', no: 'STNK-1', expiresOn: '2027-05-01', attachments: [] },
    { type: 'kir', no: null, expiresOn: null, attachments: [] },
    { type: 'insurance', no: 'POL-9', expiresOn: '2027-02-01', attachments: [] },
  ],
}

describe('vehicle form model', () => {
  it('fills identity, documents, operations and contract from the API', () => {
    const f = toVehicleForm(apiVehicle)
    expect(f).toMatchObject({
      capacityWeightKg: '8000', capacityVolumeM3: '30.5', capacityDeckAreaM2: '14',
      brand: 'Hino', year: '2021', chassisNo: 'MJE123', fuelType: 'Solar',
      stnkNo: 'STNK-1', stnkExpiresOn: '2027-05-01', kirNo: '', kirExpiresOn: '',
      insurancePolicyNo: 'POL-9', insuranceExpiresOn: '2027-02-01', taxDueOn: '2027-03-01',
      odometerKm: '120500', homeDepotId: 'loc-1', vendorName: 'PT Sewa', contractTo: '2027-01-01',
    })
    expect(Object.keys(f).sort()).toEqual(Object.keys(EMPTY_VEHICLE).sort())
  })

  it('round-trips to the snake_case API body', () => {
    const body = vehicleBody(toVehicleForm(apiVehicle))
    expect(body).toMatchObject({
      plate_no: 'B 9101 DMS', capacity_deck_area_m2: 14, capacity_dims: { length_m: 6.2, width_m: 2.3, height_m: 2.2 },
      brand: 'Hino', year: 2021, chassis_no: 'MJE123', engine_no: 'W04D99', fuel_type: 'Solar',
      stnk_no: 'STNK-1', stnk_expires_on: '2027-05-01', kir_no: null, kir_expires_on: null,
      insurance_policy_no: 'POL-9', insurance_expires_on: '2027-02-01', tax_due_on: '2027-03-01',
      odometer_km: 120500, odometer_read_on: '2026-12-01', required_license_class: 'B1',
      home_depot_id: 'loc-1', gps_device_id: 'GPS-7',
      vendor_name: 'PT Sewa', contract_no: 'K-01', contract_from: '2026-01-01', contract_to: '2027-01-01',
    })
  })

  it('sends emptied optional fields as null and uppercases codes', () => {
    const body = vehicleBody({ ...EMPTY_VEHICLE, plateNo: ' b 1 x ', type: 'Truk', capacityWeightKg: '100', chassisNo: ' abc ', requiredLicenseClass: 'b2 umum', brand: '   ' })
    expect(body).toMatchObject({ plate_no: 'B 1 X', chassis_no: 'ABC', required_license_class: 'B2 UMUM', brand: null, year: null, odometer_km: null, home_depot_id: null, capacity_deck_area_m2: null, capacity_dims: null })
  })

  it('clears contract data for an own vehicle', () => {
    const body = vehicleBody({ ...toVehicleForm(apiVehicle), ownership: 'own' })
    expect(body).toMatchObject({ vendor_name: null, contract_no: null, contract_from: null, contract_to: null })
  })

  it('checks the upload type and size', () => {
    expect(attachmentProblem({ name: 'stnk.PDF', size: 1000 })).toBeNull()
    expect(attachmentProblem({ name: 'foto.jpeg', size: 1000 })).toBeNull()
    expect(attachmentProblem({ name: 'x.docx', size: 1000 })).toBe('type')
    expect(attachmentProblem({ name: 'big.png', size: 11 * 1024 * 1024 })).toBe('size')
  })
})
