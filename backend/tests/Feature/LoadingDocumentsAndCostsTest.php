<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\TripLoadingDocument;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Loading description and files of a trip, and the rates behind the cost estimate. */
class LoadingDocumentsAndCostsTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private DistributionRequest $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        Storage::fake(TripLoadingDocument::DISK);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->request = DistributionRequest::factory()->withCargo(10, 'general', 100)->create(['status' => 'validated'])->fresh('items');
    }

    /** @return array<string, mixed> */
    private function document(?string $tripKey = null): array
    {
        return [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $this->request->id, 'planned_qty' => [['request_item_id' => $this->request->items->first()->id, 'qty' => 10]]]],
            'trips' => [['key' => $tripKey, 'trip_date' => '2026-12-22', 'loading_notes' => 'Muat tabung kosong dulu', 'crew' => [], 'shipment_keys' => ['s1'], 'stops' => []]],
        ];
    }

    private function savePlan(): array
    {
        return $this->actingAs($this->planner)->postJson('/api/v1/plans', $this->document())->assertCreated()->json('data');
    }

    private function upload(array $plan, ?UploadedFile $file = null)
    {
        return $this->postJson("/api/v1/plans/{$plan['id']}/trips/{$plan['trips'][0]['code']}/loading-documents", ['file' => $file ?? UploadedFile::fake()->create('picking-list.pdf', 20, 'application/pdf')]);
    }

    public function test_the_loading_description_and_files_survive_saving_the_draft_again(): void
    {
        $plan = $this->savePlan();
        $this->assertSame('Muat tabung kosong dulu', $plan['trips'][0]['loadingNotes']);
        $id = $this->upload($plan)->assertCreated()->json('data.id');

        $saved = $this->patchJson("/api/v1/plans/{$plan['id']}", $this->document($plan['trips'][0]['key']) + ['expected_updated_at' => $plan['updatedAt']])->assertOk()->json('data');

        $this->assertNotSame($plan['trips'][0]['id'], $saved['trips'][0]['id'], 'the trip row itself is rebuilt');
        $this->assertSame([$id], array_column($saved['trips'][0]['loadingDocuments'], 'id'));
        $this->get("/api/v1/plans/{$plan['id']}/loading-documents/{$id}")->assertOk()->assertDownload('picking-list.pdf');
    }

    public function test_files_of_a_removed_trip_are_removed_with_it(): void
    {
        $plan = $this->savePlan();
        $this->upload($plan)->assertCreated();
        $path = TripLoadingDocument::query()->firstOrFail()->file_path;

        $this->patchJson("/api/v1/plans/{$plan['id']}", $this->document() + ['expected_updated_at' => $plan['updatedAt']])->assertOk();

        $this->assertSame(0, TripLoadingDocument::query()->count());
        Storage::disk(TripLoadingDocument::DISK)->assertMissing($path);
    }

    public function test_a_file_can_be_deleted_and_is_not_reachable_through_another_plan(): void
    {
        $plan = $this->savePlan();
        $id = $this->upload($plan)->json('data.id');
        $this->request = DistributionRequest::factory()->withCargo(10, 'general', 100)->create(['status' => 'validated'])->fresh('items');
        $other = $this->savePlan();

        $this->getJson("/api/v1/plans/{$other['id']}/loading-documents/{$id}")->assertNotFound();
        $this->deleteJson("/api/v1/plans/{$plan['id']}/loading-documents/{$id}")->assertNoContent();
        $this->assertSame(0, TripLoadingDocument::query()->count());
    }

    public function test_only_pdf_and_images_are_accepted(): void
    {
        $this->upload($this->savePlan(), UploadedFile::fake()->create('macro.exe', 5))->assertStatus(422);
    }

    public function test_the_manager_sets_the_rates_and_the_planner_reads_them(): void
    {
        $rates = ['regions' => [['region' => 'Bogor', 'driver' => 100000, 'helper' => 60000]], 'fuels' => [['type' => 'Solar', 'price' => 6800]]];
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();

        $this->actingAs($this->planner)->getJson('/api/v1/plans/cost-rates')->assertOk()->assertExactJson(['data' => ['regions' => [], 'fuels' => []]]);
        $this->putJson('/api/v1/plans/cost-rates', $rates)->assertForbidden();
        $this->actingAs($manager)->putJson('/api/v1/plans/cost-rates', $rates)->assertOk();
        $this->putJson('/api/v1/plans/cost-rates', ['regions' => [['region' => 'Bogor', 'driver' => -1, 'helper' => 0]], 'fuels' => []])->assertStatus(422);
        $this->actingAs($this->planner)->getJson('/api/v1/plans/cost-rates')->assertExactJson(['data' => $rates]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'trip_costs.updated', 'actor_user_id' => $manager->id, 'entity_id' => null]);
    }

    public function test_a_vehicle_keeps_its_fuel_consumption(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($this->planner)->patchJson("/api/v1/vehicles/{$vehicle->id}", ['km_per_liter' => 6.5])->assertOk()->assertJsonPath('data.kmPerLiter', '6.50');
        $this->patchJson("/api/v1/vehicles/{$vehicle->id}", ['km_per_liter' => 0])->assertStatus(422);
    }
}
