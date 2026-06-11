<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ConsentMethod: string
{
    use HasValues;

    case CandidateLink = 'candidate_link';
    case RecruiterAttested = 'recruiter_attested';
}
