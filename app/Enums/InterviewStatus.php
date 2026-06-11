<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Interview lifecycle. Forward-only in normal flow:
 * draft → consented → recorded → transcribing → evaluating → complete → archived.
 * `failed` is a terminal error state surfaced in the UI.
 */
enum InterviewStatus: string
{
    use HasValues;

    case Draft = 'draft';
    case Consented = 'consented';
    case Recorded = 'recorded';
    case Transcribing = 'transcribing';
    case Evaluating = 'evaluating';
    case Complete = 'complete';
    case Archived = 'archived';
    case Failed = 'failed';
}
