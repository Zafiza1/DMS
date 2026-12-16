<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewMember;

/** Shared fixtures of the T-065 crew tests. */
abstract class CrewTestCase extends VehicleTestCase
{
    public const KTP = '3171234567890001';

    public const SIM = 'SIM-B2-99887766';

    public const PHONE = '081355500123';

    protected function crew(array $overrides = []): CrewMember
    {
        return CrewMember::factory()->create($overrides + [
            'name' => 'Budi Uji', 'phone' => self::PHONE, 'license_no' => self::SIM, 'license_class' => 'B2',
            'license_expires_on' => now()->addDays(200)->toDateString(), 'id_number' => self::KTP,
        ]);
    }
}
