<?php

namespace App\Domain\Requests\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RequestType extends Model
{
    use HasUuids;

    protected $fillable = ['code', 'name', 'requires_business_ref', 'is_active'];

    protected function casts(): array
    {
        return ['requires_business_ref' => 'boolean', 'is_active' => 'boolean'];
    }
}
