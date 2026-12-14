<?php

namespace App\Domain\Identity\Admin\Http\Resources;

use App\Domain\Identity\Models\RoleChangeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Neither the payload nor the pending credentials are returned; credential changes list field names only (`email`, `password`).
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
            'changeType' => $this->logicalType(),
            'targetUserId' => $this->target_user_id,
            'targetName' => $this->whenLoaded('target', fn () => $this->target?->name),
            'requestedBy' => $this->requested_by,
            'requestedByName' => $this->whenLoaded('requester', fn () => $this->requester?->name),
            'addRoles' => (array) $this->add_roles,
            'removeRoles' => (array) $this->remove_roles,
            'fields' => $this->change_type === RoleChangeRequest::TYPE_CREDENTIALS && $pending && $this->pendingCredential
                ? array_values(array_filter([$this->pendingCredential->new_email !== null ? 'email' : null, $this->pendingCredential->sets_password ? 'password' : null]))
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
