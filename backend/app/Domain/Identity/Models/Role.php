<?php

namespace App\Domain\Identity\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public const SUPER_ADMIN = 'super_admin';

    public const MANAGER = 'manager';

    public const SUPERVISOR = 'supervisor';

    public const DIST_ADMIN = 'dist_admin';

    public const DRIVER = 'driver';

    public const HELPER = 'helper';

    /** The six active roles (SECURITY-PLAN §5.2). The seven retired codes are kept apart from authorization code. */
    public const ACTIVE = [self::SUPER_ADMIN, self::MANAGER, self::SUPERVISOR, self::DIST_ADMIN, self::DRIVER, self::HELPER];

    /** Roles that sign in through the field app (`roles.channel = field`); everything else active is `web`. */
    public const FIELD = [self::DRIVER, self::HELPER];

    protected $fillable = ['code', 'name', 'channel', 'retired_at'];

    protected function casts(): array
    {
        return ['retired_at' => 'datetime'];
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role')->withPivot(['granted_at', 'granted_by', 'role_change_request_id']);
    }
}
