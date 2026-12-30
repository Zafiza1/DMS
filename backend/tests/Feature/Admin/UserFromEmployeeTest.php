<?php

namespace Tests\Feature\Admin;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/** A user is created from the employee list; a driver or helper login is connected to the crew record of that employee. */
class UserFromEmployeeTest extends AdminTestCase
{
    private function make(Employee $employee, string $role, string $username = 'edi1'): TestResponse
    {
        return $this->as($this->userWith(Role::SUPER_ADMIN))->postJson('/api/v1/admin/users', [
            'employee_id' => $employee->id, 'username' => $username, 'password' => 'truk-biru-7741', 'role' => $role,
        ]);
    }

    private function crewOf(Employee $employee, array $with = []): CrewMember
    {
        return CrewMember::factory()->create(['employee_id' => $employee->id, 'name' => $employee->name, 'role' => 'driver', 'is_active' => true, 'user_id' => null, ...$with]);
    }

    public function test_a_driver_login_is_connected_and_can_sign_in_to_the_field_app(): void
    {
        $employee = Employee::factory()->create(['name' => 'Edi Santoso']);
        $crew = $this->crewOf($employee);

        $this->make($employee, Role::DRIVER)->assertCreated()
            ->assertJsonPath('data.name', 'Edi Santoso')->assertJsonPath('data.linkedCrewMemberId', $crew->id);
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/field-login', ['username' => 'edi1', 'password' => 'truk-biru-7741', 'device_id' => (string) str()->uuid(), 'device_name' => 'HP Edi'], ['Authorization' => '', 'X-Client-Version' => '99.0.0'])
            ->assertOk();
    }

    public function test_a_helper_without_a_crew_record_gets_one_and_a_driver_waits_for_the_licence(): void
    {
        $helper = Employee::factory()->create();
        $this->make($helper, Role::HELPER)->assertCreated();
        $crew = CrewMember::where('employee_id', $helper->id)->sole();
        $this->assertSame(['helper', User::where('username', 'edi1')->value('id')], [$crew->role->value, $crew->user_id]);

        $driver = Employee::factory()->create();
        $this->make($driver, Role::DRIVER, 'edi2')->assertCreated()->assertJsonPath('data.linkedCrewMemberId', null);
        $this->assertDatabaseMissing('crew_members', ['employee_id' => $driver->id]);
    }

    public function test_a_login_that_cannot_be_connected_creates_no_user(): void
    {
        $taken = Employee::factory()->create();
        $this->crewOf($taken, ['user_id' => $this->userWith(Role::DRIVER)->id]);
        $this->make($taken, Role::DRIVER)->assertUnprocessable()->assertJsonValidationErrors('employee_id');

        $driver = Employee::factory()->create();
        $this->crewOf($driver);
        $this->make($driver, Role::HELPER)->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->make(Employee::factory()->create(['is_active' => false]), Role::SUPERVISOR)->assertUnprocessable()->assertJsonValidationErrors('employee_id');
        $this->assertDatabaseMissing('users', ['username' => 'edi1']);
    }

    public function test_an_office_login_only_takes_the_name(): void
    {
        $employee = Employee::factory()->create(['name' => 'Rina Kantor']);
        $this->make($employee, Role::SUPERVISOR)->assertCreated()->assertJsonPath('data.name', 'Rina Kantor');
        $this->assertDatabaseMissing('crew_members', ['employee_id' => $employee->id]);
    }
}
