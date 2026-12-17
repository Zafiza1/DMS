/**
 * Human wording for the codes the API returns. Screens show these instead of raw enum values, so a
 * user reads "Ready to plan" rather than `validated`. One place keeps the wording consistent.
 */

const titleCase = (value) => String(value || '').replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase())

/** label, badge tone and a one-line explanation per request status. */
export const REQUEST_STATUS = {
  draft: { label: 'Draf', tone: 'slate', hint: 'Belum diajukan ke Supervisor.' },
  submitted: { label: 'Diajukan', tone: 'blue', hint: 'Status lama sebelum CR-0001; kini langsung ditinjau Supervisor.' },
  in_review: { label: 'Ditinjau', tone: 'indigo', hint: 'Menunggu validasi Supervisor.' },
  validated: { label: 'Siap direncanakan', tone: 'emerald', hint: 'Sudah divalidasi; menunggu masuk rencana distribusi.' },
  revision: { label: 'Perlu revisi', tone: 'amber', hint: 'Dikembalikan ke Admin Distribusi untuk diperbaiki dan diajukan ulang.' },
  rejected: { label: 'Ditolak', tone: 'red', hint: 'Tidak akan dikirim.' },
  planned: { label: 'Direncanakan', tone: 'violet', hint: 'Masuk rencana yang disetujui, kendaraan dan kru sudah ditetapkan.' },
  in_progress: { label: 'Dalam pengiriman', tone: 'cyan', hint: 'Pengiriman sedang berjalan.' },
  reconciliation: { label: 'Rekonsiliasi', tone: 'orange', hint: 'Sudah terkirim; jumlah dan dokumen sedang diperiksa.' },
  closed: { label: 'Selesai', tone: 'slate', hint: 'Selesai.' },
  cancelled: { label: 'Dibatalkan', tone: 'slate', hint: 'Dibatalkan sebelum pengiriman.' },
}

/** What happens next for a request in each status, as shown under its progress tracker. */
export const REQUEST_NEXT = {
  draft: 'Admin Distribusi melengkapi request, lalu mengajukannya ke Supervisor.',
  in_review: 'Supervisor memeriksa request, menetapkan prioritas operasional, dan memvalidasinya.',
  validated: 'Supervisor memasukkan request ke rencana distribusi dengan kendaraan dan kru.',
  revision: 'Admin Distribusi memperbaiki request dan mengajukannya ulang.',
  planned: 'perjalanan berangkat sesuai rencana yang disetujui.',
  in_progress: 'sopir menyelesaikan pengiriman.',
  reconciliation: 'Distribusi memeriksa jumlah dan dokumen terkirim, lalu menutup request.',
  closed: 'tidak ada, request sudah selesai.',
  cancelled: 'tidak ada, request dibatalkan.',
  rejected: 'tidak ada, request ditolak.',
}

export const PLAN_STATUS = {
  draft: { label: 'Draft', tone: 'slate', hint: 'Being prepared by the planner.' },
  pending_approval: { label: 'Awaiting approval', tone: 'amber', hint: 'Submitted; a Distribution Manager must approve it.' },
  active: { label: 'Active', tone: 'emerald', hint: 'Approved — this is the plan the trips follow.' },
  superseded: { label: 'Superseded', tone: 'slate', hint: 'Replaced by a newer plan.' },
  cancelled: { label: 'Cancelled', tone: 'red', hint: 'Cancelled; its requests went back to the queue.' },
}

export const CHANGE_STATUS = {
  pending: { label: 'Waiting for decision', tone: 'amber' },
  approved: { label: 'Approved', tone: 'emerald' },
  rejected: { label: 'Rejected', tone: 'red' },
  cancelled: { label: 'Withdrawn', tone: 'slate' },
}

export const VEHICLE_STATUS = {
  available: { label: 'Available', tone: 'emerald' },
  assigned: { label: 'Assigned to trips', tone: 'blue' },
  maintenance: { label: 'Maintenance', tone: 'amber' },
  downtime: { label: 'Downtime', tone: 'red' },
  retired: { label: 'Retired', tone: 'slate' },
}

export const TRIP_STATUS = {
  planned: { label: 'Planned', tone: 'slate' },
  assigned: { label: 'Assigned', tone: 'blue' },
  in_progress: { label: 'On the road', tone: 'cyan' },
  ready: { label: 'Ready', tone: 'indigo' },
  in_transit: { label: 'In transit', tone: 'cyan' },
  partially_completed: { label: 'Partially completed', tone: 'amber' },
  completed: { label: 'Completed', tone: 'emerald' },
  returned: { label: 'Returned', tone: 'emerald' },
  closed: { label: 'Closed', tone: 'slate' },
  cancelled: { label: 'Cancelled', tone: 'red' },
}

