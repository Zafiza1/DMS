<?php

namespace App\Domain\Identity\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\RoleMigrationBatchFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cutover batch (DATABASE-SCHEMA 10.3, UF-20): both sign-offs are required before `applied_at` can be set. */
class RoleMigrationBatch extends Model
{
    /** @use HasFactory<RoleMigrationBatchFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public const STATUS_TAKEN = 'taken';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_ROLLED_BACK = 'rolled_back';

    public const STATUS_CLOSED = 'closed';

    public $timestamps = false;

    protected $fillable = [
        'label', 'taken_at', 'taken_by', 'notes',
    ]; // sign-offs, status and applied_at are set explicitly by the cutover command, never mass-assigned

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'signed_off_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRoleSnapshot::class, 'batch_id');
    }

    public function userStatuses(): HasMany
    {
        return $this->hasMany(UserStatusSnapshot::class, 'batch_id');
    }

    public function rolePermissions(): HasMany
    {
        return $this->hasMany(RolePermissionSnapshot::class, 'batch_id');
    }

    protected static function newFactory(): RoleMigrationBatchFactory
    {
        return RoleMigrationBatchFactory::new();
    }
}
