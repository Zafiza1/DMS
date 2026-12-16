<?php

namespace Tests\Support;

use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Database\Seeders\DmsSeeder;

/**
 * Shared setup of the request intake tests (T-056): seeded users, two master locations, a valid payload and helpers
 * that walk a request through the API. Use after `RefreshDatabase`.
 */
trait IntakeFixtures
{
    protected User $admin;

    protected User $otherAdmin;

    protected User $supervisor;

    protected User $manager;

    protected User $superAdmin;

    protected Location $pickup;

    protected Location $delivery;

    protected function setUpIntake(): void
    {
        $this->seed(DmsSeeder::class);
        $this->admin = User::where('email', 'distadmin@dms.local')->firstOrFail();
        $this->supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->superAdmin = User::where('email', 'superadmin@dms.local')->firstOrFail();
        $this->otherAdmin = $this->userWithRoles([Role::DIST_ADMIN]);
        $this->pickup = Location::factory()->warehouse()->withCoordinates(-6.2, 106.8)->create(['name' => 'Gudang Utama', 'address' => 'Jl. Industri 1']);
        $this->delivery = Location::factory()->create(['name' => 'Customer A', 'address' => 'Jl. Pelanggan 9']);
    }

    /** @param  string[]  $roles */
    protected function userWithRoles(array $roles): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::whereIn('code', $roles)->pluck('id'));

        return $user->fresh();
    }

    /** A complete, submittable manual request; `$overrides` replaces top-level keys. */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'request_type_id' => RequestType::where('code', 'DLV')->value('id'),
            'business_ref_type' => 'SO',
            'business_ref_no' => 'SO-001',
            'department_id' => Department::where('code', 'SALES')->value('id'),
            'requester_name' => 'Bu Sari',
            'requester_contact' => '0812-000-111',
            'channel' => 'whatsapp',
            'channel_ref' => 'WA 2026-12-14',
            'priority' => 'normal',
            'needed_by' => now()->addDays(2)->toDateTimeString(),
            'description' => 'Antar 100 tabung',
            'cargo_weight_kg' => 1500,
            'cargo_volume_m3' => 6,
            'cargo_area_m2' => 4,
            'items' => [
                ['description' => 'Tabung LPG 3kg', 'qty' => 100, 'uom' => 'tabung', 'weight_kg' => 1500, 'cargo_class' => 'pressurized_gas'],
            ],
            'locations' => [
                ['location_id' => $this->pickup->id, 'role' => 'pickup'],
                ['location_id' => $this->delivery->id, 'role' => 'delivery', 'time_window_start' => '08:00', 'time_window_end' => '16:00'],
            ],
        ], $overrides);
    }

    protected function createDraft(?User $as = null, array $overrides = []): DistributionRequest
    {
        $response = $this->actingAs($as ?? $this->admin)->postJson('/api/v1/requests', $this->payload($overrides));
        $response->assertCreated();

        return DistributionRequest::findOrFail($response->json('data.id'));
    }

    protected function submitted(?User $as = null, array $overrides = []): DistributionRequest
    {
        $as ??= $this->admin;
        $draft = $this->createDraft($as, $overrides);
        $this->actingAs($as)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk()->assertJsonPath('data.status', 'in_review');

        return $draft->fresh();
    }

    /** A request the ERP pull would have created: no `entered_by`, status draft, requester columns empty. */
    protected function erpDraft(array $overrides = []): DistributionRequest
    {
        return DistributionRequest::factory()->create($overrides + [
            'status' => 'draft', 'source' => 'erp', 'entered_by' => null, 'requester_user_id' => null, 'department_id' => null,
            'submitted_at' => null, 'validated_at' => null, 'erp_system' => 'mock', 'erp_doc_type' => 'SO',
            'erp_doc_no' => 'SO-'.fake()->unique()->numerify('######'), 'erp_revision' => 0,
        ]);
    }
}
