<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Requests\Enums\CargoClass;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * SEC-01 (T-035): the APR-0006 HSE gate must hold for every form of boolean the validator accepts,
 * not only JSON true/false. `1`, `"1"`, `0` and `"0"` used to slip past the strict comparisons.
 */
class CargoRuleHseGateTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
    }

    /** @return array<string, array{mixed}> */
    public static function truthy(): array
    {
        return ['json true' => [true], 'integer 1' => [1], 'string "1"' => ['1']];
    }

    /** @return array<string, array{mixed}> */
    public static function falsy(): array
    {
        return ['json false' => [false], 'integer 0' => [0], 'string "0"' => ['0']];
    }

    #[DataProvider('truthy')]
    public function test_relaxing_a_hazard_pair_without_hse_reference_is_refused_for_any_true_value(mixed $value): void
    {
        $rule = CargoCompatibilityRule::forPair(CargoClass::Fragile, CargoClass::LiquidGas)->firstOrFail();
        $this->assertFalse($rule->is_allowed);

        $this->actingAs($this->manager)
            ->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => $value, 'note' => 'Rak terpisah, belum ada persetujuan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['note']);

        $this->assertFalse($rule->fresh()->is_allowed);
        $this->assertSame(0, AuditLog::where('action', 'cargo_rule.updated')->count());
    }

    #[DataProvider('falsy')]
    public function test_clearing_provisional_without_hse_reference_is_refused_for_any_false_value(mixed $value): void
    {
        $rule = CargoCompatibilityRule::forPair(CargoClass::General, CargoClass::Fragile)->firstOrFail();
        $this->assertTrue($rule->is_provisional);

        $this->actingAs($this->manager)
            ->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_provisional' => $value, 'note' => 'Sudah dicek tim gudang'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['note']);

        $this->assertTrue($rule->fresh()->is_provisional);
    }

    #[DataProvider('truthy')]
    public function test_with_hse_reference_the_change_applies_and_is_audited_as_a_real_boolean(mixed $value): void
    {
        $rule = CargoCompatibilityRule::forPair(CargoClass::Fragile, CargoClass::LiquidGas)->firstOrFail();

        $this->actingAs($this->manager)
            ->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => $value, 'note' => 'Rak terpisah, disetujui HSE-2026-001'])
            ->assertOk()
            ->assertJsonPath('data.isAllowed', true);

        $log = AuditLog::where('action', 'cargo_rule.updated')->sole();
        $this->assertTrue($log->after['is_allowed']);
        $this->assertTrue($log->after['hse_reference']);
    }
}
