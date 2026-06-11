<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

trait HasValues
{
    /**
     * The backing values of every case — used to build DB CHECK constraints.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * The values as a single-quoted, comma-joined SQL list for CHECK constraints.
     */
    public static function sqlList(): string
    {
        return "'".implode("', '", static::values())."'";
    }
}
