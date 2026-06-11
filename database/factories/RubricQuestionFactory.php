<?php

namespace Database\Factories;

use App\Models\Rubric;
use App\Models\RubricQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RubricQuestion>
 */
class RubricQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rubric_id' => Rubric::factory(),
            'organization_id' => fn (array $attrs) => Rubric::find($attrs['rubric_id'])->organization_id,
            'parent_question_id' => null,
            'depth_level' => 1,
            'question_text' => fake()->sentence().'?',
            'read_aloud_text' => fake()->sentence().'?',
            'intent' => fake()->sentence(),
            'expected_signals' => [
                ['level' => 2, 'label' => 'names the correct tool', 'patterns' => ['explain analyze', 'nag-se-seq-scan']],
            ],
            'red_flags' => [
                ['label' => 'buzzword only, no method when probed', 'severity' => 'high'],
            ],
            'model_answer' => ['level_2' => fake()->sentence()],
            'trigger_condition' => 'always',
            'display_order' => 0,
        ];
    }

    public function followUp(int $parentId, int $depth = 2): static
    {
        return $this->state(fn () => [
            'parent_question_id' => $parentId,
            'depth_level' => $depth,
        ]);
    }
}
