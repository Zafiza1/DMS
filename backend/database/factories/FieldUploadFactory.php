<?php

namespace Database\Factories;

use App\Domain\Field\Models\FieldUpload;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FieldUpload>
 */
class FieldUploadFactory extends Factory
{
    protected $model = FieldUpload::class;

    public function definition(): array
    {
        $id = (string) Str::uuid();

        return [
            'user_id' => User::factory(),
            'client_upload_id' => $id,
            'trip_id' => Trip::factory(),
            // The stop belongs to the trip chosen above (the "same trip" rule is an application check).
            'stop_id' => fn (array $attributes) => TripStop::create([
                'trip_id' => $attributes['trip_id'], 'seq' => 1, 'role' => 'delivery', 'label' => 'Stop '.substr($id, 0, 8),
            ])->id,
            'kind' => 'photo',
            'storage_path' => 'field/'.$id.'.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 120000,
            'width' => 1280,
            'height' => 960,
            'sha256' => hash('sha256', $id),
            'received_at' => now(),
        ];
    }

    public function signature(): static
    {
        return $this->state(fn () => ['kind' => 'signature', 'mime' => 'image/png', 'size_bytes' => 20000, 'width' => 400, 'height' => 200]);
    }
}
