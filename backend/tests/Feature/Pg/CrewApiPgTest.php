<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\CrewMember;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-065: the crew API on PostgreSQL (uuid route params, date filters, encrypted reveal, leave overlap under the row lock). */
#[Group('pgsql')]
class CrewApiPgTest extends PgTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $role): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs(User::where('email', "{$role}@dms.local")->firstOrFail());
    }

    public function test_non_uuid_ids_are_404_not_500(): void
    {
        foreach (['not-a-uuid', '123'] as $bad) {
            $this->as('supervisor')->postJson("/api/v1/crew/{$bad}/reveal", ['field' => 'id_number'])->assertNotFound();
            $this->as('supervisor')->getJson("/api/v1/crew/{$bad}/leaves")->assertNotFound();
        }
        $crew = CrewMember::factory()->create();
        $this->as('supervisor')->deleteJson("/api/v1/crew/{$crew->id}/leaves/not-a-uuid")->assertNotFound();
    }

    public function test_filters_reveal_and_leave_rules(): void
    {
        $sv = $this->as('supervisor');
        $id = $sv->postJson('/api/v1/crew', [
            'name' => 'Sopir PG', 'role' => 'driver', 'license_no' => 'SIM-PG-1234', 'license_class' => 'B1', 'id_number' => '3171234567890001',
            'license_expires_on' => now()->subDay()->toDateString(),
        ])->assertCreated()->json('data.id');

        foreach (['licenseStatus=expired', 'q=sopir'] as $query) {
            $this->as('manager')->getJson("/api/v1/crew?{$query}")->assertOk()->assertJsonCount(1, 'data');
        }
        $this->as('manager')->getJson('/api/v1/crew?licenseStatus=expiring')->assertOk()->assertJsonCount(0, 'data');
        $this->assertStringNotContainsString('3171234567890001', (string) DB::table('crew_members')->where('id', $id)->value('id_number'));

        $this->as('supervisor')->postJson("/api/v1/crew/{$id}/reveal", ['field' => 'id_number'])->assertOk()->assertJsonPath('data.value', '3171234567890001');

        $this->as('supervisor')->postJson("/api/v1/crew/{$id}/leaves", ['from' => '2026-12-20', 'to' => '2026-12-22'])->assertCreated();
        $this->as('supervisor')->postJson("/api/v1/crew/{$id}/leaves", ['from' => '2026-12-22', 'to' => '2026-12-23'])->assertStatus(409)->assertJsonPath('error.code', 'CREW_LEAVE_OVERLAP');
        $this->as('supervisor')->postJson("/api/v1/crew/{$id}/leaves", ['from' => '2026-12-23', 'to' => '2026-12-22'])->assertUnprocessable();
    }
}
