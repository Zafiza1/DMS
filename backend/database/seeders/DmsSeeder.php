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

        $this->seedPrimarySuperAdmin($departments['MANAGEMENT']->id, $roles[Role::SUPER_ADMIN]->id);

        // Accounts per role exist only for the automated test suite (APR-0018). Every other environment starts with
        // the primary Super Admin alone; further users are created in the app (role + permissions).
        if (! app()->environment('testing')) {
            $this->call(WarehouseSeeder::class);

            return;
        }

        $demo = [
            // An ordinary (non-primary) Super Admin: tests of the role defaults sign in with it.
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

    /**
     * The first Super Admin (APR-0018), username `superadmin`: holds every web permission and cannot be edited by
     * other admins. Idempotent: does nothing once a primary Super Admin exists. Production needs
     * DMS_SUPERADMIN_PASSWORD (without it the step is skipped with a warning, so a deploy never fails here) and forces a
     * password change at first login; elsewhere the password defaults to `password`.
     */
    private function seedPrimarySuperAdmin(string $departmentId, string $roleId): void
    {
        if (User::where('is_primary_super_admin', true)->exists()) {
            return;
        }

        $production = app()->environment('production');
        $password = (string) env('DMS_SUPERADMIN_PASSWORD', '');
        // Production without the secret (every deploy runs this seeder, deploy/gcp/migrate.sh): leave the first admin to
        // `dms:bootstrap-admins` (APR-0017), which marks its Super Admin as the primary one, and never fail the job.
        if ($password === '' && $production) {
            $this->command?->warn('No primary Super Admin seeded: set DMS_SUPERADMIN_PASSWORD or run dms:bootstrap-admins.');

            return;
        }

        $user = User::whereRaw('lower(username) = ?', ['superadmin'])->first() ?? new User;
        $user->fill([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => null,
            'password' => Hash::make($password !== '' ? $password : 'password'),
            'department_id' => $departmentId,
            'is_active' => true,
        ]);
        $user->forceFill(['is_primary_super_admin' => true, 'must_change_password' => $production]);
        $user->save();
        $user->roles()->syncWithoutDetaching([$roleId]);
    }
}
