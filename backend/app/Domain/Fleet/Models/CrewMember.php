<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\CrewRole;
use App\Models\User;
use Database\Factories\CrewMemberFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Driver, helper or crew; `user_id` is null for external (rental/vendor) crew (APR-0005 D-07). */
class CrewMember extends Model
{
    /** @use HasFactory<CrewMemberFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['user_id', 'name', 'role', 'phone', 'license_no', 'is_active'];

    protected function casts(): array
    {
        return [
            'role' => CrewRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function newFactory(): CrewMemberFactory
    {
        return CrewMemberFactory::new();
    }
}
