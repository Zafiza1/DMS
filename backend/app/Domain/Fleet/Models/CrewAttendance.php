<?php

namespace App\Domain\Fleet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What the office recorded about one crew member on one working day. */
class CrewAttendance extends Model
{
    use HasUuids;

    protected $table = 'crew_attendance';

    protected $fillable = ['crew_member_id', 'work_date', 'is_present', 'marked_by'];

    protected function casts(): array
    {
        return ['is_present' => 'boolean'];
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
