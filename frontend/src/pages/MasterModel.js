import { tr } from '../i18n'

/**
 * The two simple masters share one list and one form. A field: key (request body), prop (response), label, and
 * optionally type, max, required, wide, hint. The first field is the identifier, fixed after creation.
 */
export const MASTERS = {
  customers: {
    icon: 'package',
    view: 'customer:view',
    manage: 'customer:manage',
    columns: ['code', 'name', 'city', 'contactName', 'contactPhone'],
    get title() { return tr('Pelanggan', 'Customers') },
    get one() { return tr('pelanggan', 'customer') },
    get description() { return tr('Data pelanggan yang dilayani distribusi.', 'Customers served by distribution.') },
    get search() { return tr('Kode, nama, kota, kontak', 'Code, name, city, contact') },
    get fields() {
      return [
        { key: 'code', prop: 'code', label: tr('Kode pelanggan', 'Customer code'), max: 30, required: true, fixed: true, placeholder: 'CUST-001' },
        { key: 'name', prop: 'name', label: tr('Nama pelanggan', 'Customer name'), max: 200, required: true },
        { key: 'contact_name', prop: 'contactName', label: tr('Nama kontak', 'Contact name'), max: 120 },
        { key: 'contact_phone', prop: 'contactPhone', label: tr('Telepon', 'Phone'), max: 30, type: 'tel' },
        { key: 'email', prop: 'email', label: 'Email', max: 190, type: 'email' },
        { key: 'erp_partner_code', prop: 'erpPartnerCode', label: tr('Kode mitra ERP', 'ERP partner code'), max: 60 },
        { key: 'city', prop: 'city', label: tr('Kota', 'City'), max: 80 },
        { key: 'region', prop: 'region', label: tr('Wilayah', 'Region'), max: 80 },
        { key: 'address', prop: 'address', label: tr('Alamat', 'Address'), max: 1000, type: 'textarea' },
        { key: 'notes', prop: 'notes', label: tr('Catatan', 'Notes'), max: 2000, type: 'textarea' },
      ]
    },
  },
  employees: {
    icon: 'user',
    view: 'employee:view',
    manage: 'employee:manage',
    columns: ['name', 'crew', 'position', 'department', 'phone', 'siteName'],
    get readOnlyLabels() { return { crew: tr('Jenis', 'Type'), siteName: tr('Lokasi kerja', 'Work site') } },
    get types() {
      return [['', tr('Semua', 'All')], ['staff', tr('Karyawan', 'Staff')], ['driver', tr('Sopir', 'Drivers')], ['helper', tr('Kernet', 'Helpers')], ['crew', tr('Semua kru', 'All crew')]]
    },
    get title() { return tr('Karyawan', 'Employees') },
    get one() { return tr('karyawan', 'employee') },
    get description() { return tr('Semua orang di perusahaan, termasuk sopir dan kernet. Data diambil dari ERP.', 'Everyone in the company, drivers and helpers included. The data comes from the ERP.') },
    get search() { return tr('Nama atau jabatan', 'Name or position') },
    // The fields the ERP has for an employee, and no others.
    get fields() {
      return [
        { key: 'name', prop: 'name', label: tr('Nama', 'Name'), max: 120, required: true, erp: true },
        { key: 'position', prop: 'position', label: tr('Jabatan', 'Position'), max: 80 },
        { key: 'department_id', prop: 'departmentId', show: 'department', label: tr('Departemen', 'Department'), type: 'department' },
        { key: 'phone', prop: 'phone', label: tr('Nomor HP', 'Mobile number'), max: 30, type: 'tel' },
        { key: 'site_code', prop: 'siteCode', label: tr('Kode lokasi kerja', 'Work site code'), max: 60 },
      ]
    },
  },
}

export const columnLabel = (master, prop) => master.fields.find((f) => (f.show || f.prop) === prop)?.label ?? master.readOnlyLabels?.[prop]

/** Response row to form values ('' for empty). */
export const toValues = (master, row = {}) => Object.fromEntries(master.fields.map((f) => [f.key, row[f.prop] ?? '']))

/** A saved identifier never changes, and the ERP decides the name of its own employees. */
export const isLocked = (field, row) => Boolean(row) && Boolean(field.fixed || (field.erp && row.erpEmployeeId))

/** Form values to the request body, without the locked fields. */
export function toBody(master, values, row) {
  return Object.fromEntries(master.fields.filter((f) => !isLocked(f, row)).map((f) => [f.key, String(values[f.key]).trim() || null]))
}
