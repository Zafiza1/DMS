<?php

namespace Tests\Feature\Fleet;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;

/** T-065: role driver or helper; a driver needs SIM number and class, a helper needs no licence; expiry chip and filters. */
class CrewRoleTest extends CrewTestCase
{
    public function test_helper_without_licence_is_allowed(): void
    {
        $this->as('supervisor')->postJson('/api/v1/crew', ['name' => 'Kernet', 'role' => 'helper'])->assertCreated()->assertJsonPath('data.role', 'helper');
    }

    public function test_driver_needs_sim_class_and_number(): void
    {
        $this->as('supervisor')->postJson('/api/v1/crew', ['name' => 'Sopir', 'role' => 'driver', 'license_no' => 'S-1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['license_class']);
        $this->as('supervisor')->postJson('/api/v1/crew', ['name' => 'Sopir', 'role' => 'driver', 'license_class' => 'B1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['license_no']);
        $this->as('supervisor')->postJson('/api/v1/crew', ['name' => 'Sopir', 'role' => 'driver', 'license_no' => 'S-1', 'license_class' => 'B1', 'license_expires_on' => '2027-06-30'])
            ->assertCreated()->assertJsonPath('data.licenseClass', 'B1')->assertJsonPath('data.licenseExpiresOn', '2027-06-30');
    }

    public function test_clearing_the_class_of_a_driver_is_refused_and_retired_role_crew_is_refused(): void
    {
        $driver = $this->crew();

        $this->as('supervisor')->patchJson("/api/v1/crew/{$driver->id}", ['license_class' => null])->assertUnprocessable()->assertJsonValidationErrors(['license_class']);
        $this->as('supervisor')->postJson('/api/v1/crew', ['name' => 'Lama', 'role' => 'crew'])->assertUnprocessable()->assertJsonValidationErrors(['role']);
    }

    public function test_legacy_driver_without_class_can_be_deactivated(): void
    {
        $legacy = $this->crew(['license_class' => null]);

        $this->as('supervisor')->patchJson("/api/v1/crew/{$legacy->id}", ['is_active' => false])->assertOk()->assertJsonPath('data.isActive', false);
        $this->as('supervisor')->patchJson("/api/v1/crew/{$legacy->id}", ['license_no' => 'SIM-NEW-1'])->assertUnprocessable()->assertJsonValidationErrors(['license_class']);
    }

    public function test_expiry_chip_and_filters(): void
    {
        $this->crew(['name' => 'Valid', 'license_expires_on' => now()->addDays(120)->toDateString()]);
        $this->crew(['name' => 'Segera', 'license_expires_on' => now()->addDays(10)->toDateString()]);
        $this->crew(['name' => 'Habis', 'license_expires_on' => now()->subDay()->toDateString()]);
        CrewMember::factory()->helper()->create(['name' => 'Kernet Tanpa SIM']);

        $chips = collect($this->as('manager')->getJson('/api/v1/crew')->assertOk()->json('data'))->pluck('licenseStatus', 'name');
        $this->assertSame(['Habis' => 'expired', 'Kernet Tanpa SIM' => null, 'Segera' => 'expiring', 'Valid' => 'valid'], $chips->all());

        $this->assertSame(['Habis'], collect($this->as('manager')->getJson('/api/v1/crew?licenseStatus=expired')->json('data'))->pluck('name')->all());
        $this->assertSame(['Segera'], collect($this->as('manager')->getJson('/api/v1/crew?licenseStatus=expiring')->json('data'))->pluck('name')->all());
        $this->assertSame(['Segera'], collect($this->as('manager')->getJson('/api/v1/crew?q=SEGE')->json('data'))->pluck('name')->all());
        $this->as('manager')->getJson('/api/v1/crew?licenseStatus=weird')->assertUnprocessable();
    }

    public function test_class_and_expiry_edit_is_audited_and_pii_free(): void
    {
        $driver = $this->crew();

        $this->as('supervisor')->patchJson("/api/v1/crew/{$driver->id}", ['license_expires_on' => '2028-01-31', 'license_class' => 'C'])->assertOk();

        $row = AuditLog::where('action', 'crew.updated')->sole();
        $this->assertSame('2028-01-31', $row->after['license_expires_on']);
        $this->assertSame('B2', $row->before['license_class']);
        $this->assertSame(['license_class', 'license_expires_on', 'pii_changed', 'pii_fields', 'near_trip'], array_keys($row->after));
        $this->assertFalse($row->after['near_trip'], 'T-084 AL-05: no trip in the next 7 days');
    }
}
