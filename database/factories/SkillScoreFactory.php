<?php

namespace Database\Factories;

use App\Enums\SkillStatus;
use App\Models\Competency;
use App\Models\Evaluation;
use App\Models\SkillScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SkillScore>
 *
 * Defaults to a `verified` score (which requires a non-null score, per the
 * untested⇔NULL CHECK). Use ->untested() / ->weak() for the other states.
 */
class SkillScoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'organization_id' => fn (array $attrs) => Evaluation::find($attrs['evaluation_id'])->organization_id,
            // Competency in the SAME org + position as the evaluation's interview.
            'competency_id' => function (array $attrs) {
                $evaluation = Evaluation::with('interview')->find($attrs['evaluation_id']);

                return Competency::factory()->create([
                    'organization_id' => $attrs['organization_id'],
                    'position_id' => $evaluation->interview->position_id,
                ])->id;
            },
            'score' => fake()->randomFloat(2, 6, 10),
            'status' => SkillStatus::Verified,
            'depth_level_reached' => fake()->numberBetween(2, 3),
            'confidence' => 'high',
            'weight_applied' => fake()->numberBetween(1, 100),
            'rationale' => fake()->sentence(),
        ];
    }

    public function untested(): static
    {
        return $this->state(fn () => [
            'status' => SkillStatus::Untested,
            'score' => null,
            'depth_level_reached' => null,
        ]);
    }

    public function weak(): static
    {
        return $this->state(fn () => [
            'status' => SkillStatus::Weak,
            'score' => fake()->randomFloat(2, 0, 5),
            'depth_level_reached' => fake()->numberBetween(1, 2),
        ]);
    }
}
