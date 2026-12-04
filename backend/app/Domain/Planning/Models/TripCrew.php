<?php

namespace App\Domain\Planning\Models;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripCrew extends Model
{
    use HasUuids;

    protected $table = 'trip_crew';

    protected $fillable = ['trip_id', 'crew_member_id', 'role'];

    protected function casts(): array
    {
        return ['role' => CrewRole::class];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(CrewMember::class, 'crew_member_id');
    }
}
