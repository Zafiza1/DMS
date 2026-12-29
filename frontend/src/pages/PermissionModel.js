import { tr } from '../i18n'
/**
 * Permission labels and groups for the user screens (APR-0018). The server catalogue stays the authority: a code the
 * server sends but this list does not know is still shown (under "Lainnya", labelled with its code).
 */

export const PERMISSION_GROUPS = [
  { title: 'Permintaan', codes: {
    'request:view': 'Lihat permintaan, riwayat dan jadwal armada',
    'request:enter': 'Buat dan ubah permintaan (Admin Distribusi)',
    'request:needs-approval': 'Butuh persetujuan: permintaan yang diajukan harus disetujui dulu (Super Admin tidak perlu)',
    'request:validate': 'Terima atau tolak permintaan (persetujuan); atur prioritas',
    'request:cancel': 'Batalkan permintaan di status apa pun yang belum selesai',
    'request:warnings': 'Lihat peringatan ERP dan kesiapan',
    'request:warnings-dismiss': 'Tutup peringatan',
    'request:control-view': 'Tampilan kontrol pencatatan manual',
  } },
  { title: 'Perencanaan (perencana)', codes: {
    'plan:view': 'Lihat rencana distribusi, versi dan perubahan',
    'plan:build': 'Susun, ubah dan ajukan rencana; ajukan perubahan rencana',
    'plan:approve': 'Setujui atau tolak rencana; batalkan rencana aktif',
    'plan_change:approve': 'Putuskan permintaan perubahan rencana',
    'plan_change:cancel': 'Tarik permintaan perubahan rencana milik sendiri',
    'plan:loading-check': 'Catat pemeriksaan muat',
    'trip_costs:manage': 'Ubah uang jalan per wilayah dan harga BBM',
    'cargo_rules:view': 'Lihat aturan kargo',
    'cargo_rules:manage': 'Ubah aturan kargo',
  } },
  { title: 'Perjalanan', codes: {
    'trip:view': 'Lihat papan dan detail perjalanan',
    'trip:loading': 'Isi stok dan jumlah dimuat per perjalanan, beli kekurangan ke pemasok',
    'trip:assign': 'Atur kendaraan, kru, jadwal dan urutan titik',
    'trip:dispatch-check': 'Periksa muatan dan dokumen, tandai perjalanan siap',
    'trip:cancel': 'Batalkan perjalanan yang belum mulai',
    'trip:events': 'Tinjau kejadian lapangan',
    'trip:evidence-view': 'Lihat foto bukti dan tanda tangan',
    'field:assist': 'Bantu catat data dari HP bersama',
  } },
  { title: 'Armada & kesiapan', codes: {
    'fleet:view': 'Lihat kendaraan dan kru',
    'fleet:manage': 'Tambah dan ubah kendaraan, kru, dokumen, cuti',
    'fleet:downtime-create': 'Catat kendaraan rusak secara manual',
    'fleet:clear-downtime': 'Hapus status rusak kendaraan',
    'fleet:pii-view': 'Lihat data pribadi kru (telepon, KTP, SIM)',
    'readiness:view': 'Lihat status kesiapan perjalanan',
    'readiness:needs-approval': 'Butuh persetujuan: pemeriksaan muat harus disetujui dulu sebelum berangkat (Super Admin tidak perlu)',
    'readiness:record-on-behalf': 'Lapor hadir atas nama kru tanpa perangkat',
    'readiness:checklist-edit': 'Ubah isi daftar periksa',
    'readiness:checklist-confirm': 'Konfirmasi perubahan butir kritis daftar periksa',
    'location:view': 'Lihat lokasi',
    'location:manage': 'Tambah, ubah dan nonaktifkan lokasi',
    'customer:view': 'Lihat data pelanggan',
    'customer:manage': 'Tambah, ubah dan nonaktifkan pelanggan',
    'employee:view': 'Lihat data karyawan',
    'employee:manage': 'Tambah, ubah dan nonaktifkan karyawan',
  } },
  { title: 'ERP & laporan', codes: {
    'erp:sync': 'Jalankan sinkronisasi ERP',
    'erp:log-view': 'Lihat catatan sinkronisasi dan karantina',
    'erp:quarantine-retry': 'Ulangi dokumen karantina',
    'erp:connection': 'Atur koneksi ERP',
    'integration:outbox': 'Lihat dan kirim ulang antrean kiriman data',
    'recon:manage': 'Rekonsiliasi dan POD',
    'kpi:view': 'Lihat KPI dan laporan',
    'kpi:definitions': 'Lihat definisi KPI',
    'audit:view': 'Lihat audit log',
  } },
  { title: 'Administrasi', codes: {
    'admin:users-view': 'Lihat pengguna, peran dan izin',
    'admin:users': 'Tambah, ubah dan nonaktifkan pengguna',
    'admin:roles': 'Ubah peran dan izin pengguna',
    'admin:role-confirm': 'Konfirmasi perubahan peran atau kredensial',
    'admin:field-devices': 'Cabut perangkat lapangan',
    'admin:settings': 'Ubah jenis permintaan dan pengaturan lain',
    'settings:request-types-read': 'Baca daftar jenis permintaan',
  } },
  { title: 'Aplikasi lapangan', codes: {
    'trip:field-read': 'Lihat perjalanan sendiri',
    'field:checkin': 'Lapor hadir perjalanan',
    'field:checklist': 'Isi daftar periksa sebelum berangkat',
    'field:trip-start-finish': 'Mulai dan selesaikan perjalanan',
    'field:stop-events': 'Catat tiba, selesai, berangkat dan bukti di titik',
  } },
]

