<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Honest coverage (Product Principle 3). `Untested` means the competency was not
 * probed (or too shallowly to judge) — its score is NULL and it is EXCLUDED from
 * the overall aggregate. Never conflate untested with a low/failing score.
 */
enum SkillStatus: string
{
    use HasValues;

    case Verified = 'verified';
    case Weak = 'weak';
    case Untested = 'untested';
}
