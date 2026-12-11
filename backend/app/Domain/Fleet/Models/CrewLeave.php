<?php

namespace App\Domain\Fleet\Models;

use App\Models\User;
use Database\Factories\CrewLeaveFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Leave of a crew member, inclusive whole days (DATABASE-SCHEMA 5.5). `reason` may reveal health data: PII, sensitive. */
class CrewLeave extends Model
{
    /** @use HasFactory<CrewLeaveFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['crew_member_id', 'from_date', 'to_date', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date'];
    }

    public function crewMember(): BelongsTo
    {
        return $this->belongsTo(CrewMember::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function newFactory(): CrewLeaveFactory
    {
        return CrewLeaveFactory::new();
    }
}
