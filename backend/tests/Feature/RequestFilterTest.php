<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestAttachment;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** T-057: request list filters (FR-009), provenance badge fields and the manager's control view (FR-003a). */
class RequestFilterTest extends TestCase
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
    private function make(array $attributes = []): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo(10, 'general', 50)->create($attributes + ['status' => 'in_review']);
    }

    /** @return list<string> codes in response order */
    private function codes(string $query, ?User $as = null): array
    {
        return array_column($this->actingAs($as ?? $this->supervisor)->getJson('/api/v1/requests?'.$query)->assertOk()->json('data'), 'code');
    }

    private function evidence(DistributionRequest $request, string $purpose = 'evidence'): void
    {
        RequestAttachment::create([
            'distribution_request_id' => $request->id, 'file_path' => 'x/'.$request->id.'.pdf', 'mime' => 'application/pdf',
            'size_bytes' => 10, 'original_name' => 'memo.pdf', 'uploaded_by' => $request->entered_by, 'purpose' => $purpose,
        ]);
    }

    private function erp(array $attributes = []): DistributionRequest
    {
        return $this->make($attributes + [
            'source' => 'erp', 'entered_by' => null, 'erp_system' => 'sap', 'erp_doc_type' => 'DO',
            'erp_doc_no' => 'D'.fake()->unique()->numerify('#####'), 'erp_revision' => 0,
        ]);
    }

    public function test_each_filter(): void
    {
        $sales = Department::where('code', 'SALES')->firstOrFail();
        $ops = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operasi']);
        $enterer = User::factory()->create();

        $a = $this->make(['department_id' => $sales->id, 'priority' => 'urgent', 'needed_by' => '2026-12-10 08:00:00', 'created_at' => '2026-11-01 08:00:00',
            'business_ref_no' => 'SO-777', 'requester_name' => 'Budi Santoso', 'entered_by' => $enterer->id]);
        $a->items()->update(['cargo_class' => 'hazardous']);
        $location = Location::factory()->create();
        $a->locations()->first()->update(['location_id' => $location->id, 'location_name' => 'Gudang Kembang']);
        $b = $this->make(['department_id' => $ops->id, 'priority' => 'low', 'needed_by' => '2026-12-20 08:00:00', 'created_at' => '2026-11-20 08:00:00']);
        $c = $this->erp(['department_id' => $sales->id, 'priority' => 'normal', 'needed_by' => null]);

        $this->assertEqualsCanonicalizing([$a->code, $b->code, $c->code], $this->codes(''));
        $this->assertSame([$c->code], $this->codes('source=erp'));
        $this->assertEqualsCanonicalizing([$a->code, $b->code], $this->codes('source=manual'));
        $this->assertEqualsCanonicalizing([$a->code, $c->code], $this->codes('department=SALES'));
        $this->assertEqualsCanonicalizing([$a->code, $b->code], $this->codes("department={$sales->id},OPS&source=manual"));
        $this->assertSame([$b->code], $this->codes('department=OPS'));
        $this->assertSame([$a->code], $this->codes('priority=urgent'));
        $this->assertSame([$a->code], $this->codes('neededFrom=2026-12-09&neededTo=2026-12-10'));
        $this->assertSame([$b->code], $this->codes('neededFrom=2026-12-11'));
        $this->assertSame([$a->code], $this->codes('createdFrom=2026-10-31&createdTo=2026-11-01'));
        $this->assertSame([$a->code], $this->codes("locationId={$location->id}"));
        $this->assertSame([$a->code], $this->codes('cargoClass=hazardous,fragile'));
        $this->assertSame([$a->code], $this->codes("enteredBy={$enterer->id}"));
        $this->assertSame([$a->code], $this->codes('q=so-777'));
        $this->assertSame([$a->code], $this->codes('q=budi'));
        $this->assertSame([$a->code], $this->codes('q=kembang'));
        $this->assertSame([$b->code], $this->codes('q='.strtolower($b->code)));
        $this->assertSame([], $this->codes('q=100%25'), 'LIKE wildcards in the text are literal');
    }

    public function test_filters_combine_with_and(): void
    {
        $sales = Department::where('code', 'SALES')->firstOrFail();
        $match = $this->make(['department_id' => $sales->id, 'priority' => 'urgent']);
        $this->make(['department_id' => $sales->id, 'priority' => 'low']);
        $this->erp(['department_id' => $sales->id, 'priority' => 'urgent']);

        $this->assertSame([$match->code], $this->codes('source=manual&department=SALES&priority=urgent&status=in_review'));
        $this->assertSame([], $this->codes('source=erp&priority=low'));
    }

    public function test_invalid_filter_values_answer_422(): void
    {
        foreach (['source=other', 'enteredBy=nope', 'locationId=nope', 'neededFrom=not-a-date', 'q=a'] as $query) {
            $this->actingAs($this->supervisor)->getJson('/api/v1/requests?'.$query)
                ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        }
    }

    public function test_source_filter_and_provenance_badge_fields_on_rows(): void
    {
        $enterer = User::factory()->create(['name' => 'Siti Admin']);
        $manual = $this->make(['entered_by' => $enterer->id]);
        $erp = $this->erp();

        $rows = collect($this->actingAs($this->supervisor)->getJson('/api/v1/requests?source=manual')->assertOk()->json('data'));
        $this->assertSame([$manual->code], $rows->pluck('code')->all());
        $this->assertSame('manual', $rows[0]['source']);
        $this->assertSame('Manual', $rows[0]['sourceLabel']);
        $this->assertSame(['id' => $enterer->id, 'name' => 'Siti Admin'], $rows[0]['enteredBy']);

        $row = $this->actingAs($this->supervisor)->getJson('/api/v1/requests?source=erp')->assertOk()->json('data.0');
        $this->assertSame($erp->code, $row['code']);
        $this->assertSame('ERP', $row['sourceLabel']);
        $this->assertNull($row['enteredBy']);
    }

    public function test_list_rows_carry_open_warnings_without_n_plus_one(): void
    {
        foreach (range(1, 6) as $i) {
            $r = $this->make();
            DB::table('request_warnings')->insert([
                'id' => (string) Str::uuid(), 'distribution_request_id' => $r->id, 'code' => 'ERP_NEEDS_COMPLETION',
                'severity' => 'warning', 'status' => 'open', 'raised_at' => now(),
            ]);
        }
        $this->actingAs($this->supervisor);
        DB::enableQueryLog();
        $rows = $this->getJson('/api/v1/requests')->assertOk()->json('data');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame('ERP_NEEDS_COMPLETION', $rows[0]['warnings'][0]['code']);
        $this->assertLessThanOrEqual(16, $queries, "list used {$queries} queries for 6 rows");
    }

    public function test_manual_without_evidence_listed_for_manager(): void
    {
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $adminA = User::factory()->create(['name' => 'Admin A']);
        $adminB = User::factory()->create(['name' => 'Admin B']);

        $none = $this->make(['entered_by' => $adminA->id, 'channel' => 'memo', 'requested_priority' => 'urgent']);
        $withEvidence = $this->make(['entered_by' => $adminA->id, 'channel' => 'memo']);
        $this->evidence($withEvidence);
        $otherPurpose = $this->make(['entered_by' => $adminB->id, 'channel' => 'phone']);
        $this->evidence($otherPurpose, 'other');
        $this->make(['entered_by' => $adminB->id, 'status' => 'cancelled']);
        $this->erp(); // ERP has no evidence by nature; not part of manual intake control

        $response = $this->actingAs($manager)->getJson('/api/v1/requests/control-view')->assertOk();

        $this->assertEqualsCanonicalizing([$none->code, $otherPurpose->code], array_column($response->json('data'), 'code'));
        $this->assertSame('Admin A', collect($response->json('data'))->firstWhere('code', $none->code)['enteredBy']['name']);

        $enterers = collect($response->json('enterers'))->keyBy('enteredBy.name');
        $this->assertSame(['total' => 2, 'urgent' => 1, 'urgentShare' => 0.5, 'withoutEvidence' => 1], collect($enterers['Admin A'])->only(['total', 'urgent', 'urgentShare', 'withoutEvidence'])->all());
        $this->assertSame(1, $enterers['Admin B']['total'], 'cancelled requests are not counted');

        $superAdmin = User::where('email', 'superadmin@dms.local')->firstOrFail();
        $this->actingAs($superAdmin)->getJson('/api/v1/requests/control-view')->assertOk();
    }

    public function test_control_view_period_filter(): void
    {
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $old = $this->make(['created_at' => '2026-10-05 10:00:00']);
        $new = $this->make(['created_at' => '2026-12-05 10:00:00']);

        $response = $this->actingAs($manager)->getJson('/api/v1/requests/control-view?from=2026-12-01&to=2026-12-05')->assertOk();

        $this->assertSame([$new->code], array_column($response->json('data'), 'code'));
        $this->assertSame(1, $response->json('enterers.0.total'));
        $this->assertNotContains($old->code, array_column($response->json('data'), 'code'));
    }

    public function test_other_roles_403_on_manager_view(): void
    {
        foreach (['supervisor@dms.local', 'distadmin@dms.local', 'driver@dms.local'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())->getJson('/api/v1/requests/control-view')->assertForbidden();
        }
    }
}
