<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Database\Factories\CrewMemberFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Driver, helper or crew; `user_id` is null for external (rental/vendor) crew (APR-0005 D-07). */
class CrewMember extends Model
{
    /** @use HasFactory<CrewMemberFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'employee_id', 'user_id', 'name', 'role', 'phone', 'license_no', 'is_active',
        'license_class', 'license_expires_on', 'id_number', 'photo_path',
    ];

    /** National ID and SIM number are restricted PII (DATABASE-SCHEMA 5.4): never serialised. */
    protected $hidden = ['id_number', 'license_no'];

    protected function casts(): array
    {
        return [
            'role' => CrewRole::class,
            'is_active' => 'boolean',
            'license_expires_on' => 'date',
            'id_number' => 'encrypted',
            'license_no' => 'encrypted',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(CrewLeave::class);
    }

    /** A driver whose licence was not entered yet cannot be planned; helpers need none. */
    public function lacksLicense(): bool
    {
        return $this->role === CrewRole::Driver && blank($this->license_no);
    }

    protected static function newFactory(): CrewMemberFactory
    {
        return CrewMemberFactory::new();
    }
}
