<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Department;
use App\Domain\MasterData\Models\Customer;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Customer and employee masters (role access is covered by the RBAC route matrix). */
class MasterDataApiTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->actingAs($this->supervisor);
    }

    public function test_customer_is_created_edited_and_deactivated(): void
    {
        $id = $this->postJson('/api/v1/customers', ['code' => 'cust-01', 'name' => 'PT Maju', 'contact_phone' => '0811999'])
            ->assertCreated()->assertJsonPath('data.code', 'CUST-01')->assertJsonPath('data.isActive', true)->json('data.id');

        $this->patchJson("/api/v1/customers/{$id}", ['name' => 'PT Maju Jaya', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.name', 'PT Maju Jaya')->assertJsonPath('data.isActive', false)->assertJsonPath('data.contactPhone', '0811999');
        $this->patchJson("/api/v1/customers/{$id}", ['code' => 'OTHER'])->assertUnprocessable();
        $this->assertSame($this->supervisor->id, Customer::find($id)->created_by);
    }

    public function test_customer_code_is_unique_regardless_of_case(): void
    {
        Customer::factory()->create(['code' => 'CUST-01']);

        $this->postJson('/api/v1/customers', ['code' => 'cust-01', 'name' => 'Lain'])->assertUnprocessable()->assertJsonValidationErrors('code', 'errors');
    }

    public function test_employee_belongs_to_a_department_and_can_be_found(): void
    {
        $department = Department::firstOrFail();
        $this->postJson('/api/v1/employees', ['employee_no' => 'K-100', 'name' => 'Siti Aminah', 'department_id' => $department->id, 'position' => 'Staf Gudang'])
            ->assertCreated()->assertJsonPath('data.department', $department->name);
        Employee::factory()->create(['name' => 'Budi', 'is_active' => false]);

        $this->assertSame(['K-100'], array_column($this->getJson('/api/v1/employees?q=AMINAH&active=1')->assertOk()->json('data'), 'employeeNo'));
        $this->assertSame([], $this->getJson('/api/v1/employees?q=%25')->json('data'), 'a wildcard is searched literally');
        $this->assertCount(1, $this->getJson("/api/v1/employees?department={$department->id}")->json('data'));
    }

    public function test_the_audit_trail_names_changed_personal_data_without_copying_it(): void
    {
        $employee = Employee::factory()->create(['phone' => '0811111']);
        $this->patchJson("/api/v1/employees/{$employee->id}", ['phone' => '0822222', 'position' => 'Kepala'])->assertOk();

        $log = AuditLog::where('action', 'employee.updated')->sole();
        $this->assertStringNotContainsString('0822222', json_encode($log->getAttributes()));
        $this->assertStringNotContainsString('0811111', json_encode($log->getAttributes()));
        $this->assertStringContainsString('phone', json_encode($log->getAttributes()));
        $this->assertStringContainsString('Kepala', json_encode($log->getAttributes()));
    }

    public function test_there_is_no_delete_route(): void
    {
        $this->deleteJson('/api/v1/customers/'.Customer::factory()->create()->id)->assertStatus(405);
    }
}
