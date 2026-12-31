import { tr } from './i18n'

/**
 * Human wording for the codes the API returns. Screens show these instead of raw enum values, so a
 * user reads "Siap direncanakan" / "Ready to plan" rather than `validated`. One place keeps the wording consistent.
 * Every wording is bilingual: `label` and `hint` are getters, so they follow the current language when read.
 */

export const titleCase = (value) => String(value || '').replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase())

/** Status entry: tone plus bilingual label and optional hint. */
const entry = (tone, [labelId, labelEn], [hintId, hintEn] = ['', '']) => ({
  tone,
  get label() { return tr(labelId, labelEn) },
  get hint() { return tr(hintId, hintEn) },
})

/** `{key: [id, en]}` as an object whose values follow the current language. */
const wording = (pairs) => Object.defineProperties({}, Object.fromEntries(Object.entries(pairs).map(([key, [id, en]]) => [
  key, { enumerable: true, get: () => tr(id, en) },
])))

/** `[value, [id, en]]` options as `[value, label]` pairs whose label follows the current language. */
const options = (rows) => rows.map(([value, [id, en]]) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) }))

/** label, badge tone and a one-line explanation per request status. */
export const REQUEST_STATUS = {
  draft: entry('slate', ['Draf', 'Draft'], ['Belum diajukan ke Supervisor.', 'Not yet submitted to the Supervisor.']),
  submitted: entry('blue', ['Diajukan', 'Submitted'], ['Status lama sebelum CR-0001; kini langsung ditinjau Supervisor.', 'Legacy status before CR-0001; the Supervisor now reviews directly.']),
  in_review: entry('indigo', ['Ditinjau', 'In review'], ['Menunggu validasi Supervisor.', 'Waiting for Supervisor validation.']),
  validated: entry('emerald', ['Siap direncanakan', 'Ready to plan'], ['Sudah divalidasi; menunggu masuk rencana distribusi.', 'Validated; waiting to be put on a distribution plan.']),
  revision: entry('amber', ['Perlu revisi', 'Needs revision'], ['Dikembalikan ke Admin Distribusi untuk diperbaiki dan diajukan ulang.', 'Returned to Distribution Admin to fix and resubmit.']),
  rejected: entry('red', ['Ditolak', 'Rejected'], ['Admin dapat merevisi lalu mengajukan lagi untuk persetujuan.', 'Admin can correct it and submit it for approval again.']),
  planned: entry('violet', ['Direncanakan', 'Planned'], ['Masuk rencana yang disetujui, kendaraan dan kru sudah ditetapkan.', 'On an approved plan with vehicle and crew assigned.']),
  in_progress: entry('cyan', ['Dalam pengiriman', 'In delivery'], ['Pengiriman sedang berjalan.', 'Delivery is under way.']),
  reconciliation: entry('orange', ['Rekonsiliasi', 'Reconciliation'], ['Sudah terkirim; jumlah dan dokumen sedang diperiksa.', 'Delivered; quantities and documents are being checked.']),
  closed: entry('slate', ['Selesai', 'Closed'], ['Selesai.', 'Finished.']),
  cancelled: entry('slate', ['Dibatalkan', 'Cancelled'], ['Dibatalkan sebelum pengiriman.', 'Cancelled before delivery.']),
}

/** What happens next for a request in each status, as shown under its progress tracker. */
export const REQUEST_NEXT = wording({
  draft: ['Admin Distribusi melengkapi permintaan, lalu mengajukannya ke Supervisor.', 'Distribution Admin completes the request, then submits it to the Supervisor.'],
  in_review: ['Supervisor memeriksa permintaan, menetapkan prioritas operasional, dan memvalidasinya.', 'The Supervisor checks the request, sets the operational priority and validates it.'],
  validated: ['Supervisor memasukkan permintaan ke rencana distribusi dengan kendaraan dan kru.', 'The Supervisor puts the request on a distribution plan with vehicle and crew.'],
  revision: ['Admin Distribusi memperbaiki permintaan dan mengajukannya ulang.', 'Distribution Admin fixes the request and resubmits it.'],
  planned: ['perjalanan berangkat sesuai rencana yang disetujui.', 'the trip departs as the approved plan says.'],
  in_progress: ['sopir menyelesaikan pengiriman.', 'the driver completes the delivery.'],
  reconciliation: ['Distribusi memeriksa jumlah dan dokumen terkirim, lalu menutup permintaan.', 'Distribution checks delivered quantities and documents, then closes the request.'],
  closed: ['tidak ada, permintaan sudah selesai.', 'nothing, the request is finished.'],
  cancelled: ['tidak ada, permintaan dibatalkan.', 'nothing, the request was cancelled.'],
  rejected: ['Admin Distribusi merevisi permintaan dan mengajukannya lagi.', 'Distribution Admin corrects the request and submits it again.'],
})

