<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\VehicleAttachmentKind;
use App\Models\User;
use Database\Factories\VehicleAttachmentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Photo or document of a vehicle (DATABASE-SCHEMA 5.3). Private disk, served through an authorised route. */
class VehicleAttachment extends Model
{
    /** @use HasFactory<VehicleAttachmentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['vehicle_id', 'kind', 'file_path', 'mime', 'size_bytes', 'original_name', 'uploaded_by'];

    protected function casts(): array
    {
        return ['kind' => VehicleAttachmentKind::class, 'size_bytes' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    protected static function newFactory(): VehicleAttachmentFactory
    {
        return VehicleAttachmentFactory::new();
    }
}
