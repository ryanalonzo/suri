<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Evidence-framed recommendation (Product Principle 5: AI assists; humans decide).
 * Deliberately NOT hire/no-hire — SURI reports evidence strength and coverage, never
 * a hiring verdict. `InsufficientCoverage` means the interview didn't probe enough to
 * judge — a prompt to interview again, NOT a rejection.
 */
enum Recommendation: string
{
    use HasValues;

    case StrongEvidence = 'strong_evidence';
    case MixedEvidence = 'mixed_evidence';
    case LimitedEvidence = 'limited_evidence';
    case InsufficientCoverage = 'insufficient_coverage';
}
