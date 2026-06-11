<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum RubricSource: string
{
    use HasValues;

    case AiDrafted = 'ai_drafted';
    case HumanAuthored = 'human_authored';
}
