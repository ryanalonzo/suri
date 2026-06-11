<?php

namespace Database\Factories;

use App\Enums\RubricSource;
use App\Enums\RubricStatus;
use App\Models\Competency;
use App\Models\Rubric;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rubric>
 */
class RubricFactory extends Factory
{
    public function definition(): array
    {
        return [
            'competency_id' => Competency::factory(),
            'organization_id' => fn (array $attrs) => Competency::find($attrs['competency_id'])->organization_id,
            'parent_rubric_id' => null,
            'version' => 1,
            'status' => RubricStatus::Draft,
            'source' => RubricSource::HumanAuthored,
            'scoring_guide' => [
                'scale_min' => 0,
                'scale_max' => 10,
                'anchors' => [
                    ['score' => 2, 'depth' => 1, 'behavior' => 'Claims familiarity; names no method even after a follow-up.'],
                    ['score' => 5, 'depth' => 2, 'behavior' => 'Names a correct tool/method; describes steps but no tradeoffs.'],
                    ['score' => 8, 'depth' => 3, 'behavior' => 'Method plus a correct tradeoff/failure mode with a concrete condition.'],
                ],
            ],
            'model_answers' => ['level_2' => fake()->sentence(), 'level_3' => fake()->sentence()],
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    public function live(): static
    {
        return $this->state(fn () => ['status' => RubricStatus::Live]);
    }

    public function expertReviewed(): static
    {
        return $this->state(fn () => [
            'status' => RubricStatus::ExpertReviewed,
            'reviewed_at' => now(),
        ]);
    }
}
