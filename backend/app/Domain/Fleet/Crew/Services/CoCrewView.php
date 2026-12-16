<?php

namespace App\Domain\Fleet\Crew\Services;

use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\Trip;

/**
 * What a field user sees of the other crew of the same trip (PC-04, SECURITY-PLAN 6.2): name and role only,
 * never a phone number. For anything urgent the app shows the Supervisor contact kept in `app_settings`
 * (`supervisor_contact` = `{name, phone}`), which is operational master data and not crew PII.
 */
class CoCrewView
{
    /** @return array{coCrew: list<array{id: string, name: string, role: string}>, supervisorContact: array{name: ?string, phone: ?string}|null} */
    public function forTrip(Trip $trip, CrewMember $viewer): array
    {
        $co = $trip->crew()->with('member:id,name,role')->get()
            ->filter(fn ($row) => $row->crew_member_id !== $viewer->id && $row->member !== null)
            ->map(fn ($row) => ['id' => $row->member->id, 'name' => $row->member->name, 'role' => $row->member->role->value])
            ->sortBy('name')->values()->all();

        $contact = AppSetting::valueOr('supervisor_contact', null);

        return [
            'coCrew' => $co,
            'supervisorContact' => is_array($contact)
                ? ['name' => $contact['name'] ?? null, 'phone' => $contact['phone'] ?? null]
                : null,
        ];
    }
}
