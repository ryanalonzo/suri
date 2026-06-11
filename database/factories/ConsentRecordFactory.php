<?php

namespace Database\Factories;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Models\ConsentRecord;
use App\Models\Interview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsentRecord>
 *
 * The hash/prev_hash/sequence chain fields are computed by the model's creating
 * hook — the factory only supplies the legally meaningful inputs.
 */
class ConsentRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'interview_id' => Interview::factory(),
            'organization_id' => fn (array $attrs) => Interview::find($attrs['interview_id'])->organization_id,
            'type' => ConsentType::Granted,
            'method' => ConsentMethod::CandidateLink,
            'candidate_name' => fake()->name(),
            'candidate_email' => fake()->optional()->safeEmail(),
            'consent_text_version' => 'v1',
            'locale' => 'en',
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'consented_at' => now(),
        ];
    }
}
