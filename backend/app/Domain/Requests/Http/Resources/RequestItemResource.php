<?php

namespace App\Domain\Requests\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequestItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lineNo' => $this->line_no,
            'direction' => $this->direction,
            'description' => $this->description,
            'itemCode' => $this->item_code,
            'qty' => $this->qty,
            'uom' => $this->uom,
            'weightKg' => $this->weight_kg,
            'volumeM3' => $this->volume_m3,
            'assetTrackingMode' => $this->asset_tracking_mode,
            'cargoClass' => $this->cargo_class,
        ];
    }
}
