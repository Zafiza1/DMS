<?php

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * Requester-chosen new e-mail and password hash of a pending credential change (DATABASE-SCHEMA 10.2a, APR-0012).
 * One row per `role_change_requests` row, deleted when the request is decided or expires. Never serialised:
 * the hash is read only when the change is applied. Not mass-assignable; the service writes it with forceCreate.
 */
#[Hidden(['password_hash'])]
class PendingCredential extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'role_change_request_id';

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['sets_password' => 'boolean'];
    }
}
