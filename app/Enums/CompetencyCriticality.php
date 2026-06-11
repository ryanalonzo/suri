<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum CompetencyCriticality: string
{
    use HasValues;

    case MustVerify = 'must_verify';
    case ShouldVerify = 'should_verify';
    case NiceToHave = 'nice_to_have';

    /**
     * Aggregation multiplier — criticality drives the criticality-weighted overall
     * score (see ScorecardPrompt / aggregation service, Phase 6).
     */
    public function multiplier(): int
    {
        return match ($this) {
            self::MustVerify => 3,
            self::ShouldVerify => 2,
            self::NiceToHave => 1,
        };
    }
}
