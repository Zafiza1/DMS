<?php

namespace Database\Factories;

use App\Domain\Field\Models\FieldEventReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FieldEventReview>
 */
class FieldEventReviewFactory extends Factory
{
    protected $model = FieldEventReview::class;

    public function definition(): array
    {
        return [
            'field_event_id' => FieldEventFactory::new(),
            'needs_review' => true,
        ];
    }
}
