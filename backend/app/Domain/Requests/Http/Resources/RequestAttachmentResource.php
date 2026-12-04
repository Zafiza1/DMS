<?php

namespace App\Domain\Requests\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequestAttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fileName' => $this->original_name,
            'mime' => $this->mime,
            'sizeBytes' => $this->size_bytes,
            'downloadUrl' => route('requests.attachments.download', $this->id),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
