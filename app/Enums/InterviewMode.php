<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum InterviewMode: string
{
    use HasValues;

    case Uploaded = 'uploaded';
    case Live = 'live';
}
