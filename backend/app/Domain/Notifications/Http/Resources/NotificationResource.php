<?php

namespace App\Domain\Notifications\Http\Resources;

use App\Support\Language\Language;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One in-app notification of the caller (T-010). `message` is the Indonesian text; `data` holds ids and codes only. */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = (array) $this->data;
        $event = (string) ($data['event'] ?? '');
        // Event keys contain dots, so the text is looked up in the array, not by dotted translation key.
        $text = trans('notifications.events', [], Language::current())[$event] ?? null;
        $message = $text === null ? trans('notifications.fallback', [], Language::current()) : strtr($text, [':code' => (string) ($data['code'] ?? '-')]);

        return [
            'id' => $this->id,
            'event' => $event,
            'message' => $message,
            'entityType' => $data['entity_type'] ?? null,
            'entityId' => $data['entity_id'] ?? null,
            'data' => $data,
            'readAt' => $this->read_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
