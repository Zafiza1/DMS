<?php

namespace App\Domain\Fleet\Crew\Http\Resources;

use App\Domain\Fleet\Crew\Support\PiiMask;
use Illuminate\Http\Request;

/** Detail adds the masked KTP and SIM numbers for `fleet:pii-view` holders; the clear value needs the audited reveal. */
class CrewMemberDetailResource extends CrewMemberResource
{
    public function toArray(Request $request): array
    {
        $pii = (bool) $request->user()?->can('viewPii', $this->resource);

        return parent::toArray($request) + [
            'idNumberMasked' => $this->when($pii, fn () => PiiMask::mask($this->id_number, 'id_number')),
            'licenseNoMasked' => $this->when($pii, fn () => PiiMask::mask($this->license_no, 'license_no')),
        ];
    }
}
