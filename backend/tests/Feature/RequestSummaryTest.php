<?php

namespace Tests\Feature;

use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /requests/summary: counts behind the Requests summary cards and status tabs. */
class RequestSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    /** @param  array<string, mixed>  $attributes */
    private function make(array $attributes): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo(10, 'general', 50)->create($attributes);
    }

    /** @return array<string, mixed> */
    private function summary(string $query = ''): array
    {
        return $this->actingAs($this->supervisor)->getJson('/api/v1/requests/summary?'.$query)->assertOk()->json('data');
    }

    public function test_counts_per_status_with_overdue_and_urgent_among_open_requests(): void
    {
        $before = $this->summary();

        $this->make(['status' => 'in_review', 'priority' => 'urgent', 'needed_by' => now()->subDay()]);
        $this->make(['status' => 'validated', 'priority' => 'normal', 'needed_by' => now()->addDays(3)]);
        $this->make(['status' => 'closed', 'priority' => 'urgent', 'needed_by' => now()->subDays(5)]);

        $after = $this->summary();

        $this->assertSame($before['total'] + 3, $after['total']);
        $this->assertSame($before['byStatus']['in_review'] + 1, $after['byStatus']['in_review']);
        $this->assertSame($before['byStatus']['validated'] + 1, $after['byStatus']['validated']);
        $this->assertSame($before['byStatus']['closed'] + 1, $after['byStatus']['closed']);
        $this->assertArrayHasKey('in_progress', $after['byStatus']);
        // The closed request is neither overdue nor an open urgent one.
        $this->assertSame($before['overdue'] + 1, $after['overdue']);
        $this->assertSame($before['urgent'] + 1, $after['urgent']);
        $this->assertSame(array_sum($after['byStatus']), $after['total']);
    }

    public function test_follows_list_filters_but_ignores_status(): void
    {
        $this->make(['status' => 'in_review', 'priority' => 'high', 'needed_by' => '2031-03-10 10:00:00']);
        $this->make(['status' => 'validated', 'priority' => 'high', 'needed_by' => '2031-03-11 10:00:00']);
        $this->make(['status' => 'validated', 'priority' => 'high', 'needed_by' => '2031-04-20 10:00:00']);

        $data = $this->summary('neededFrom=2031-03-01&neededTo=2031-03-31&status=closed');

        $this->assertSame(2, $data['total']);
        $this->assertSame(1, $data['byStatus']['in_review']);
        $this->assertSame(1, $data['byStatus']['validated']);
    }

    public function test_rejects_invalid_filters(): void
    {
        $this->actingAs($this->supervisor)->getJson('/api/v1/requests/summary?neededFrom=not-a-date')->assertUnprocessable();
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/requests/summary')->assertUnauthorized();
    }
}
