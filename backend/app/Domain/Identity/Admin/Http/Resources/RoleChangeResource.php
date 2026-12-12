<?php

namespace App\Domain\Identity\Admin\Http\Resources;

use App\Domain\Identity\Models\RoleChangeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The payload is never returned (it can hold a password hash); credential changes list field names only.
 *
 * @mixin RoleChangeRequest
 */
class RoleChangeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pending = $this->status === RoleChangeRequest::STATUS_PENDING;

        return [
            'id' => $this->id,
            'changeType' => $this->change_type,
            'targetUserId' => $this->target_user_id,
            'targetName' => $this->whenLoaded('target', fn () => $this->target?->name),
            'requestedBy' => $this->requested_by,
            'requestedByName' => $this->whenLoaded('requester', fn () => $this->requester?->name),
            'addRoles' => (array) $this->add_roles,
            'removeRoles' => (array) $this->remove_roles,
            'fields' => $this->change_type === RoleChangeRequest::TYPE_CREDENTIALS && $pending
                ? array_map(fn ($key) => $key === 'password_hash' ? 'password' : $key, array_keys((array) $this->payload))
                : [],
            'reason' => $this->reason,
            'requiresConfirmation' => (bool) $this->requires_confirmation,
            'status' => $this->status,
            'isExpired' => $pending && $this->expires_at?->isPast(),
            'decidedBy' => $this->decided_by,
            'decidedAt' => $this->decided_at?->toIso8601String(),
            'expiresAt' => $this->expires_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
