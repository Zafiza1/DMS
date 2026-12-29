<?php

namespace App\Domain\Fleet\Crew\Http\Resources;

use App\Domain\Fleet\Models\CrewMember;
use App\Support\Language\Language;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Leave dates are operational; the reason may reveal health data and goes to `fleet:pii-view` only (SP 6.1). */
class CrewLeaveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'crewMemberId' => $this->crew_member_id,
            'from' => $this->from_date->toDateString(),
            'to' => $this->to_date->toDateString(),
            'label' => Language::pick('tidak tersedia', 'unavailable'),
            'reason' => $this->when((bool) $request->user()?->can('viewPii', CrewMember::class), $this->reason),
        ];
    }
}
