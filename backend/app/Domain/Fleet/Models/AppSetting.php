<?php

namespace App\Domain\Fleet\Models;

use App\Models\User;
use Database\Factories\AppSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Key-value settings (DATABASE-SCHEMA 6). Changes are audited by the caller. The key is the primary key. */
class AppSetting extends Model
{
    /** @use HasFactory<AppSettingFactory> */
    use HasFactory;

    public const CREATED_AT = null;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'updated_by'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** Setting value, or `$default` when the key is absent (a missing key must never break a caller). */
    public static function valueOr(string $key, mixed $default): mixed
    {
        $row = static::query()->find($key);

        return $row === null || $row->value === null ? $default : $row->value;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected static function newFactory(): AppSettingFactory
    {
        return AppSettingFactory::new();
    }
}
