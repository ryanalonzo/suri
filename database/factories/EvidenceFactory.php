<?php

namespace Database\Factories;

use App\Enums\SignalType;
use App\Models\Evidence;
use App\Models\SkillScore;
use App\Models\TranscriptTurn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evidence>
 */
class EvidenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'skill_score_id' => SkillScore::factory(),
            'organization_id' => fn (array $attrs) => SkillScore::find($attrs['skill_score_id'])->organization_id,
            // Transcript turn from the SAME interview/org as the skill score's evaluation.
            'transcript_turn_id' => function (array $attrs) {
                $skillScore = SkillScore::with('evaluation')->find($attrs['skill_score_id']);

                return TranscriptTurn::factory()->create([
                    'organization_id' => $attrs['organization_id'],
                    'interview_id' => $skillScore->evaluation->interview_id,
                ])->id;
            },
            'quote' => fake()->sentence(),
            'why_it_matters' => fake()->sentence(),
            'signal_type' => SignalType::ExpectedSignal,
            'depth_level' => fake()->numberBetween(1, 3),
        ];
    }

    public function redFlag(): static
    {
        return $this->state(fn () => ['signal_type' => SignalType::RedFlag]);
    }
}
