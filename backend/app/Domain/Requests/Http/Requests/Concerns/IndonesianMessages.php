<?php

namespace App\Domain\Requests\Http\Requests\Concerns;

use App\Support\Language\Language;

/**
 * Indonesian texts for Laravel's own rule messages on the intake endpoints (T-058 follow-up, API-SPEC 4a UI text
 * effect 7). Scoped to these form requests: the application locale stays `en` until the product owner decides on a
 * global switch (open question), so other endpoints are untouched. Texts are type neutral because the same rule
 * name (`max`, `min`) serves strings and numbers.
 */
trait IndonesianMessages
{
    /** @return array<string, string> */
    public function messages(): array
    {
        if (Language::current() === 'en') {
            return [];
        }

        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi.',
            'required_with' => ':attribute wajib diisi.',
            'required_unless' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa daftar.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'uuid' => ':attribute tidak valid.',
            'date' => ':attribute bukan tanggal yang valid.',
            'date_format' => ':attribute harus berformat :format.',
            'in' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'max' => ':attribute melebihi batas maksimum :max.',
            'min' => ':attribute kurang dari batas minimum :min.',
            'gt' => ':attribute harus lebih besar dari :value.',
            'after' => ':attribute harus setelah :date.',
            'boolean' => ':attribute harus benar atau salah.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        if (Language::current() === 'en') {
            return [];
        }

        return [
            'request_type_id' => 'Jenis permintaan',
            'business_ref_type' => 'Jenis referensi dokumen',
            'business_ref_no' => 'Nomor referensi dokumen',
            'department_id' => 'Departemen',
            'requester_name' => 'Nama pemohon',
            'requester_contact' => 'Kontak pemohon',
            'channel' => 'Saluran permintaan',
            'channel_ref' => 'Referensi saluran',
            'priority' => 'Prioritas',
            'urgent_reason' => 'Alasan mendesak',
            'needed_by' => 'Dibutuhkan pada',
            'special_requirements' => 'Persyaratan khusus',
            'description' => 'Catatan',
            'expected_updated_at' => 'Waktu pembaruan terakhir',
            'cargo_weight_kg' => 'Berat muatan (kg)',
            'cargo_volume_m3' => 'Volume muatan (m3)',
            'cargo_area_m2' => 'Luas muatan (m2)',
            'items' => 'Barang muatan',
            'items.*.description' => 'Nama barang',
            'items.*.qty' => 'Jumlah barang',
            'items.*.item_code' => 'Kode barang',
            'items.*.uom' => 'Satuan barang',
            'items.*.weight_kg' => 'Berat barang (kg)',
            'items.*.cargo_class' => 'Kelas muatan',
            'items.*.direction' => 'Arah barang',
            'items.*.asset_tracking_mode' => 'Mode pelacakan aset',
            'locations' => 'Titik lokasi',
            'locations.*.location_id' => 'Lokasi',
            'locations.*.role' => 'Peran titik',
            'locations.*.contact_name' => 'Nama kontak titik',
            'locations.*.contact_phone' => 'Telepon kontak titik',
            'locations.*.time_window_start' => 'Jam mulai',
            'locations.*.time_window_end' => 'Jam selesai',
            'decision' => 'Keputusan',
            'note' => 'Catatan',
            'purpose' => 'Tujuan lampiran',
            'file' => 'Berkas',
        ];
    }
}
