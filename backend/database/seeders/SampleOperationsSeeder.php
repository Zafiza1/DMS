<?php

namespace Database\Seeders;

use App\Domain\Fleet\Crew\Services\CrewEmployeeLink;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Department;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\RequestType;
use App\Domain\Requests\Services\IntakeService;
use App\Models\User;

/**
 * Complete sample master data and requests, every form field filled (owner request 2026-12-24). All names, addresses,
 * phone, licence and document numbers are invented. Only `dms:reset-operational-data` calls it, on emptied tables.
 */
class SampleOperationsSeeder
{
    private const CUSTOMER_HOURS = ['08:00', '16:00'];

    public function __construct(private readonly IntakeService $intake) {}

    /** @param array<string, list<int|string>> $logins user ids to link to the new crew, per crew role */
    public function fill(User $actor, array $logins = []): void
    {
        $locations = $this->locations($actor);
        $this->vehicles($locations);
        $this->crew($logins);
        $this->requests($actor, $locations);
    }

    /** @return array<string, Location> by code */
    private function locations(User $actor): array
    {
        $sig = WarehouseSeeder::OWNER;
        // code, name, type, company, address, city, region, latitude, longitude, contact, phone, opens, closes, access
        $rows = [
            ['GDG-1', 'Gudang 1', LocationType::Warehouse->value, $sig, 'Jl. Contoh Industri I No. 1', 'Bekasi', 'Jawa Barat', -6.2920, 107.1470, 'Rahmat Hidayat', '0812-0000-1001', '07:00', '18:00', 'Dock 1-4, tinggi maksimum 4 m, lapor pos satpam'],
            ['GDG-2', 'Gudang 2', LocationType::Warehouse->value, $sig, 'Jl. Contoh Industri II No. 8', 'Karawang', 'Jawa Barat', -6.3630, 107.2950, 'Yuli Astuti', '0812-0000-1002', '07:00', '18:00', 'Dock 1-3, khusus tabung gas, wajib APD lengkap'],
            ['GDG-3', 'Gudang 3', LocationType::Warehouse->value, $sig, 'Jl. Contoh Pelabuhan No. 15', 'Jakarta Utara', 'DKI Jakarta', -6.1250, 106.8900, 'Bambang Setiawan', '0812-0000-1003', '06:00', '20:00', 'Dock 1-6, truk besar masuk dari gerbang timur'],
            ['GDG-4', 'Gudang 4', LocationType::Warehouse->value, $sig, 'Jl. Contoh Raya Serang KM 12', 'Tangerang', 'Banten', -6.2020, 106.5300, 'Dewi Lestari', '0812-0000-1004', '07:00', '17:00', 'Dock 1-2, tersedia forklift 3 ton'],
            ['CUS-001', 'RS Contoh Sehat', 'customer', 'PT Contoh Medika', 'Jl. Contoh Kesehatan No. 21', 'Jakarta Selatan', 'DKI Jakarta', -6.2615, 106.8106, 'Sari Wulandari', '0812-0000-2001', ...self::CUSTOMER_HOURS, 'Bongkar di pintu belakang, hubungi bagian gas medis'],
            ['CUS-002', 'Pabrik Contoh Logam', 'customer', 'PT Contoh Logam', 'Kawasan Contoh Blok C2', 'Bekasi', 'Jawa Barat', -6.3130, 107.1080, 'Hendra Gunawan', '0812-0000-2002', ...self::CUSTOMER_HOURS, 'Wajib helm dan sepatu keselamatan'],
            ['CUS-003', 'Bengkel Contoh Las', 'customer', 'CV Contoh Teknik', 'Jl. Contoh Bengkel No. 7', 'Depok', 'Jawa Barat', -6.4025, 106.7942, 'Agus Prasetyo', '0812-0000-2003', '08:00', '17:00', 'Jalan sempit, gunakan pikap atau truk kecil'],
            ['CUS-004', 'Laboratorium Contoh', 'customer', 'PT Contoh Analitika', 'Jl. Contoh Riset No. 3', 'Bogor', 'Jawa Barat', -6.5950, 106.8166, 'Maya Puspita', '0812-0000-2004', '09:00', '15:00', 'Barang mudah pecah, serah terima di ruang penerimaan'],
            ['SUP-001', 'Pemasok Contoh Tabung', 'supplier', 'PT Contoh Tabung', 'Jl. Contoh Pabrik No. 30', 'Cilegon', 'Banten', -6.0025, 106.0110, 'Eko Saputra', '0812-0000-3001', '08:00', '16:00', 'Ambil antrean di loket 2, bawa surat jalan'],
            ['SITE-001', 'Proyek Contoh Gedung', 'project_site', 'PT Contoh Bangun', 'Jl. Contoh Proyek No. 88', 'Tangerang Selatan', 'Banten', -6.3000, 106.6520, 'Rudi Hartono', '0812-0000-4001', '07:00', '17:00', 'Lapor pos proyek, masuk lewat gerbang material'],
        ];

        $locations = [];
        foreach ($rows as [$code, $name, $type, $company, $address, $city, $region, $lat, $lng, $contact, $phone, $opens, $closes, $access]) {
            $location = new Location([
                'code' => $code, 'name' => $name, 'type' => $type, 'company' => $company, 'address' => $address, 'city' => $city,
                'region' => $region, 'latitude' => $lat, 'longitude' => $lng, 'contact_name' => $contact, 'contact_phone' => $phone,
                'time_window_start' => $opens, 'time_window_end' => $closes, 'access_notes' => $access, 'is_active' => true,
                'erp_partner_code' => "ERP-{$code}",
            ]);
            $location->forceFill(['source' => 'master', 'created_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $locations[$code] = $location;
        }

        return $locations;
    }

    /** @param array<string, Location> $locations */
    private function vehicles(array $locations): void
    {
        $gas = ['general', 'pressurized_gas', 'liquid_gas'];
        // plate, type, ownership, kg, [length, width, height], equipment, cargo, brand, model, year, colour, fuel, km/l, odometer, licence, depot
        $rows = [
            ['B 9101 DMS', 'cylinder_truck', 'own', 8000, [5.7, 2.3, 2.2], ['cylinder_rack', 'strap', 'fire_extinguisher'], $gas, 'Hino', 'Ranger FG', 2022, 'Hijau', 'Solar', 4.5, 84210, 'B2', 'GDG-1'],
            ['B 9102 DMS', 'cylinder_truck', 'own', 4000, [4.3, 2.0, 2.0], ['cylinder_rack', 'strap', 'fire_extinguisher'], $gas, 'Isuzu', 'Elf NMR', 2023, 'Putih', 'Solar', 7.0, 51870, 'B1', 'GDG-2'],
            ['B 9103 DMS', 'box_truck', 'own', 4500, [4.4, 2.0, 2.1], ['tailgate', 'strap', 'fire_extinguisher'], ['general', 'fragile'], 'Mitsubishi', 'Canter FE 74', 2021, 'Kuning', 'Solar', 7.5, 96340, 'B1', 'GDG-3'],
            ['B 9104 DMS', 'pickup', 'own', 1000, [2.4, 1.6, 1.5], ['strap', 'fire_extinguisher'], ['general', 'fragile'], 'Suzuki', 'Carry', 2024, 'Hitam', 'Bensin', 11.0, 18450, 'A', 'GDG-4'],
            ['B 9105 DMS', 'wingbox', 'rental', 15000, [9.4, 2.4, 2.4], ['strap', 'pallet_jack', 'fire_extinguisher'], ['general', 'fragile', 'hazardous'], 'Hino', 'Ranger FL', 2022, 'Biru', 'Solar', 3.8, 120560, 'B2', 'GDG-3'],
            ['B 9106 DMS', 'flatbed', 'vendor', 10000, [7.2, 2.4, 2.0], ['strap', 'chain', 'fire_extinguisher'], ['general', 'pressurized_gas', 'hazardous'], 'Isuzu', 'Giga FVR', 2020, 'Merah', 'Solar', 4.0, 143900, 'B2', 'GDG-1'],
        ];

        foreach ($rows as $i => [$plate, $type, $ownership, $kg, [$length, $width, $height], $equipment, $cargo, $brand, $model, $year, $colour, $fuel, $kmPerLiter, $odometer, $licence, $depot]) {
            $n = sprintf('%03d', $i + 1);
            Vehicle::create([
                'plate_no' => $plate, 'type' => $type, 'ownership' => $ownership, 'status' => 'available',
                'capacity_weight_kg' => $kg, 'capacity_volume_m3' => round($length * $width * $height, 2), 'capacity_deck_area_m2' => round($length * $width, 2),
                'capacity_dims' => ['length_m' => $length, 'width_m' => $width, 'height_m' => $height],
                'equipment' => $equipment, 'eligible_cargo' => $cargo,
                'brand' => $brand, 'model' => $model, 'year' => $year, 'colour' => $colour,
                'chassis_no' => "CONTOH-RANGKA-{$n}", 'engine_no' => "CONTOH-MESIN-{$n}", 'stnk_no' => "CONTOH-STNK-{$n}",
                'kir_no' => "CONTOH-KIR-{$n}", 'insurance_policy_no' => "CONTOH-POLIS-{$n}",
                'stnk_expires_on' => now()->addMonths(20 + $i)->toDateString(), 'kir_expires_on' => now()->addMonths(5)->addDays($i)->toDateString(),
                'insurance_expires_on' => now()->addMonths(10 + $i)->toDateString(), 'tax_due_on' => now()->addMonths(8 + $i)->toDateString(),
                'fuel_type' => $fuel, 'km_per_liter' => $kmPerLiter, 'odometer_km' => $odometer, 'odometer_read_on' => now()->toDateString(),
                'required_license_class' => $licence, 'home_depot_id' => $locations[$depot]->id, 'gps_device_id' => "CONTOH-GPS-{$n}",
                // An own vehicle has no vendor contract.
                ...($ownership === 'own' ? [] : [
                    'vendor_name' => 'PT Contoh Armada', 'contract_no' => "CONTOH-KONTRAK-{$n}",
                    'contract_from' => now()->startOfMonth()->toDateString(), 'contract_to' => now()->addYear()->endOfMonth()->toDateString(),
                ]),
            ]);
        }
    }

    /** @param array<string, list<int|string>> $logins */
    private function crew(array $logins): void
    {
        $logins += ['driver' => [], 'helper' => []];
        $rows = [
            ['Andi Contoh', 'driver', 'B2 Umum'], ['Budi Contoh', 'driver', 'B2 Umum'], ['Candra Contoh', 'driver', 'B2'],
            ['Dedi Contoh', 'driver', 'B1 Umum'], ['Edi Contoh', 'driver', 'B1'], ['Fajar Contoh', 'driver', 'A'],
            ['Gilang Contoh', 'helper', 'A'], ['Hadi Contoh', 'helper', 'A'], ['Imam Contoh', 'helper', 'A'], ['Joko Contoh', 'helper', 'A'],
        ];
        foreach ($rows as $i => [$name, $role, $licence]) {
            app(CrewEmployeeLink::class)->ensure(CrewMember::create([
                // Field-app logins of the deleted crew move to the new crew of the same role.
                'user_id' => array_shift($logins[$role]),
                'name' => $name, 'role' => $role, 'is_active' => true,
                'phone' => sprintf('0812-0000-5%03d', $i + 1), 'license_no' => sprintf('0000-0000-%06d', $i + 1),
                'license_class' => $licence, 'license_expires_on' => now()->addMonths(18 + $i)->toDateString(),
                'id_number' => sprintf('%016d', $i + 1),
            ]));
        }
    }

    /** @param array<string, Location> $locations */
    private function requests(User $actor, array $locations): void
    {
        $types = RequestType::query()->pluck('id', 'code');
        $departments = Department::query()->pluck('id', 'code');

        // type, department, requester, channel, priority, days until needed, pickup, delivery, m3, m2, note, submit?, items [description, qty, uom, kg per line, class]
        $rows = [
            ['DLV', 'SALES', 'Rina Contoh', 'email', 'normal', 3, 'GDG-1', 'CUS-001', 4.5, 5, 'Kirim pagi sebelum jam 10.', true, [['Tabung oksigen medis 6 m3', 30, 'tabung', 1800, 'pressurized_gas']]],
            ['DLV', 'SALES', 'Rina Contoh', 'whatsapp', 'high', 2, 'GDG-2', 'CUS-002', 6, 7, 'Tukar dengan tabung kosong.', true, [['Tabung argon 7 m3', 25, 'tabung', 1625, 'pressurized_gas'], ['Regulator argon', 5, 'unit', 15, 'general']]],
            ['DLV', 'CS', 'Tono Contoh', 'phone', 'normal', 4, 'GDG-4', 'CUS-003', 1.2, 2, 'Gunakan kendaraan kecil.', true, [['Kawat las 2,6 mm', 20, 'dus', 400, 'general'], ['Topeng las', 10, 'unit', 12, 'general']]],
            ['DLV', 'SALES', 'Rina Contoh', 'memo', 'urgent', 1, 'GDG-3', 'CUS-004', 1.5, 2.5, 'Jangan ditumpuk.', true, [['Alat gelas laboratorium', 12, 'dus', 180, 'fragile']]],
            ['PUP', 'PURCHASING', 'Lina Contoh', 'email', 'normal', 5, 'SUP-001', 'GDG-1', 9, 10, 'Periksa segel tabung saat ambil.', true, [['Tabung baja kosong 40 L', 60, 'tabung', 3000, 'general']]],
            ['PUP', 'PURCHASING', 'Lina Contoh', 'other', 'low', 7, 'SUP-001', 'GDG-3', 3, 4, 'Ambil bersama nota pembelian.', true, [['Katup tabung', 200, 'pcs', 160, 'general']]],
            ['DLV', 'SALES', 'Rina Contoh', 'email', 'high', 3, 'GDG-3', 'SITE-001', 12, 9, 'Bongkar dengan crane proyek.', true, [['Pipa instalasi gas', 80, 'batang', 2400, 'general'], ['Panel manifold', 4, 'unit', 320, 'fragile']]],
            ['DLV', 'WAREHOUSE', 'Wawan Contoh', 'memo', 'normal', 6, 'GDG-1', 'CUS-002', 5, 6, 'Sertakan lembar data keselamatan.', true, [['Cairan pembersih kimia', 40, 'jeriken', 1000, 'hazardous']]],
            ['DLV', 'SALES', 'Rina Contoh', 'whatsapp', 'normal', 8, 'GDG-2', 'CUS-001', 3, 4, 'Menunggu konfirmasi jumlah.', false, [['Tabung nitrogen 6 m3', 15, 'tabung', 900, 'pressurized_gas']]],
            ['PUP', 'PURCHASING', 'Lina Contoh', 'phone', 'normal', 9, 'SUP-001', 'GDG-4', 2, 3, 'Jadwal ambil dikonfirmasi pemasok.', false, [['Selang gas tekanan tinggi', 50, 'roll', 250, 'general']]],
        ];

        foreach ($rows as $i => [$type, $department, $requester, $channel, $priority, $days, $from, $to, $m3, $m2, $note, $submit, $items]) {
            $n = sprintf('%03d', $i + 1);
            $request = $this->intake->create([
                'request_type_id' => $types[$type], 'department_id' => $departments[$department],
                'requester_name' => $requester, 'requester_contact' => "0812-0000-6{$n}",
                'business_ref_type' => $type === 'DLV' ? 'SO' : 'PO', 'business_ref_no' => ($type === 'DLV' ? 'SO' : 'PO')."-CONTOH-{$n}",
                'channel' => $channel, 'channel_ref' => "CONTOH-REF-{$n}",
                'priority' => $priority, 'urgent_reason' => $priority === 'urgent' ? 'Stok pelanggan habis dan dibutuhkan besok pagi.' : null,
                'needed_by' => now()->addDays($days)->toDateString(), 'description' => $note, 'special_requirements' => $note,
                'cargo_weight_kg' => array_sum(array_column($items, 3)), 'cargo_volume_m3' => $m3, 'cargo_area_m2' => $m2,
                'items' => array_map(fn (array $item) => [
                    'description' => $item[0], 'qty' => $item[1], 'uom' => $item[2], 'weight_kg' => $item[3], 'cargo_class' => $item[4], 'asset_tracking_mode' => 'qty',
                ], $items),
                'locations' => [$this->stop('pickup', $locations[$from]), $this->stop('delivery', $locations[$to])],
            ], $actor);
            if ($submit) {
                $this->intake->submit($request, $actor);
            }
        }
    }

    /** @return array<string, string> */
    private function stop(string $role, Location $location): array
    {
        return [
            'role' => $role, 'location_id' => $location->id, 'contact_name' => $location->contact_name, 'contact_phone' => $location->contact_phone,
            'time_window_start' => substr($location->time_window_start, 0, 5), 'time_window_end' => substr($location->time_window_end, 0, 5),
        ];
    }
}
