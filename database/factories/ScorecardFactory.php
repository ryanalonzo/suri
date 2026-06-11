<?php

namespace Database\Factories;

use App\Enums\Recommendation;
use App\Models\Evaluation;
use App\Models\Scorecard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scorecard>
 */
class ScorecardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'organization_id' => fn (array $attrs) => Evaluation::find($attrs['evaluation_id'])->organization_id,
            'overall_score' => fake()->randomFloat(1, 0, 10),
            'overall_basis' => ['method' => 'criticality_weighted_mean_v1', 'overall' => 7.5],
            'recommendation' => Recommendation::MixedEvidence,
            'recommendation_rationale' => fake()->sentence(),
            'coverage_complete' => true,
            'must_verify_tested' => 3,
            'must_verify_total' => 3,
            'narrative' => fake()->paragraph(),
        ];
    }
}
