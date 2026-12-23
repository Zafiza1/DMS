import { numberOrNull, splitList } from './FleetModel'

/**
 * Vehicle create/edit form state and its API body (FR-020, CR-0001 detail, CR-0002 deck area).
 * Every optional field is sent on save: an emptied field becomes null, so an edit can clear it.
 */
export const EMPTY_VEHICLE = {
  plateNo: '', type: '', ownership: 'own', capacityWeightKg: '', capacityVolumeM3: '', capacityDeckAreaM2: '',
  length: '', width: '', height: '', equipment: '', eligibleCargo: ['general'],
  brand: '', model: '', year: '', colour: '', chassisNo: '', engineNo: '', fuelType: '', kmPerLiter: '',
  stnkNo: '', stnkExpiresOn: '', kirNo: '', kirExpiresOn: '', insurancePolicyNo: '', insuranceExpiresOn: '', taxDueOn: '',
  odometerKm: '', odometerReadOn: '', requiredLicenseClass: '', homeDepotId: '', gpsDeviceId: '',
  vendorName: '', contractNo: '', contractFrom: '', contractTo: '',
}

/** Document rows: form keys for the number and the expiry date, per API document type. */
export const DOCUMENT_FIELDS = [
  { type: 'stnk', no: 'stnkNo', expires: 'stnkExpiresOn' },
  { type: 'kir', no: 'kirNo', expires: 'kirExpiresOn' },
  { type: 'insurance', no: 'insurancePolicyNo', expires: 'insuranceExpiresOn' },
]

/** Upload limits of POST /vehicles/{id}/documents (VehicleDocumentController). */
export const ATTACHMENT_MAX_BYTES = 10 * 1024 * 1024
export const ATTACHMENT_ACCEPT = '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png'

/** Client-side check before upload; the server repeats it. Returns an error text or null. */
export function attachmentProblem(file) {
  if (!file) return null
  if (!/\.(pdf|jpe?g|png)$/i.test(file.name)) return 'type'
  if (file.size > ATTACHMENT_MAX_BYTES) return 'size'
  return null
}

/** API decimals arrive as strings such as "18.500"; show them as plain numbers (18.5). */
const num = (value) => (value == null || value === '' ? '' : String(Number(value)))
const text = (value) => (value == null ? '' : String(value))

export function toVehicleForm(v) {
  const doc = (type) => (v.documents || []).find((d) => d.type === type) || {}
  return {
    plateNo: text(v.plateNo), type: text(v.type), ownership: v.ownership || 'own',
    capacityWeightKg: num(v.capacityWeightKg), capacityVolumeM3: num(v.capacityVolumeM3), capacityDeckAreaM2: num(v.capacityDeckAreaM2),
    length: num(v.capacityDims?.length_m), width: num(v.capacityDims?.width_m), height: num(v.capacityDims?.height_m),
    equipment: (v.equipment || []).join(', '), eligibleCargo: v.eligibleCargo || [],
    brand: text(v.brand), model: text(v.model), year: text(v.year), colour: text(v.colour),
    chassisNo: text(v.chassisNo), engineNo: text(v.engineNo), fuelType: text(v.fuelType), kmPerLiter: num(v.kmPerLiter),
    stnkNo: text(doc('stnk').no), stnkExpiresOn: text(doc('stnk').expiresOn),
    kirNo: text(doc('kir').no), kirExpiresOn: text(doc('kir').expiresOn),
    insurancePolicyNo: text(doc('insurance').no), insuranceExpiresOn: text(doc('insurance').expiresOn),
    taxDueOn: text(v.taxDueOn),
    odometerKm: text(v.odometerKm), odometerReadOn: text(v.odometerReadOn),
    requiredLicenseClass: text(v.requiredLicenseClass), homeDepotId: text(v.homeDepotId), gpsDeviceId: text(v.gpsDeviceId),
    vendorName: text(v.vendorName), contractNo: text(v.contractNo), contractFrom: text(v.contractFrom), contractTo: text(v.contractTo),
  }
}

const str = (value) => (value == null || String(value).trim() === '' ? null : String(value).trim())
const int = (value) => (value === '' || value == null ? null : Number.parseInt(value, 10))

/** Form state → API body (snake_case). Only filled dimensions are sent; none → null. */
export function vehicleBody(f) {
  const dims = {}
  for (const [key, value] of [['length_m', f.length], ['width_m', f.width], ['height_m', f.height]]) {
    if (value !== '' && value != null) dims[key] = numberOrNull(value)
  }
  const own = f.ownership === 'own'
  return {
    plate_no: f.plateNo.trim().toUpperCase(),
    type: f.type.trim(),
    ownership: f.ownership,
    capacity_weight_kg: numberOrNull(f.capacityWeightKg),
    capacity_volume_m3: numberOrNull(f.capacityVolumeM3),
    capacity_deck_area_m2: numberOrNull(f.capacityDeckAreaM2),
    capacity_dims: Object.keys(dims).length ? dims : null,
    equipment: splitList(f.equipment),
    eligible_cargo: f.eligibleCargo,
    brand: str(f.brand), model: str(f.model), year: int(f.year), colour: str(f.colour),
    km_per_liter: numberOrNull(f.kmPerLiter),
    chassis_no: str(f.chassisNo)?.toUpperCase() ?? null, engine_no: str(f.engineNo)?.toUpperCase() ?? null, fuel_type: str(f.fuelType),
    stnk_no: str(f.stnkNo), stnk_expires_on: str(f.stnkExpiresOn),
    kir_no: str(f.kirNo), kir_expires_on: str(f.kirExpiresOn),
    insurance_policy_no: str(f.insurancePolicyNo), insurance_expires_on: str(f.insuranceExpiresOn),
    tax_due_on: str(f.taxDueOn),
    odometer_km: int(f.odometerKm), odometer_read_on: str(f.odometerReadOn),
    required_license_class: str(f.requiredLicenseClass)?.toUpperCase() ?? null,
    home_depot_id: str(f.homeDepotId), gps_device_id: str(f.gpsDeviceId),
    // Contract data belongs to rented or vendor vehicles; switching to "own" clears it.
    vendor_name: own ? null : str(f.vendorName), contract_no: own ? null : str(f.contractNo),
    contract_from: own ? null : str(f.contractFrom), contract_to: own ? null : str(f.contractTo),
  }
}
