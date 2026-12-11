<?php

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cutover snapshot (permissions stripped from retired roles), DATABASE-SCHEMA 10.3. Composite primary key, no timestamps. Append-only: the
 * UPDATE/DELETE/TRUNCATE triggers arrive with migration 021 (T-046); until then treat rows as insert-only.
 */
class RolePermissionSnapshot extends Model
{
    protected $table = 'role_permission_snapshots';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = ['batch_id', 'role_id', 'permission_id'];
}
