<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Drivers and helpers are employees: one list, told apart by type. */
class CrewEmployeeLinkTest extends TestCase
{
    use RefreshDatabase;

    private const DRIVER = ['role' => 'driver', 'license_no' => 'SIM-1', 'license_class' => 'B1'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->actingAs(User::where('email', 'supervisor@dms.local')->firstOrFail());
    }

    public function test_an_employee_becomes_a_driver_and_the_list_tells_them_apart(): void
    {
        $driver = Employee::factory()->create(['name' => 'Zul Sopir']);
        $staff = Employee::factory()->create(['name' => 'Zul Staf']);

        $this->postJson('/api/v1/crew', self::DRIVER + ['employee_id' => $driver->id])
            ->assertCreated()->assertJsonPath('data.name', 'Zul Sopir')->assertJsonPath('data.employeeId', $driver->id);
        $this->postJson('/api/v1/crew', self::DRIVER + ['employee_id' => $driver->id])->assertJsonValidationErrors('employee_id');

        $ids = fn (string $type) => $this->getJson("/api/v1/employees?q=Zul&type={$type}")->assertOk()->json('data.*.id');
        $this->assertSame([$driver->id], $ids('driver'));
        $this->assertSame([$driver->id], $ids('crew'));
        $this->assertSame([$staff->id], $ids('staff'));
        $this->assertSame([], $ids('helper'));
        $this->getJson("/api/v1/employees/{$driver->id}")->assertJsonPath('data.crew.role', 'driver')->assertJsonMissingPath('data.crew.phone');
    }

    public function test_new_crew_gets_an_employee_or_takes_the_one_of_its_name(): void
    {
        $known = Employee::factory()->create(['name' => 'Rudi  Hartono']);
        $this->postJson('/api/v1/crew', self::DRIVER + ['name' => 'rudi hartono'])->assertCreated()->assertJsonPath('data.employeeId', $known->id);

        $id = $this->postJson('/api/v1/crew', ['name' => 'Orang Baru', 'role' => 'helper'])->assertCreated()->json('data.employeeId');
        $this->assertSame('Helper', Employee::findOrFail($id)->position);
    }

    public function test_crew_follows_its_employee(): void
    {
        $employee = Employee::factory()->create();
        $crewId = $this->postJson('/api/v1/crew', self::DRIVER + ['employee_id' => $employee->id])->json('data.id');

        $this->patchJson("/api/v1/employees/{$employee->id}", ['name' => 'Nama Baru', 'is_active' => false])->assertOk();
        $crew = CrewMember::findOrFail($crewId);
        $this->assertSame('Nama Baru', $crew->name);
        $this->assertFalse($crew->is_active);
        $this->patchJson("/api/v1/crew/{$crewId}", ['is_active' => true])->assertJsonValidationErrors('is_active');
        $this->patchJson("/api/v1/crew/{$crewId}", ['name' => 'Dari Kru'])->assertOk();
        $this->assertSame('Dari Kru', $employee->fresh()->name);
    }

    public function test_the_erp_decides_name_and_status_of_its_employees(): void
    {
        $employee = Employee::factory()->create();
        $employee->forceFill(['erp_employee_id' => 7])->save();
        $crewId = $this->postJson('/api/v1/crew', self::DRIVER + ['employee_id' => $employee->id])->json('data.id');

        $this->patchJson("/api/v1/employees/{$employee->id}", ['name' => 'Lain'])->assertJsonValidationErrors('name');
        $this->patchJson("/api/v1/employees/{$employee->id}", ['is_active' => false])->assertJsonValidationErrors('is_active');
        $this->patchJson("/api/v1/crew/{$crewId}", ['name' => 'Lain'])->assertJsonValidationErrors('name');
        $this->patchJson("/api/v1/employees/{$employee->id}", ['site_code' => 'SBY', 'position' => 'Sopir'])
            ->assertOk()->assertJsonPath('data.siteCode', 'SBY')->assertJsonPath('data.erpEmployeeId', 7);
    }

    public function test_an_employee_needs_no_number_from_the_user(): void
    {
        $this->assertMatchesRegularExpression('/^KRY-\d{6}$/', $this->postJson('/api/v1/employees', ['name' => 'Siti'])->assertCreated()->json('data.employeeNo'));
    }

    /** Runs DDL, which dms_app may not do. */
    #[Group('pg-owner')]
    public function test_the_migration_links_existing_crew(): void
    {
        $migration = require database_path('migrations/2026_12_05_410000_041_link_crew_to_employees.php');
        $migration->down();
        $known = Employee::factory()->create(['name' => 'Ada Karyawan']);
        $linked = CrewMember::factory()->create(['name' => 'ada karyawan']);
        $twins = CrewMember::factory()->count(2)->create(['name' => 'Nama Kembar', 'role' => 'driver', 'is_active' => false]);
        $migration->up();

        $this->assertSame($known->id, $linked->fresh()->employee_id);
        $this->assertCount(2, $twins->map(fn (CrewMember $c) => $c->fresh()->employee_id)->filter()->unique());
        $this->assertFalse($twins->first()->fresh()->employee->is_active);
        $this->assertSame(0, CrewMember::whereNull('employee_id')->count());
    }
}
