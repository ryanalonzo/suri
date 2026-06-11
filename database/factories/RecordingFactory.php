<?php

namespace Database\Factories;

use App\Models\ConsentRecord;
use App\Models\Interview;
use App\Models\Recording;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Recording>
 */
class RecordingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'interview_id' => Interview::factory(),
            'organization_id' => fn (array $attrs) => Interview::find($attrs['interview_id'])->organization_id,
            // A recording cannot exist without consent — create one for the same interview/org.
            'consent_record_id' => fn (array $attrs) => ConsentRecord::factory()->create([
                'interview_id' => $attrs['interview_id'],
                'organization_id' => $attrs['organization_id'],
            ])->id,
            'storage_disk' => 'r2',
            'storage_key' => 'recordings/'.Str::uuid()->toString().'.m4a',
            'original_filename' => 'interview.m4a',
            'mime_type' => 'audio/mp4',
            'size_bytes' => fake()->numberBetween(1_000_000, 50_000_000),
            'checksum_sha256' => hash('sha256', Str::random(20)),
            'duration_ms' => fake()->numberBetween(60_000, 7_200_000),
            'channels' => 1,
        ];
    }
}
