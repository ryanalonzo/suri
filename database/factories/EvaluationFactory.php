<?php

namespace Database\Factories;

use App\Enums\EvaluationStatus;
use App\Enums\TranscriptPass;
use App\Models\Evaluation;
use App\Models\Interview;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'interview_id' => Interview::factory(),
            'organization_id' => fn (array $attrs) => Interview::find($attrs['interview_id'])->organization_id,
            'status' => EvaluationStatus::Succeeded,
            'transcript_pass' => TranscriptPass::Final,
            'rubric_set_snapshot' => [],
            'prompt_version' => 'ScorecardPrompt@v1',
            'model' => 'claude-sonnet-4-6',
            'provider' => 'anthropic',
            'raw_response' => ['ok' => true],
            'schema_valid' => true,
            'idempotency_key' => (string) Str::uuid(),
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ];
    }

    public function queued(): static
    {
        return $this->state(fn () => [
            'status' => EvaluationStatus::Queued,
            'raw_response' => null,
            'schema_valid' => false,
            'started_at' => null,
            'finished_at' => null,
        ]);
    }
}
