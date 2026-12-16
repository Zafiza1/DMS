<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-091 (CR-0002): the > 0 CHECKs on cargo dimensions and vehicle deck area exist only on PostgreSQL. */
#[Group('pgsql')]
class CargoDimensionsPgTest extends PgTestCase
{
    use DatabaseTransactions;

    /** Run a statement that must fail inside a savepoint so the test transaction survives (22/23 errors abort it). */
    private function rejected(callable $statement): bool
    {
        try {
            DB::transaction($statement);
        } catch (QueryException $e) {
            return str_contains($e->getMessage(), 'check constraint');
        }

        return false;
    }

    public function test_request_dimensions_must_be_positive_or_null(): void
    {
        $request = DistributionRequest::factory()->create();

        foreach (['cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2'] as $column) {
            foreach ([0, -1] as $bad) {
                $this->assertTrue($this->rejected(fn () => DB::table('distribution_requests')->where('id', $request->id)->update([$column => $bad])), "{$column} = {$bad}");
            }
            DB::table('distribution_requests')->where('id', $request->id)->update([$column => 0.5]);
            DB::table('distribution_requests')->where('id', $request->id)->update([$column => null]);
        }
        $this->assertNull(DistributionRequest::find($request->id)->cargo_area_m2);
    }

    public function test_deck_area_must_be_positive_or_null(): void
    {
        $vehicle = Vehicle::factory()->create();

        foreach ([0, -3] as $bad) {
            $this->assertTrue($this->rejected(fn () => DB::table('vehicles')->where('id', $vehicle->id)->update(['capacity_deck_area_m2' => $bad])), "deck area {$bad}");
        }
        DB::table('vehicles')->where('id', $vehicle->id)->update(['capacity_deck_area_m2' => null]);
        $this->assertNull(Vehicle::find($vehicle->id)->capacity_deck_area_m2);
    }
}
