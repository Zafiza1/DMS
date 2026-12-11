<?php

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cutover snapshot (the old `user_role` rows), DATABASE-SCHEMA 10.3. Composite primary key, no timestamps. Append-only: the
 * UPDATE/DELETE/TRUNCATE triggers arrive with migration 021 (T-046); until then treat rows as insert-only.
 */
class UserRoleSnapshot extends Model
{
    protected $table = 'user_role_snapshots';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = ['batch_id', 'user_id', 'role_id'];
}
