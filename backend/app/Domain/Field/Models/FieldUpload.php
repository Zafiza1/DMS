<?php

namespace App\Domain\Field\Models;

use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\FieldUploadFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A photo or signature (DATABASE-SCHEMA 8.2). `attached_event_id` is the one column set after insert (T-046
 * trigger: NULL to a value only). Owner, storage path, file facts and attribution are set by the upload service
 * after it has inspected the file; none of them is mass-assignable.
 */
class FieldUpload extends Model
{
    /** @use HasFactory<FieldUploadFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public const UPDATED_AT = null;

    public const KIND_PHOTO = 'photo';

    public const KIND_SIGNATURE = 'signature';

    public const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    protected $fillable = ['client_upload_id', 'trip_id', 'stop_id', 'kind', 'captured_at'];

    /** The private-disk path never reaches a client: files are served through an authorised route. */
    protected $hidden = ['storage_path'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'captured_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'stop_id');
    }

    public function attachedEvent(): BelongsTo
    {
        return $this->belongsTo(FieldEvent::class, 'attached_event_id');
    }

    public function assistSession(): BelongsTo
    {
        return $this->belongsTo(FieldAssistSession::class, 'assist_session_id');
    }

    protected static function newFactory(): FieldUploadFactory
    {
        return FieldUploadFactory::new();
    }
}
