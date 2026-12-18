<?php

namespace Database\Seeders;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Department;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Synthetic go-live demo/UAT data: depots, customer locations and requests in various states (T-015).
 * Non-production only; idempotent (keyed by code); no real names, contacts or secrets.
 */
class DemoSeeder extends Seeder
{
    /** Demo field logins (testing seed only) and the FleetSeeder crew record each one drives the field app as. */
    private const FIELD_LOGINS = ['driver@dms.local' => 'Driver Satu', 'helper@dms.local' => 'Helper Satu'];

    /** Link the demo driver/helper logins to a crew record so they can sign in to the field app; skips what is missing or taken. */
    private function linkFieldLogins(): void
    {
        foreach (self::FIELD_LOGINS as $email => $crewName) {
            $user = User::where('email', $email)->first();
            if (! $user || CrewMember::where('user_id', $user->id)->exists()) {
                continue;
            }
            CrewMember::where('name', $crewName)->whereNull('user_id')->update(['user_id' => $user->id]);
        }
    }

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $this->linkFieldLogins();

        $locations = [
            ['code' => 'DEP-JKT', 'name' => 'Depo Jakarta (DEMO)', 'type' => LocationType::Warehouse->value, 'city' => 'Jakarta', 'region' => 'DKI Jakarta', 'latitude' => -6.1200, 'longitude' => 106.9000],
            ['code' => 'DEP-BKS', 'name' => 'Depo Bekasi (DEMO)', 'type' => LocationType::Warehouse->value, 'city' => 'Bekasi', 'region' => 'Jawa Barat', 'latitude' => -6.2383, 'longitude' => 106.9756],
            ['code' => 'DEP-TGR', 'name' => 'Depo Tangerang (DEMO)', 'type' => LocationType::Warehouse->value, 'city' => 'Tangerang', 'region' => 'Banten', 'latitude' => -6.1783, 'longitude' => 106.6319],
            ['code' => 'CUS-DEMO-01', 'name' => 'Pelanggan Demo Satu', 'type' => 'customer', 'city' => 'Jakarta', 'region' => 'DKI Jakarta'],
            ['code' => 'CUS-DEMO-02', 'name' => 'Pelanggan Demo Dua', 'type' => 'customer', 'city' => 'Depok', 'region' => 'Jawa Barat'],
            ['code' => 'SUP-DEMO-01', 'name' => 'Pemasok Demo Satu', 'type' => 'supplier', 'city' => 'Cikarang', 'region' => 'Jawa Barat'],
            ['code' => 'SITE-DEMO-01', 'name' => 'Proyek Demo Satu', 'type' => 'project_site', 'city' => 'Bogor', 'region' => 'Jawa Barat'],
        ];
        foreach ($locations as $row) {
            Location::firstOrCreate(['code' => $row['code']], $row + ['address' => 'Alamat contoh (data demo)', 'is_active' => true, 'source' => 'master']);
        }

        $requester = User::where('email', 'distadmin@dms.local')->first() ?? User::where('is_primary_super_admin', true)->first();
        $sales = Department::firstOrCreate(['code' => 'SALES'], ['name' => 'Sales']);
        if (! $requester) {
            return;
        }

        $types = RequestType::pluck('id', 'code');
        // [code, type, status, priority, weight kg, volume m3, deck m2, cargo class, pickup, delivery]
        $requests = [
            ['DR-DEMO-001', 'DLV', 'draft', 'normal', 500, 2, 3, 'general', 'DEP-JKT', 'CUS-DEMO-01'],
            ['DR-DEMO-002', 'DLV', 'submitted', 'normal', 1200, 6, 6, 'general', 'DEP-JKT', 'CUS-DEMO-02'],
            ['DR-DEMO-003', 'PUP', 'in_review', 'high', 900, 4, 4, 'fragile', 'SUP-DEMO-01', 'DEP-BKS'],
            ['DR-DEMO-004', 'DLV', 'validated', 'normal', 2000, 10, 8, 'pressurized_gas', 'DEP-TGR', 'CUS-DEMO-01'],
            ['DR-DEMO-005', 'MOV', 'validated', 'urgent', 3000, 12, 10, 'general', 'DEP-JKT', 'DEP-BKS'],
            ['DR-DEMO-006', 'DLV', 'revision', 'normal', 700, 3, 3, 'general', 'DEP-BKS', 'SITE-DEMO-01'],
            ['DR-DEMO-007', 'DLV', 'rejected', 'low', 400, 2, 2, 'general', 'DEP-JKT', 'CUS-DEMO-02'],
            ['DR-DEMO-008', 'TRF', 'cancelled', 'normal', 600, 3, 3, 'general', 'DEP-TGR', 'DEP-JKT'],
        ];

        foreach ($requests as [$code, $type, $status, $priority, $kg, $m3, $m2, $class, $from, $to]) {
            if (DistributionRequest::where('code', $code)->exists() || ! isset($types[$type])) {
                continue;
            }
            $request = new DistributionRequest([
                'code' => $code,
                'request_type_id' => $types[$type],
                'department_id' => $sales->id,
                'requester_user_id' => $requester->id,
                'entered_by' => $requester->id,
                'requested_priority' => $priority,
                'priority' => $priority,
                'cargo_weight_kg' => $kg, 'cargo_volume_m3' => $m3, 'cargo_area_m2' => $m2,
                'needed_by' => now()->addDays(3),
            ]);
            // Status and timestamps are workflow-owned (not mass-assignable): seed them explicitly.
            $request->forceFill([
                'status' => $status,
                'submitted_at' => $status === 'draft' ? null : now()->subDay(),
                'validated_at' => $status === 'validated' ? now() : null,
            ])->save();

            $request->items()->create(['line_no' => 1, 'direction' => 'outbound', 'description' => 'Barang demo', 'qty' => 10, 'uom' => 'unit', 'weight_kg' => $kg, 'cargo_class' => $class]);
            foreach ([[1, 'pickup', $from], [2, 'delivery', $to]] as [$seq, $role, $locCode]) {
                $loc = Location::where('code', $locCode)->first();
                $request->locations()->create(['seq' => $seq, 'role' => $role, 'location_name' => $loc->name, 'location_id' => $loc->id]);
            }
        }
    }
}
