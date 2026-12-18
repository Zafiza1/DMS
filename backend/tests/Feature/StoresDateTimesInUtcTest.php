<?php

namespace Tests\Feature;

use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Found by the T-036 E2E run: a datetime with an offset was stored as the same wall clock in UTC (7 h off for WIB). */
class StoresDateTimesInUtcTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_wib_offset_is_stored_as_the_same_instant_in_utc(): void
    {
        $request = DistributionRequest::factory()->create(['needed_by' => '2027-03-01T08:00:00+07:00']);

        $this->assertSame('2027-03-01 01:00:00', DB::table('distribution_requests')->where('id', $request->id)->value('needed_by'));
        $this->assertSame('2027-03-01T01:00:00+00:00', $request->fresh()->needed_by->toIso8601String());
    }

    public function test_utc_and_offset_less_values_are_unchanged(): void
    {
        $utc = DistributionRequest::factory()->create(['needed_by' => '2027-03-01T01:00:00Z']);
        $plain = DistributionRequest::factory()->create(['needed_by' => '2027-03-01 01:00:00']);

        foreach ([$utc, $plain] as $request) {
            $this->assertSame('2027-03-01 01:00:00', DB::table('distribution_requests')->where('id', $request->id)->value('needed_by'));
        }
    }
}
