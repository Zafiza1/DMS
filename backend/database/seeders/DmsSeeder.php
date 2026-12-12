<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DmsSeeder extends Seeder
{
    public function run(): void
    {
        $departments = collect(['SALES', 'PURCHASING', 'WAREHOUSE', 'DISTRIBUTION', 'MANAGEMENT', 'CS'])->mapWithKeys(
            fn ($code) => [$code => Department::firstOrCreate(['code' => $code], ['name' => ucfirst(strtolower($code))])]
        );

        $this->call(RbacSeeder::class);
        $roles = Role::whereIn('code', Role::ACTIVE)->get()->keyBy('code')->toBase();

        foreach ([
            'DLV' => 'Sales Delivery', 'PUP' => 'Purchase Pickup', 'RET' => 'Return Pickup',
            'MOV' => 'Internal Movement', 'TRF' => 'Asset Transfer', 'SRV' => 'Service Request',
            'DOC' => 'Document Transport', 'SPC' => 'Special Request',
        ] as $code => $name) {
            RequestType::firstOrCreate(['code' => $code], ['name' => $name, 'requires_business_ref' => in_array($code, ['DLV', 'PUP'])]);
        }

        // Demo users with a shared known password: development/testing only, never in production.
        if (app()->environment('production')) {
            return;
        }

        $demo = [
            ['name' => 'Super Admin', 'email' => 'superadmin@dms.local', 'dept' => 'MANAGEMENT', 'roles' => [Role::SUPER_ADMIN]],
            ['name' => 'Distribution Manager', 'email' => 'manager@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::MANAGER]],
            ['name' => 'Supervisor', 'email' => 'supervisor@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::SUPERVISOR]],
            ['name' => 'Admin Distribusi', 'email' => 'distadmin@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::DIST_ADMIN]],
            ['name' => 'Driver', 'email' => 'driver@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::DRIVER]],
            ['name' => 'Helper', 'email' => 'helper@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::HELPER]],
        ];

        foreach ($demo as $u) {
            $user = User::firstOrCreate(['email' => $u['email']], [
                'name' => $u['name'],
                'password' => Hash::make('password'),
                'department_id' => $departments[$u['dept']]->id,
                'is_active' => true,
            ]);
            $user->roles()->sync($roles->only($u['roles'])->pluck('id'));
        }
    }
}
