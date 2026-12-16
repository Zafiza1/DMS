<?php

namespace Database\Factories;

use App\Domain\Identity\Models\Department;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionRequest>
 */
class DistributionRequestFactory extends Factory
{
    protected $model = DistributionRequest::class;

    public function definition(): array
    {
        return [
            'code' => 'DR-'.fake()->unique()->numerify('9#####'),
            'request_type_id' => fn () => RequestType::firstOrCreate(['code' => 'DLV'], ['name' => 'Sales Delivery', 'requires_business_ref' => true])->id,
            'department_id' => fn () => Department::firstOrCreate(['code' => 'SALES'], ['name' => 'Sales'])->id,
            'requester_user_id' => User::factory(),
            // 014 CHECK: a manual request names who keyed it in; an ERP state passes entered_by => null.
            'entered_by' => fn (array $attributes) => $attributes['requester_user_id'],
            'requested_priority' => 'normal',
            'priority' => 'normal',
            'status' => 'validated',
            // Validated requests carry their dimensions (CR-0002); tests of the missing case null them explicitly.
            'cargo_weight_kg' => 1500, 'cargo_volume_m3' => 0.5, 'cargo_area_m2' => 1,
            'submitted_at' => now(),
            'validated_at' => now(),
        ];
    }

    /** Adds one cargo line and a pickup → delivery pair of locations. */
    public function withCargo(float $qty = 100, string $cargoClass = 'general', float $weightKg = 1500): static
    {
        return $this->afterCreating(function (DistributionRequest $request) use ($qty, $cargoClass, $weightKg) {
            // Request-level dimensions drive the plan capacity check (CR-0002); small defaults fit any factory vehicle.
            $request->forceFill(['cargo_weight_kg' => $weightKg > 0 ? $weightKg : null])->save();
            $request->items()->create([
                'line_no' => 1, 'direction' => 'outbound', 'description' => 'Synthetic cargo',
                'qty' => $qty, 'uom' => 'unit', 'weight_kg' => $weightKg, 'cargo_class' => $cargoClass,
            ]);
            $request->locations()->create(['seq' => 1, 'role' => 'pickup', 'location_name' => 'Gudang Utama']);
            $request->locations()->create(['seq' => 2, 'role' => 'delivery', 'location_name' => fake()->company()]);
        });
    }
}
