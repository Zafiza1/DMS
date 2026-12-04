<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Permission;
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

        $roles = collect([
            Role::REQUESTER => 'Requester',
            Role::APPROVER => 'Dept Head (Approver)',
            Role::PLANNER => 'Dispatch Planner',
            Role::FLEET_COORDINATOR => 'Fleet Coordinator',
            Role::WAREHOUSE => 'Warehouse',
            Role::DRIVER => 'Driver',
            Role::ADMIN => 'Admin',
            Role::MANAGER => 'Distribution Manager',
            Role::AUDITOR => 'Auditor',
        ])->mapWithKeys(fn ($name, $code) => [$code => Role::firstOrCreate(['code' => $code], ['name' => $name])]);

        $permissions = [
            'request:create', 'request:view-own', 'request:view-dept', 'request:decide',
            'plan:manage', 'plan:approve', 'fleet:manage', 'warehouse:operate',
            'trip:driver', 'recon:manage', 'kpi:view', 'admin:users', 'admin:settings',
            'audit:view',
        ];

        foreach ($permissions as $code) {
            Permission::firstOrCreate(['code' => $code], ['description' => $code]);
        }

        // Map roles to permissions (kept simple; refine per SECURITY-PLAN matrix).
        $map = [
            Role::REQUESTER => ['request:create', 'request:view-own'],
            Role::APPROVER => ['request:create', 'request:view-dept', 'request:decide'],
            Role::PLANNER => ['request:view-dept', 'plan:manage'],
            Role::FLEET_COORDINATOR => ['fleet:manage', 'request:view-dept'],
            Role::WAREHOUSE => ['warehouse:operate', 'request:view-dept'],
            Role::DRIVER => ['trip:driver'],
            Role::ADMIN => $permissions,
            Role::MANAGER => ['plan:approve', 'plan:manage', 'request:view-dept', 'kpi:view', 'recon:manage'],
            Role::AUDITOR => ['audit:view', 'kpi:view'],
        ];

        foreach ($map as $roleCode => $perms) {
            $roles[$roleCode]->permissions()->sync(
                Permission::whereIn('code', $perms)->pluck('id')
            );
        }

        foreach ([
            'DLV' => 'Sales Delivery', 'PUP' => 'Purchase Pickup', 'RET' => 'Return Pickup',
            'MOV' => 'Internal Movement', 'TRF' => 'Asset Transfer', 'SRV' => 'Service Request',
            'DOC' => 'Document Transport', 'SPC' => 'Special Request',
        ] as $code => $name) {
            RequestType::firstOrCreate(['code' => $code], ['name' => $name, 'requires_business_ref' => in_array($code, ['DLV', 'PUP'])]);
        }

        // Demo users (dev only — synthetic credentials documented in README).
        $demo = [
            ['name' => 'Sales User', 'email' => 'sales@dms.local', 'dept' => 'SALES', 'roles' => [Role::REQUESTER]],
            ['name' => 'Sales Head', 'email' => 'sales.head@dms.local', 'dept' => 'SALES', 'roles' => [Role::APPROVER]],
            ['name' => 'Planner', 'email' => 'planner@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::PLANNER]],
            ['name' => 'Distribution Manager', 'email' => 'manager@dms.local', 'dept' => 'DISTRIBUTION', 'roles' => [Role::MANAGER]],
            ['name' => 'Admin', 'email' => 'admin@dms.local', 'dept' => 'MANAGEMENT', 'roles' => [Role::ADMIN]],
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