export const PLAN_STATUS = {
  draft: entry('slate', ['Draf', 'Draft'], ['Sedang disusun perencana.', 'Being prepared by the planner.']),
  pending_approval: entry('amber', ['Menunggu persetujuan', 'Awaiting approval'], ['Sudah diajukan; Manajer Distribusi harus menyetujuinya.', 'Submitted; a Distribution Manager must approve it.']),
  active: entry('emerald', ['Aktif', 'Active'], ['Disetujui — rencana ini yang diikuti perjalanan.', 'Approved — this is the plan the trips follow.']),
  superseded: entry('slate', ['Digantikan', 'Superseded'], ['Diganti rencana yang lebih baru.', 'Replaced by a newer plan.']),
  cancelled: entry('red', ['Dibatalkan', 'Cancelled'], ['Dibatalkan; permintaannya kembali ke antrean.', 'Cancelled; its requests went back to the queue.']),
}

export const CHANGE_STATUS = {
  pending: entry('amber', ['Menunggu keputusan', 'Waiting for decision']),
  approved: entry('emerald', ['Disetujui', 'Approved']),
  rejected: entry('red', ['Ditolak', 'Rejected']),
  cancelled: entry('slate', ['Ditarik', 'Withdrawn']),
}

export const VEHICLE_STATUS = {
  available: entry('emerald', ['Tersedia', 'Available']),
  assigned: entry('blue', ['Bertugas', 'Assigned to trips']),
  maintenance: entry('amber', ['Perawatan', 'Maintenance']),
  downtime: entry('red', ['Kerusakan', 'Downtime']),
  retired: entry('slate', ['Dipensiunkan', 'Retired']),
}

export const SHIPMENT_STATUS = wording({
  pending: ['Belum dimuat', 'Not loaded yet'], ready: ['Siap dimuat', 'Ready to load'], loaded: ['Sudah dimuat', 'Loaded'],
  in_transit: ['Di perjalanan', 'On the road'], delivered: ['Terkirim', 'Delivered'], picked_up: ['Sudah diambil', 'Picked up'],
  reconciled: ['Direkonsiliasi', 'Reconciled'], closed: ['Ditutup', 'Closed'], cancelled: ['Dibatalkan', 'Cancelled'],
})
export const shipmentStatus = (s) => SHIPMENT_STATUS[s] || titleCase(s)

export const TRIP_STATUS = {
  draft: entry('slate', ['Draf', 'Draft']),
  planned: entry('slate', ['Direncanakan', 'Planned']),
  assigned: entry('blue', ['Ditugaskan', 'Assigned']),
  in_progress: entry('cyan', ['Di perjalanan', 'On the road']),
  ready: entry('indigo', ['Siap berangkat', 'Ready']),
  in_transit: entry('cyan', ['Di perjalanan', 'In transit']),
  partially_completed: entry('amber', ['Selesai sebagian', 'Partially completed']),
  completed: entry('emerald', ['Selesai', 'Completed']),
  returned: entry('emerald', ['Kembali ke depot', 'Returned']),
  closed: entry('slate', ['Ditutup', 'Closed']),
  cancelled: entry('red', ['Dibatalkan', 'Cancelled']),
}

export const PRIORITY = {
  urgent: entry('red', ['Mendesak', 'Urgent']),
  high: entry('orange', ['Tinggi', 'High']),
  normal: entry('slate', ['Normal', 'Normal']),
  low: entry('gray', ['Rendah', 'Low']),
}

