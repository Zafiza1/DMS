<?php

namespace App\Domain\Planning\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** A file of the loading step of one trip (picking list, photo). Tied to plan + trip code: see migration 033. */
class TripLoadingDocument extends Model
{
    use HasUuids;

    /** Private disk: files are served only through an authorised route. */
    public const DISK = 'local';

    protected $fillable = ['plan_id', 'trip_code', 'file_path', 'mime', 'size_bytes', 'original_name', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    /** @return array{id: string, name: string, mime: string, sizeBytes: int} */
    public function present(): array
    {
        return ['id' => $this->id, 'name' => $this->original_name, 'mime' => $this->mime, 'sizeBytes' => $this->size_bytes];
    }

    protected static function booted(): void
    {
        static::deleted(fn (TripLoadingDocument $d) => DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($d->file_path)));
    }
}
