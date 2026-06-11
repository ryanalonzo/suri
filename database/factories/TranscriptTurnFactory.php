<?php

namespace Database\Factories;

use App\Enums\Speaker;
use App\Enums\TranscriptPass;
use App\Models\Interview;
use App\Models\TranscriptTurn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TranscriptTurn>
 */
class TranscriptTurnFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->numberBetween(0, 7_000_000);

        return [
            'interview_id' => Interview::factory(),
            'organization_id' => fn (array $attrs) => Interview::find($attrs['interview_id'])->organization_id,
            'recording_id' => null,
            'pass' => TranscriptPass::Final,
            'speaker' => fake()->randomElement(Speaker::cases()),
            'turn_index' => fake()->numberBetween(0, 500),
            'started_ms' => $start,
            'ended_ms' => $start + fake()->numberBetween(500, 30_000),
            'text' => fake()->sentence(),
            'confidence' => fake()->randomFloat(2, 0.6, 1),
        ];
    }

    public function candidate(): static
    {
        return $this->state(fn () => ['speaker' => Speaker::Candidate]);
    }
}
