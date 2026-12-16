/**
 * Human wording for the codes the API returns. Screens show these instead of raw enum values, so a
 * user reads "Ready to plan" rather than `validated`. One place keeps the wording consistent.
 */

const titleCase = (value) => String(value || '').replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase())

/** label, badge tone and a one-line explanation per request status. */
export const REQUEST_STATUS = {
  draft: { label: 'Draft', tone: 'slate', hint: 'Not submitted yet.' },
  submitted: { label: 'Awaiting approval', tone: 'blue', hint: 'Waiting for the department head to approve.' },
  in_review: { label: 'In review', tone: 'indigo', hint: 'Approved by the department; Distribution is reviewing it.' },
  validated: { label: 'Ready to plan', tone: 'emerald', hint: 'Validated by Distribution; waiting to be put on a plan.' },
  revision: { label: 'Needs revision', tone: 'amber', hint: 'Sent back to the requester to correct and resubmit.' },
  rejected: { label: 'Rejected', tone: 'red', hint: 'Will not be delivered. It can be resubmitted as it is.' },
  planned: { label: 'Planned', tone: 'violet', hint: 'On an approved plan, with vehicle and crew assigned.' },
  in_progress: { label: 'In progress', tone: 'cyan', hint: 'The delivery is under way.' },
  reconciliation: { label: 'Reconciliation', tone: 'orange', hint: 'Delivered; quantities and documents are being checked.' },
  closed: { label: 'Closed', tone: 'slate', hint: 'Finished.' },
  cancelled: { label: 'Cancelled', tone: 'slate', hint: 'Cancelled before delivery.' },
}

/** What happens next for a request in each status, as shown under its progress tracker. */
export const REQUEST_NEXT = {
  draft: 'the requester submits the request to the department head.',
  submitted: 'the department head approves, sends back or rejects the request.',
  in_review: 'Distribution checks the request and sets its operational priority.',
  validated: 'a planner puts the request on a distribution plan with a vehicle and crew.',
  revision: 'the requester corrects the request and resubmits it.',
  planned: 'the trip leaves as scheduled in the approved plan.',
  in_progress: 'the driver completes the delivery.',
  reconciliation: 'Distribution checks the delivered quantities and documents, then closes the request.',
  closed: 'nothing — the request is finished.',
  cancelled: 'nothing — the request was cancelled.',
  rejected: 'nothing — the request was rejected.',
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
  completed: { label: 'Completed', tone: 'emerald' },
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
