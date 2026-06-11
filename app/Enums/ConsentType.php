<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * A consent record is an append-only EVENT, not a mutable grant. Withdrawal
 * (RA 10173 §16(b)/§34) is a distinct event in the same hash chain — never a
 * mutation of the original grant — pointing back at the record it supersedes.
 */
enum ConsentType: string
{
    use HasValues;

    case Granted = 'granted';
    case Withdrawn = 'withdrawn';
}