export const ROLE_LABELS = wording({
  super_admin: ['Super Admin', 'Super Admin'],
  manager: ['Manajer Distribusi', 'Distribution Manager'],
  supervisor: ['Supervisor', 'Supervisor'],
  dist_admin: ['Admin Distribusi', 'Distribution Admin'],
  driver: ['Sopir', 'Driver'],
  helper: ['Kernet', 'Helper'],
  requester: ['Pemohon', 'Requester'],
  approver: ['Penyetuju departemen', 'Department approver'],
  planner: ['Perencana', 'Planner'],
  fleet_coordinator: ['Koordinator armada', 'Fleet coordinator'],
  warehouse: ['Gudang', 'Warehouse'],
  admin: ['Administrator', 'Administrator'],
  auditor: ['Auditor', 'Auditor'],
})

export const LOCATION_ROLES = options([
  ['pickup', ['Ambil di', 'Pick up']],
  ['delivery', ['Kirim ke', 'Deliver to']],
  ['service_point', ['Titik servis', 'Service point']],
  ['return', ['Kembali ke', 'Return to']],
])

export const APPROVAL_ACTIONS = wording({
  submit: ['Diajukan', 'Submitted'],
  approve: ['Disetujui departemen', 'Approved by department'],
  revision: ['Diminta revisi', 'Revision requested'],
  reject: ['Ditolak', 'Rejected'],
  validate: ['Divalidasi Distribusi', 'Validated by Distribution'],
  emergency_approve: ['Darurat disetujui', 'Emergency approved'],
  cancel: ['Dibatalkan', 'Cancelled'],
})

/** Constraint findings from the plan engine: a short title for each code. */
export const VIOLATIONS = wording({
  CAPACITY_EXCEEDED: ['Muatan melebihi kapasitas (berat, volume, atau luas)', 'Load exceeds capacity (weight, volume or area)'],
  VEHICLE_CAPACITY_MISSING: ['Kapasitas kendaraan belum lengkap', 'Vehicle capacity incomplete'],
  CARGO_DIMENSIONS_REQUIRED: ['Berat, volume, dan luas muatan belum diisi', 'Cargo weight, volume and area missing'],
  CARGO_INCOMPATIBLE: ['Muatan tidak boleh diangkut bersama', 'Cargo cannot travel together'],
  LOADING_INCOMPLETE: ['Barang belum selesai dimuat', 'Goods are not fully loaded'],
  LOADING_CHECK_MISSING: ['Pemeriksaan muat belum disetujui', 'The loading check is not approved yet'],
  CHECKLIST_INCOMPLETE: ['Daftar periksa kendaraan belum selesai', 'The vehicle checklist is not complete'],
  CREW_NOT_CHECKED_IN: ['Belum semua kru lapor hadir', 'Not all crew have checked in'],
  VEHICLE_DOWNTIME: ['Kendaraan sedang tidak dapat dipakai', 'The vehicle is out of service'],
  CARGO_NOT_ELIGIBLE: ['Kendaraan tidak diizinkan untuk muatan ini', 'Vehicle not allowed for this cargo'],
  CREW_DOUBLE_BOOKED: ['Kru sudah dijadwalkan', 'Crew already booked'],
  CREW_TENTATIVELY_BOOKED: ['Kru ada di rencana draf lain', 'Crew in another draft plan'],
  CREW_INACTIVE: ['Anggota kru tidak aktif', 'Crew member inactive'],
  VEHICLE_DOUBLE_BOOKED: ['Kendaraan sudah dijadwalkan', 'Vehicle already booked'],
  VEHICLE_TENTATIVELY_BOOKED: ['Kendaraan ada di rencana draf lain', 'Vehicle in another draft plan'],
  VEHICLE_BLOCKED: ['Kendaraan diblokir', 'Vehicle blocked'],
  VEHICLE_DOCUMENT_EXPIRED: ['Dokumen kendaraan kedaluwarsa', 'Vehicle document expired'],
  CREW_DOCUMENT_EXPIRED: ['SIM kru kedaluwarsa atau golongan salah', 'Crew SIM expired or wrong class'],
  CREW_ON_LEAVE: ['Anggota kru sedang cuti', 'Crew member on leave'],
  DOCUMENT_EXPIRING: ['Dokumen segera kedaluwarsa', 'Document expiring soon'],
  DEADLINE_MISSED: ['Tiba setelah batas waktu', 'Arrives after the deadline'],
  TIME_WINDOW_MISSED: ['Di luar jendela waktu pengiriman', 'Outside the delivery time window'],
  QTY_MISMATCH: ['Jumlah tidak cocok', 'Quantities do not add up'],
  INVALID_SHIPMENT_LINE: ['Baris pengiriman tidak valid', 'Invalid shipment line'],
  SHIPMENT_NOT_ON_TRIP: ['Pengiriman belum masuk perjalanan', 'Shipment not on a trip'],
  SHIPMENT_ON_MULTIPLE_TRIPS: ['Pengiriman ada di lebih dari satu perjalanan', 'Shipment on more than one trip'],
  TRIP_NO_DRIVER: ['Perjalanan belum punya sopir', 'Trip has no driver'],
  TRIP_MULTIPLE_DRIVERS: ['Perjalanan punya lebih dari satu sopir', 'Trip has more than one driver'],
  TRIP_NO_JOBS: ['Perjalanan tidak membawa apa pun', 'Trip carries nothing'],
  TRIP_NO_SCHEDULE: ['Perjalanan belum punya jam berangkat', 'Trip has no departure time'],
  TRIP_NO_VEHICLE: ['Perjalanan belum punya kendaraan', 'Trip has no vehicle'],
})