export const PRIORITY = {
  urgent: { label: 'Urgent', tone: 'red' },
  high: { label: 'High', tone: 'orange' },
  normal: { label: 'Normal', tone: 'slate' },
  low: { label: 'Low', tone: 'gray' },
}

export const ROLE_LABELS = {
  requester: 'Requester',
  approver: 'Department approver',
  planner: 'Planner',
  manager: 'Distribution Manager',
  fleet_coordinator: 'Fleet coordinator',
  warehouse: 'Warehouse',
  driver: 'Driver',
  admin: 'Administrator',
  auditor: 'Auditor',
}

export const DIRECTIONS = [
  ['outbound', 'Outbound (send out)'],
  ['inbound', 'Inbound (bring in)'],
  ['transfer', 'Transfer between sites'],
  ['service', 'Service / on-site work'],
]

export const LOCATION_ROLES = [
  ['pickup', 'Pick up'],
  ['delivery', 'Deliver to'],
  ['service_point', 'Service point'],
  ['return', 'Return to'],
]

export const APPROVAL_ACTIONS = {
  submit: 'Submitted',
  approve: 'Approved by department',
  revision: 'Revision requested',
  reject: 'Rejected',
  validate: 'Validated by Distribution',
  emergency_approve: 'Emergency approved',
  cancel: 'Cancelled',
}

/** Constraint findings from the plan engine: a short title for each code. */
export const VIOLATIONS = {
  CAPACITY_EXCEEDED: 'Muatan melebihi kapasitas (berat, volume, atau luas)',
  VEHICLE_CAPACITY_MISSING: 'Kapasitas kendaraan belum lengkap',
  CARGO_DIMENSIONS_REQUIRED: 'Berat, volume, dan luas muatan belum diisi',
  CARGO_INCOMPATIBLE: 'Cargo cannot travel together',
  CARGO_NOT_ELIGIBLE: 'Vehicle not allowed for this cargo',
  CREW_DOUBLE_BOOKED: 'Crew already booked',
  CREW_TENTATIVELY_BOOKED: 'Crew in another draft plan',
  CREW_INACTIVE: 'Crew member inactive',
  VEHICLE_DOUBLE_BOOKED: 'Vehicle already booked',
  VEHICLE_TENTATIVELY_BOOKED: 'Vehicle in another draft plan',
  VEHICLE_BLOCKED: 'Vehicle blocked',
  VEHICLE_DOCUMENT_EXPIRED: 'Vehicle document expired',
  CREW_DOCUMENT_EXPIRED: 'Crew SIM expired or wrong class',
  CREW_ON_LEAVE: 'Crew member on leave',
  DOCUMENT_EXPIRING: 'Document expiring soon',
  DEADLINE_MISSED: 'Arrives after the deadline',
  TIME_WINDOW_MISSED: 'Outside the delivery time window',
  QTY_MISMATCH: 'Quantities do not add up',
  INVALID_SHIPMENT_LINE: 'Invalid shipment line',
  SHIPMENT_NOT_ON_TRIP: 'Shipment not on a trip',
  SHIPMENT_ON_MULTIPLE_TRIPS: 'Shipment on more than one trip',
  TRIP_NO_DRIVER: 'Trip has no driver',
  TRIP_MULTIPLE_DRIVERS: 'Trip has more than one driver',
  TRIP_NO_JOBS: 'Trip carries nothing',
  TRIP_NO_SCHEDULE: 'Trip has no departure time',
  TRIP_NO_VEHICLE: 'Trip has no vehicle',
}

export const requestStatus = (s) => REQUEST_STATUS[s] || { label: titleCase(s), tone: 'slate', hint: '' }
export const planStatus = (s) => PLAN_STATUS[s] || { label: titleCase(s), tone: 'slate', hint: '' }
export const changeStatus = (s) => CHANGE_STATUS[s] || { label: titleCase(s), tone: 'slate' }
export const vehicleStatus = (s) => VEHICLE_STATUS[s] || { label: titleCase(s), tone: 'slate' }
export const tripStatus = (s) => TRIP_STATUS[s] || { label: titleCase(s), tone: 'slate' }
export const priority = (p) => PRIORITY[p] || { label: titleCase(p), tone: 'slate' }
export const violationTitle = (code) => VIOLATIONS[code] || titleCase(String(code || '').toLowerCase())
export const roleLabel = (r) => ROLE_LABELS[r] || titleCase(r)
export const pick = (pairs, value) => (pairs.find(([v]) => v === value)?.[1]) || titleCase(value)
export { titleCase }
