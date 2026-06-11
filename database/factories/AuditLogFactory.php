<?php

namespace Database\Factories;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => null,
            'action' => AuditAction::ScorecardRead,
            'subject_type' => 'Scorecard',
            'subject_id' => fake()->numberBetween(1, 1000),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'context' => ['note' => 'metadata only — no PII'],
        ];
    }
}
