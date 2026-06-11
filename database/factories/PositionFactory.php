<?php

namespace Database\Factories;

use App\Enums\PositionStatus;
use App\Models\Organization;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'created_by_user_id' => null,
            'title' => fake()->jobTitle(),
            'description' => fake()->paragraph(),
            'job_post' => fake()->paragraphs(3, true),
            'status' => PositionStatus::Open,
        ];
    }
}