const LABELS = Object.assign({}, ...PERMISSION_GROUPS.map((g) => g.codes))

/** English wording per permission code; Indonesian stays in PERMISSION_GROUPS. */
const EN_LABELS = {
  'request:view': 'View requests, history and the fleet schedule',
  'request:enter': 'Enter and edit requests (Distribution Admin)',
  'request:needs-approval': 'Needs approval: submitted requests must be accepted first (never for Super Admin)',
  'request:validate': 'Accept or reject requests (approval); set priority',
  'request:cancel': 'Cancel requests in any unfinished status',
  'request:warnings': 'View ERP and readiness warnings',
  'request:warnings-dismiss': 'Acknowledge warnings',
  'request:control-view': 'Manual-entry control view',
  'plan:view': 'View distribution plans, versions and changes',
  'plan:build': 'Build, edit and submit plans; request plan changes',
  'plan:approve': 'Approve or reject plans; cancel active plans',
  'plan_change:approve': 'Decide plan change requests',
  'plan_change:cancel': 'Withdraw your own plan change requests',
  'plan:loading-check': 'Record the loading check',
  'trip_costs:manage': 'Edit crew allowance per region and fuel prices',
  'cargo_rules:view': 'View cargo rules',
  'cargo_rules:manage': 'Edit cargo rules',
  'trip:view': 'View the trip board and trip details',
  'trip:loading': 'Enter trip stock and loaded quantities, buy shortages from a supplier',
  'trip:assign': 'Set vehicle, crew, schedule and stop order',
  'trip:dispatch-check': 'Check cargo and documents, set trips Ready',
  'trip:cancel': 'Cancel trips that have not started',
  'trip:events': 'Review field events',
  'trip:evidence-view': 'View proof photos and signatures',
  'field:assist': 'Assist entry from a shared phone',
  'fleet:view': 'View vehicles and crew',
  'fleet:manage': 'Add and edit vehicles, crew, documents, leave',
  'fleet:downtime-create': 'Create manual downtime blocks',
  'fleet:clear-downtime': 'Clear downtime blocks',
  'fleet:pii-view': 'View crew personal data (phone, KTP, licence)',
  'readiness:view': 'View trip readiness',
  'readiness:needs-approval': 'Needs approval: the loading check must be approved before the trip starts (never for Super Admin)',
  'readiness:record-on-behalf': 'Check in on behalf of crew without a device',
  'readiness:checklist-edit': 'Edit the checklist template',
  'readiness:checklist-confirm': 'Confirm changes to critical checklist items',
  'location:view': 'View locations',
  'location:manage': 'Add, edit and deactivate locations',
  'customer:view': 'View the customer master',
  'customer:manage': 'Add, edit and deactivate customers',
  'employee:view': 'View the employee master',
  'employee:manage': 'Add, edit and deactivate employees',
  'erp:sync': 'Run the ERP sync',
  'erp:log-view': 'View sync and quarantine logs',
  'erp:quarantine-retry': 'Retry quarantined documents',
  'erp:connection': 'Set up the ERP connection',
  'integration:outbox': 'View and resend the outbox',
  'recon:manage': 'Reconciliation and POD',
  'kpi:view': 'View KPIs and reports',
  'kpi:definitions': 'View KPI definitions',
  'audit:view': 'View the audit log',
  'admin:users-view': 'View users, roles and permissions',
  'admin:users': 'Add, edit and deactivate users',
  'admin:roles': 'Change user roles and permissions',
  'admin:role-confirm': 'Confirm role or credential changes',
  'admin:field-devices': 'Revoke field devices',
  'admin:settings': 'Edit request types and other settings',
  'settings:request-types-read': 'Read the request type list',
  'trip:field-read': 'View own trips',
  'field:checkin': 'Check in to trips',
  'field:checklist': 'Fill the pre-departure checklist',
  'field:trip-start-finish': 'Start and finish trips',
  'field:stop-events': 'Record arrive, complete, depart and proof at stops',
}
const EN_TITLES = {
  'Request': 'Requests',
  'Perencanaan (planner)': 'Planning (planner)',
  'Perjalanan': 'Trips',
  'Armada & kesiapan': 'Fleet & readiness',
  'ERP & laporan': 'ERP & reports',
  'Administrasi': 'Administration',
  'Aplikasi lapangan': 'Field app',
  'Lainnya': 'Other',
}
const groupTitle = (title) => tr(title, EN_TITLES[title] || title)

export const permissionLabel = (code) => (LABELS[code] ? tr(LABELS[code], EN_LABELS[code] || LABELS[code]) : code)

/**
 * Groups for a picker limited to `assignable` codes (the role's channel). Unknown assignable codes go to "Lainnya".
 * @returns {{ title: string, codes: string[] }[]}
 */
export function groupsFor(assignable = []) {
  const allowed = new Set(assignable)
  const known = new Set(Object.keys(LABELS))
  const groups = PERMISSION_GROUPS
    .map((g) => ({ title: groupTitle(g.title), codes: Object.keys(g.codes).filter((c) => allowed.has(c)) }))
    .filter((g) => g.codes.length > 0)
  const other = assignable.filter((c) => !known.has(c))
  return other.length ? [...groups, { title: groupTitle('Lainnya'), codes: other }] : groups
}

/** Codes the server lets a role of this channel hold: field codes for Supir/Kernet, every other code for web roles. */
export function assignableFor(channel, allCodes) {
  const field = new Set(Object.keys(PERMISSION_GROUPS.find((g) => g.title === 'Aplikasi lapangan').codes))
  return allCodes.filter((c) => (channel === 'field' ? field.has(c) : !field.has(c)))
}
