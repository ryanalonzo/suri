<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum RubricStatus: string
{
    use HasValues;

    case Draft = 'draft';
    case ExpertReviewed = 'expert_reviewed';
    case Live = 'live';
    case Archived = 'archived';
}
