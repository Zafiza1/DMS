<?php

namespace App\Domain\Requests\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequestLocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seq' => $this->seq,
            'role' => $this->role,
            'locationId' => $this->location_id,
            'locationName' => $this->location_name,
            'address' => $this->address,
            'contactName' => $this->contact_name,
            'contactPhone' => $this->contact_phone,
            'timeWindowStart' => $this->time_window_start ? substr($this->time_window_start, 0, 5) : null,
            'timeWindowEnd' => $this->time_window_end ? substr($this->time_window_end, 0, 5) : null,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ];
    }
}
