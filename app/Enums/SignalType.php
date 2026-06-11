<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum SignalType: string
{
    use HasValues;

    case ExpectedSignal = 'expected_signal';
    case RedFlag = 'red_flag';
}
