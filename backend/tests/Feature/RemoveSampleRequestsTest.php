<?php

namespace Tests\Feature;

use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Database\Seeders\SampleOperationsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** The sample requests go, everything that was really entered or used stays (owner request 2027-01-02). */
#[Group('pg-owner')] // dms_app may not delete requests; the job runs as the table owner
class RemoveSampleRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_unused_samples_go(): void
    {
        $this->seed(DmsSeeder::class);
        $sample = fn (int $n, array $more = []) => DistributionRequest::factory()->withCargo()->create($more + [
            'channel' => 'email', 'channel_ref' => "CONTOH-REF-00{$n}", 'business_ref_type' => 'SO', 'business_ref_no' => "SO-CONTOH-00{$n}",
        ]);
        [$unused, $draft, $continued] = [$sample(1), $sample(2, ['status' => 'draft', 'validated_at' => null, 'submitted_at' => null]), $sample(3)];
        $followUp = DistributionRequest::factory()->create(['follow_up_of_id' => $continued->id]);
        $reused = $sample(4, ['business_ref_no' => 'SO/I/27/001']); // someone turned the sample into a real request
        $real = DistributionRequest::factory()->withCargo()->create();

        // As in production: an approval record is protected by the database. SQLite has no owner who could delete one.
        $pg = DB::getDriverName() === 'pgsql';
        foreach ($pg ? [$unused, $continued, $real] : [] as $approved) {
            DB::table('request_approvals')->insert(['id' => (string) Str::uuid(), 'distribution_request_id' => $approved->id,
                'approver_user_id' => $approved->requester_user_id, 'action' => 'approve', 'decided_at' => now()->subHour()]);
        }

        $this->artisan('dms:remove-sample-requests')->expectsOutputToContain('Delete: 2. Keep: 1.')->assertSuccessful();
        $this->artisan('dms:remove-sample-requests', ['--confirm' => 'other'])->expectsOutputToContain('Nothing changed')->assertFailed();
        $this->assertModelExists($unused);

        $confirm = ['--confirm' => basename((string) DB::connection()->getDatabaseName())];
        $this->artisan('dms:remove-sample-requests', $confirm)->expectsOutputToContain('has a follow-up request')->assertSuccessful();
        foreach ([$unused, $draft] as $gone) {
            $this->assertModelMissing($gone);
            $this->assertDatabaseMissing('request_items', ['distribution_request_id' => $gone->id]);
            $this->assertDatabaseHas('audit_logs', ['action' => 'request.sample_deleted', 'entity_id' => $gone->id]);
        }
        foreach ([$continued, $followUp, $reused, $real] as $stays) {
            $this->assertModelExists($stays);
        }
        if (! $pg) {
            return;
        }
        $this->assertSame(2, DB::table('request_approvals')->count());
        // The protection is back for everything else.
        $this->expectException(QueryException::class);
        DB::table('request_approvals')->where('distribution_request_id', $real->id)->delete();
    }

    public function test_it_finds_what_the_seeder_makes(): void
    {
        $this->seed(DmsSeeder::class);
        app(SampleOperationsSeeder::class)->fill(User::factory()->create());

        $this->artisan('dms:remove-sample-requests')->expectsOutputToContain('Delete: 10. Keep: 0.')->assertSuccessful();
    }
}
