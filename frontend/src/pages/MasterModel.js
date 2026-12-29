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
    get title() { return tr('Customer', 'Customers') },
    get one() { return tr('customer', 'customer') },
    get description() { return tr('Data customer yang dilayani distribusi.', 'Customers served by distribution.') },
    get search() { return tr('Kode, nama, kota, kontak', 'Code, name, city, contact') },
    get fields() {
      return [
        { key: 'code', prop: 'code', label: tr('Kode customer', 'Customer code'), max: 30, required: true, placeholder: 'CUST-001' },
        { key: 'name', prop: 'name', label: tr('Nama customer', 'Customer name'), max: 200, required: true },
        { key: 'contact_name', prop: 'contactName', label: tr('Nama kontak', 'Contact name'), max: 120 },
        { key: 'contact_phone', prop: 'contactPhone', label: tr('Telepon', 'Phone'), max: 30, type: 'tel' },
        { key: 'email', prop: 'email', label: 'Email', max: 190, type: 'email' },
        { key: 'erp_partner_code', prop: 'erpPartnerCode', label: tr('Kode partner ERP', 'ERP partner code'), max: 60 },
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
    columns: ['employeeNo', 'name', 'department', 'position', 'siteCode', 'phone'],
    get readOnlyLabels() { return { siteCode: tr('Site (ERP)', 'Site (ERP)') } },
    get title() { return tr('Karyawan', 'Employees') },
    get one() { return tr('karyawan', 'employee') },
    get description() { return tr('Data karyawan perusahaan. Sopir dan kru dengan SIM tetap dikelola di menu Sopir & kru.', 'Company employees. Drivers and crew with licences stay under Drivers & crew.') },
    get search() { return tr('NIK, nama, jabatan', 'Employee no., name, position') },
    get fields() {
      return [
        { key: 'employee_no', prop: 'employeeNo', label: tr('NIK karyawan', 'Employee number'), max: 30, required: true, placeholder: 'K-001' },
        { key: 'name', prop: 'name', label: tr('Nama karyawan', 'Employee name'), max: 120, required: true },
        { key: 'department_id', prop: 'departmentId', show: 'department', label: tr('Departemen', 'Department'), type: 'department' },
        { key: 'position', prop: 'position', label: tr('Jabatan', 'Position'), max: 80 },
        { key: 'phone', prop: 'phone', label: tr('Telepon', 'Phone'), max: 30, type: 'tel' },
        { key: 'email', prop: 'email', label: 'Email', max: 190, type: 'email' },
        { key: 'notes', prop: 'notes', label: tr('Catatan', 'Notes'), max: 2000, type: 'textarea' },
      ]
    },
  },
}

export const columnLabel = (master, prop) => master.fields.find((f) => (f.show || f.prop) === prop)?.label ?? master.readOnlyLabels?.[prop]

/** Response row to form values ('' for empty). */
export const toValues = (master, row = {}) => Object.fromEntries(master.fields.map((f) => [f.key, row[f.prop] ?? '']))

/** Form values to the request body; an edit leaves the identifier out because it cannot change. */
export function toBody(master, values, { editing }) {
  return Object.fromEntries(master.fields.slice(editing ? 1 : 0).map((f) => [f.key, String(values[f.key]).trim() || null]))
}
