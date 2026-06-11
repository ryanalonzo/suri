<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum TranscriptPass: string
{
    use HasValues;

    case Live = 'live';
    case Final = 'final';
}
