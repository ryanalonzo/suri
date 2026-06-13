<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Retention\RetentionPurger;
use Illuminate\Console\Command;

class PurgeExpiredRecordings extends Command
{
    protected $signature = 'suri:purge-recordings';

    protected $description = 'Real-delete candidate recordings/transcripts/derived data past each org\'s retention window (RA 10173).';

    public function handle(RetentionPurger $purger): int
    {
        $result = $purger->purgeExpired();

        $this->info("Retention purge complete: {$result['interviews']} interview(s), {$result['recordings']} recording(s) deleted.");

        return self::SUCCESS;
    }
}
