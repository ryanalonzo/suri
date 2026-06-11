<?php

namespace Database\Factories;

use App\Enums\InterviewMode;
use App\Enums\InterviewStatus;
use App\Models\Interview;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interview>
 */
class InterviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'position_id' => Position::factory(),
            'organization_id' => fn (array $attrs) => Position::find($attrs['position_id'])->organization_id,
            'owner_user_id' => null,
            'candidate_name' => fake()->name(),
            'candidate_email' => fake()->optional()->safeEmail(),
            'mode' => InterviewMode::Uploaded,
            'status' => InterviewStatus::Draft,
            'scheduled_at' => now()->addDay(),
        ];
    }
}