/** Vehicle type codes as words; unknown codes are title-cased. */
export const VEHICLE_TYPES = wording({
  box_truck: ['Truk boks', 'Box truck'],
  cylinder_truck: ['Truk tabung', 'Cylinder truck'],
  pickup: ['Pikap', 'Pickup'],
  wingbox: ['Wingbox', 'Wingbox'],
  tanker: ['Tangki', 'Tanker'],
  flatbed: ['Bak terbuka', 'Flatbed'],
})

export const requestStatus = (s) => REQUEST_STATUS[s] || { label: titleCase(s), tone: 'slate', hint: '' }
export const planStatus = (s) => PLAN_STATUS[s] || { label: titleCase(s), tone: 'slate', hint: '' }
export const changeStatus = (s) => CHANGE_STATUS[s] || { label: titleCase(s), tone: 'slate' }
export const vehicleStatus = (s) => VEHICLE_STATUS[s] || { label: titleCase(s), tone: 'slate' }
export const tripStatus = (s) => TRIP_STATUS[s] || { label: titleCase(s), tone: 'slate' }
export const priority = (p) => PRIORITY[p] || { label: titleCase(p), tone: 'slate' }
export const violationTitle = (code) => VIOLATIONS[code] || titleCase(String(code || '').toLowerCase())
export const roleLabel = (r) => ROLE_LABELS[r] || titleCase(r)
export const vehicleType = (code) => (code ? VEHICLE_TYPES[code] || titleCase(code) : '—')
export const pick = (pairs, value) => (pairs.find(([v]) => v === value)?.[1]) || titleCase(value)

/** Request types as the seeder names them (English) with the Indonesian wording. */
const REQUEST_TYPES = {
  DLV: ['Pengiriman penjualan', 'Sales Delivery'],
  PUP: ['Pengambilan pembelian', 'Purchase Pickup'],
  RET: ['Pengambilan retur', 'Return Pickup'],
  MOV: ['Perpindahan internal', 'Internal Movement'],
  TRF: ['Pemindahan aset', 'Asset Transfer'],
  SRV: ['Permintaan servis', 'Service Request'],
  DOC: ['Pengantaran dokumen', 'Document Transport'],
  SPC: ['Permintaan khusus', 'Special Request'],
}

/** Name of a request type in the current language; a name someone changed in the settings is shown as they wrote it. */
export function typeName(type) {
  const known = REQUEST_TYPES[type?.code]
  if (known && (!type.name || type.name === known[1])) return tr(...known)
  return type?.name || type?.code || ''
}
