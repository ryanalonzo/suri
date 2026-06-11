<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Speaker: string
{
    use HasValues;

    case Interviewer = 'interviewer';
    case Candidate = 'candidate';
}
