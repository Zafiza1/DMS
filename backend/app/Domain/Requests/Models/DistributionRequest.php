<?php

namespace App\Domain\Requests\Models;

use App\Domain\Identity\Models\Department;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Models\Concerns\StoresDateTimesInUtc;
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

    use StoresDateTimesInUtc;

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
        'source', 'entered_by', 'completed_by', 'submitted_by', 'requester_name', 'requester_contact',
        'channel', 'channel_ref', 'urgent_reason',
        'erp_system', 'erp_doc_type', 'erp_doc_no', 'erp_doc_no_display', 'erp_revision', 'erp_payload_hash',
        'erp_snapshot', 'last_human_edit_at',
        'cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2', 'follow_up_of_id',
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
            'erp_revision' => 'integer',
            'erp_snapshot' => 'array',
            'erp_pickups' => 'array',
            'last_human_edit_at' => 'datetime',
            'cargo_weight_kg' => 'decimal:2',
            'cargo_volume_m3' => 'decimal:3',
            'cargo_area_m2' => 'decimal:2',
        ];
    }

    /** The first request of the chain when this one carries on goods that were not delivered. */
    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'follow_up_of_id');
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

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(RequestWarning::class);
    }

    /** Open soft warnings (API-SPEC 4a A) shown beside the request. */
    public function openWarnings(): HasMany
    {
        return $this->hasMany(RequestWarning::class)->chaperone('request')->where('status', 'open')->orderBy('raised_at')->orderBy('code');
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
