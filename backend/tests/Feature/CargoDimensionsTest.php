<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** T-091 (CR-0002): cargo weight, volume and floor area on the request, required to validate, corrected by the Supervisor. */
class CargoDimensionsTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    private function validate(DistributionRequest $request, array $extra = [])
    {
        return $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'normal'] + $extra);
    }

    public function test_draft_incomplete_ok(): void
    {
        $draft = $this->createDraft(null, ['cargo_weight_kg' => 0, 'cargo_volume_m3' => null, 'cargo_area_m2' => 3]);

        $this->assertNull($draft->cargo_weight_kg, '0 means not entered');
        $this->assertNull($draft->cargo_volume_m3);
        $this->actingAs($this->admin)->getJson("/api/v1/requests/{$draft->id}")
            ->assertJsonPath('data.cargoAreaM2', '3.00')->assertJsonPath('data.cargoWeightKg', null);
    }

    public function test_values_must_be_numeric_and_not_negative(): void
    {
        foreach (['cargo_weight_kg' => 'berat', 'cargo_volume_m3' => -1, 'cargo_area_m2' => [1]] as $field => $bad) {
            $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload([$field => $bad]))->assertStatus(422)->assertJsonValidationErrors([$field]);
        }
    }

    public function test_validate_requires_all_three(): void
    {
        $request = $this->submitted(null, ['cargo_area_m2' => null, 'cargo_volume_m3' => null]);

        $response = $this->validate($request)->assertStatus(422)->assertJsonPath('error.code', 'CARGO_DIMENSIONS_REQUIRED');
        $this->assertEqualsCanonicalizing(['cargo_volume_m3', 'cargo_area_m2'], array_column($response->json('error.details'), 'field'));
        $this->assertSame('in_review', $request->fresh()->status->value);
    }

    public function test_supervisor_correction_audited(): void
    {
        $request = $this->submitted(null, ['cargo_weight_kg' => 500, 'cargo_volume_m3' => 2.5, 'cargo_area_m2' => 4]);

        $this->validate($request, ['cargo_area_m2' => 6])->assertOk()->assertJsonPath('data.status', 'validated')->assertJsonPath('data.cargoAreaM2', '6.00');

        $log = AuditLog::where('entity_id', $request->id)->where('action', 'request.cargo_corrected')->sole();
        $this->assertEquals(['cargo_area_m2' => '4.00'], $log->before);
        $this->assertEquals(['cargo_area_m2' => '6.00'], $log->after);
    }

    public function test_supervisor_can_complete_missing_values_at_validation(): void
    {
        $request = $this->submitted(null, ['cargo_area_m2' => null]);

        $this->validate($request, ['cargo_area_m2' => 3.5])->assertOk();
        $this->assertSame('3.50', $request->fresh()->cargo_area_m2);
    }

    public function test_failed_validation_leaves_no_correction_behind(): void
    {
        $request = $this->submitted(null, ['cargo_area_m2' => null, 'cargo_volume_m3' => null]);

        $this->validate($request, ['cargo_weight_kg' => 900])->assertStatus(422);

        $this->assertSame('1500.00', $request->fresh()->cargo_weight_kg);
        $this->assertSame(0, AuditLog::where('entity_id', $request->id)->where('action', 'request.cargo_corrected')->count());
    }

    public function test_admin_cannot_edit_after_validated(): void
    {
        $request = $this->submitted();
        $this->validate($request)->assertOk();

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$request->id}", ['cargo_weight_kg' => 1, 'expected_updated_at' => $request->fresh()->updated_at->toIso8601String()])
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
    }

    public function test_admin_completes_an_erp_draft_and_the_erp_never_sets_the_values(): void
    {
        $draft = $this->erpDraft(['cargo_weight_kg' => null, 'cargo_volume_m3' => null, 'cargo_area_m2' => null]);
        $this->assertNull($draft->cargo_weight_kg);

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", [
            'cargo_weight_kg' => 700, 'cargo_volume_m3' => 3, 'cargo_area_m2' => 2, 'expected_updated_at' => $draft->fresh()->updated_at->toIso8601String(),
        ])->assertOk()->assertJsonPath('data.cargoWeightKg', '700.00');
    }
}
