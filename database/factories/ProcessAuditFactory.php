<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\ProcessAudit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProcessAudit>
 */
class ProcessAuditFactory extends Factory
{
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'organization_id' => fn (array $attrs) => Evaluation::find($attrs['evaluation_id'])->organization_id,
            'must_verify_covered' => 2,
            'must_verify_total' => 3,
            'avg_drill_depth' => 2.3,
            'talk_time' => ['interviewer_ms' => 400_000, 'candidate_ms' => 600_000, 'ratio' => 0.4],
            'flagged_questions' => [],
            'coaching_notes' => fake()->sentence(),
            'prompt_version' => 'ProcessAuditPrompt@v1',
            'model' => 'claude-sonnet-4-6',
        ];
    }
}
