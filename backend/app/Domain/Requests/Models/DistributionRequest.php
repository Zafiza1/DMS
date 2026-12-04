<?php

namespace App\Domain\Requests\Models;

use App\Domain\Identity\Models\Department;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Models\User;
use Database\Factories\DistributionRequestFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DistributionRequest extends Model
{
    /** @use HasFactory<DistributionRequestFactory> */
    use HasFactory, HasUuids;

    protected static function newFactory(): DistributionRequestFactory
    {
        return DistributionRequestFactory::new();
    }

    protected $table = 'distribution_requests';

    protected $fillable = [
        'code', 'request_type_id', 'requester_user_id', 'department_id',
        'business_ref_type', 'business_ref_no', 'requested_priority', 'priority',
        'is_emergency', 'emergency_reason',
        'needed_by', 'special_requirements', 'description', 'status',
        'submitted_at', 'decided_at', 'decided_by', 'decision_note',
        'validated_by', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_priority' => RequestPriority::class,
            'priority' => RequestPriority::class,
            'status' => RequestStatus::class,
            'is_emergency' => 'boolean',
            'needed_by' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    public function requestType(): BelongsTo
    {
        return $this->belongsTo(RequestType::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RequestItem::class)->orderBy('line_no');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(RequestLocation::class)->orderBy('seq');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RequestAttachment::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(RequestApproval::class)->latest('decided_at');
    }
}
