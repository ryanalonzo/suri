<?php

namespace Database\Factories;

use App\Enums\CompetencyCriticality;
use App\Models\Competency;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Competency>
 */
class CompetencyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'position_id' => Position::factory(),
            // Derive org from the parent position so tenancy stays consistent.
            'organization_id' => fn (array $attrs) => Position::find($attrs['position_id'])->organization_id,
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'criticality' => CompetencyCriticality::MustVerify,
            'weight' => fake()->numberBetween(1, 100),
            'job_post_reference' => fake()->sentence(),
            'display_order' => 0,
        ];
    }

    public function criticality(CompetencyCriticality $criticality): static
    {
        return $this->state(fn () => ['criticality' => $criticality]);
    }
}
